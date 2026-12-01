<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BastWorkflow
{
    public function create(User $actor, array $d): Bast
    {
        return DB::transaction(function () use ($actor, $d) {
            $a = Asset::lockForUpdate()->findOrFail($d['asset_id']);
            Access::manage($actor, $a);
            abort_if($a->archived, 422, 'Aset telah diarsipkan.');
            if (Bast::where('pending_asset_id', $a->id)->exists()) {
                throw ValidationException::withMessages(['asset_id' => 'Masih ada BAST menunggu untuk aset ini.']);
            }
            $m = User::findOrFail($d['manager_id']);
            $u = User::findOrFail($d['user_id']);
            $r = User::findOrFail($d['responsible_id']);
            $ownerId = (int) $a->opd_id;
            abort_unless($d['type'] === 'handover' ? $a->holder_id === null : $a->holder_id === $u->id, 422, 'Serah terima hanya untuk aset tersedia; pengembalian harus oleh pengguna aktif.');
            $holderOpdId = $d['type'] === 'return' ? $a->holderOpdId() : (int) ($d['holder_opd_id'] ?? $ownerId);
            abort_if(! $holderOpdId || (isset($d['holder_opd_id']) && (int) $d['holder_opd_id'] !== $holderOpdId), 422, 'OPD pengguna tidak sesuai penugasan aset.');
            $holderOpd = Opd::find($holderOpdId);
            abort_unless($holderOpd, 422, 'OPD pengguna tidak ditemukan.');
            foreach ([[$m, 'manager', $ownerId], [$u, 'holder', $holderOpdId], [$r, 'responsible', $ownerId]] as [$person, $function, $opdId]) {
                abort_unless($person->active && $person->hasFunctionInOpd($function, $opdId) && filled($person->positionForOpd($opdId)), 422, 'Penandatangan tidak sesuai fungsi atau OPD penugasan.');
            }
            unset($d['holder_opd_id']);
            abort_unless(count(array_unique([$m->id, $u->id, $r->id])) === 3, 422, 'Tiga penandatangan harus berbeda.');
            abort_unless($actor->admin() || $actor->id === $m->id, 403);
            $latest = Bast::where('asset_id', $a->id)->where('status', 'completed')->max('occurred_at');
            abort_if($d['occurred_at'] < $a->acquired_at->toDateString() || ($latest && $d['occurred_at'] < substr($latest, 0, 10)), 422, 'Tanggal mendahului perolehan atau transaksi terakhir.');
            $party = fn ($p, $opdId) => [...$p->only(['id', 'name', 'nip']), 'position' => $p->positionForOpd($opdId)];
            $b = Bast::create([...$d, 'uuid' => (string) Str::uuid(), 'pending_asset_id' => $a->id, 'snapshot' => ['asset' => $a->toArray(), 'opd' => $a->opd->toArray(), 'holder_opd' => $holderOpd->toArray(), 'manager' => $party($m, $ownerId), 'user' => $party($u, $holderOpdId), 'responsible' => $party($r, $ownerId)], 'approvals' => []]);
            Audit::create(['actor_id' => $actor->id, 'action' => 'bast.created', 'data' => ['bast' => $b->id]]);

            return $b;
        });
    }

    public function approve(User $actor, Bast $b): void
    {
        DB::transaction(function () use ($actor, $b) {
            $b = Bast::lockForUpdate()->findOrFail($b->id);
            Access::bast($actor, $b);
            abort_unless($b->status === 'pending', 422, 'BAST sudah ditutup.');
            $slot = match ($actor->id) {
                $b->manager_id => 'manager',$b->user_id => 'user',$b->responsible_id => 'responsible',default => null
            };
            abort_unless($slot, 403);
            $a = Asset::lockForUpdate()->findOrFail($b->asset_id);
            abort_unless($actor->active && $actor->hasFunctionInOpd(['manager' => 'manager', 'user' => 'holder', 'responsible' => 'responsible'][$slot], $slot === 'user' ? $b->holderOpdId() : (int) $a->opd_id), 403);
            $approvals = $b->approvals;
            abort_if(isset($approvals[$slot]), 422, 'Persetujuan sudah dicatat.');
            $approvals[$slot] = ['user_id' => $actor->id, 'at' => now()->toIso8601String()];
            $b->approvals = $approvals;
            if (count($approvals) === 3) {
                abort_unless($b->type === 'handover' ? $a->holder_id === null : ($a->holder_id === $b->user_id && $a->holderOpdId() === $b->holderOpdId()), 409, 'Status pengguna aset berubah.');
                $a->holder_id = $b->type === 'handover' ? $b->user_id : null;
                $a->save();
                $b->status = 'completed';
                $b->pending_asset_id = null;
                AssetHistory::create(['asset_id' => $a->id, 'bast_id' => $b->id, 'event' => $b->type, 'snapshot' => $b->snapshot]);
            }
            $b->save();
            Audit::create(['actor_id' => $actor->id, 'action' => 'bast.approved', 'data' => ['bast' => $b->id, 'function' => $slot]]);
        });
    }

    public function cancel(User $actor, Bast $b, string $reason): void
    {
        DB::transaction(function () use ($actor, $b, $reason) {
            $b = Bast::lockForUpdate()->findOrFail($b->id);
            Access::bast($actor, $b);
            abort_unless($b->status === 'pending' && ($actor->admin() || in_array($actor->id, [$b->manager_id, $b->responsible_id], true)), 403);
            $b->update(['status' => 'cancelled', 'pending_asset_id' => null, 'reason' => $reason]);
            Audit::create(['actor_id' => $actor->id, 'action' => 'bast.cancelled', 'data' => ['bast' => $b->id, 'reason' => $reason]]);
        });
    }
}
