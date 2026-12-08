<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BastWorkflow {
    /** Shared form/server bounds. Re-read inside the asset lock on submission. */
    public static function dateBounds(Asset $asset): array {
        $acquired = $asset->acquired_at->toDateString();
        $last = Bast::where('asset_id', $asset->id)->where('status', 'completed')->max('occurred_at');
        $last = $last ? substr((string) $last, 0, 10) : null;

        return [
            'acquired' => $acquired,
            'latest' => $last,
            'min' => max($acquired, $last ?? $acquired),
            'max' => now()->toDateString()
        ];
    }

    private function validateDate(Asset $asset, mixed $date): void {
        \Illuminate\Support\Facades\Validator::make(
            ['occurred_at' => $date],
            [
                'occurred_at' => 'required|date_format:Y-m-d'
            ],
            [
                'occurred_at.required' => 'Tanggal kejadian wajib diisi.',
                'occurred_at.date_format' => 'Gunakan format tanggal YYYY-MM-DD.'
            ]
        )->validate();
        $bounds = self::dateBounds($asset);
        if ($bounds['min'] > $bounds['max']) {
            throw ValidationException::withMessages([
                'occurred_at' =>
                    'Belum ada tanggal BAST yang valid. Tanggal minimum (' .
                    $bounds['min'] .
                    ') melewati hari ini. Periksa data perolehan dan riwayat BAST aset.'
            ]);
        }
        if ($date < $bounds['min']) {
            throw ValidationException::withMessages([
                'occurred_at' =>
                    'Tanggal BAST paling awal ' .
                    $bounds['min'] .
                    ' (perolehan: ' .
                    $bounds['acquired'] .
                    '; transaksi terakhir: ' .
                    ($bounds['latest'] ?? 'belum ada') .
                    '). Pilih tanggal tersebut atau sesudahnya.'
            ]);
        }
        if ($date > $bounds['max']) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Tanggal BAST tidak boleh melewati hari ini (' . $bounds['max'] . ').'
            ]);
        }
    }

    public function create(User $actor, array $d, ?UploadedFile $draft = null): Bast {
        return DB::transaction(function () use ($actor, $d, $draft) {
            $a = Asset::lockForUpdate()->findOrFail($d['asset_id']);
            Access::prepareBast($actor, $a);
            abort_unless($a->isOperational(), 422, 'Aset nonaktif tidak dapat dibuatkan BAST.');
            if (Bast::where('pending_asset_id', $a->id)->exists()) {
                throw ValidationException::withMessages(['asset_id' => 'Masih ada BAST menunggu untuk aset ini.']);
            }
            $u = User::findOrFail($d['user_id']);
            $r = User::findOrFail($d['responsible_id']);
            $ownerId = (int) $a->opd_id;
            abort_unless(
                $d['type'] === 'handover' ? $a->holder_id === null : $a->holder_id === $u->id,
                422,
                'Serah terima hanya untuk aset tersedia; pengembalian harus oleh pengguna aktif.'
            );
            $holderOpdId = $d['type'] === 'return' ? $a->holderOpdId() : (int) ($d['holder_opd_id'] ?? $ownerId);
            abort_if(
                !$holderOpdId || (isset($d['holder_opd_id']) && (int) $d['holder_opd_id'] !== $holderOpdId),
                422,
                'Unit Kerja pengguna tidak sesuai penugasan aset.'
            );
            $holderOpd = Opd::find($holderOpdId);
            abort_unless($holderOpd, 422, 'Unit Kerja pengguna tidak ditemukan.');
            foreach ([[$u, 'holder', $holderOpdId], [$r, 'responsible', $ownerId]] as [$person, $function, $opdId]) {
                abort_unless(
                    $person->active &&
                        $person->hasFunctionInOpd($function, $opdId) &&
                        filled($person->positionForOpd($opdId)),
                    422,
                    'Penandatangan tidak sesuai fungsi atau Unit Kerja penugasan.'
                );
            }
            unset($d['holder_opd_id'], $d['manager_id']);
            abort_unless($u->id !== $r->id, 422, 'Penanggung jawab dan pengguna harus berbeda.');
            $this->validateDate($a, $d['occurred_at'] ?? null);
            // Monotonic marker: deletion/reset of a BAST never makes this asset eligible for permanent deletion.
            $a->forceFill(['ever_bast' => true])->save();
            $party = fn($p, $opdId) => [...$p->only(['id', 'name', 'nip']), 'position' => $p->positionForOpd($opdId)];
            $b = Bast::create([
                ...$d,
                'uuid' => (string) Str::uuid(),
                'pending_asset_id' => $a->id,
                'manager_id' => $actor->id,
                'snapshot' => [
                    'approval_scheme' => 'two_party',
                    'prepared_by' => $actor->only(['id', 'name']),
                    'asset' => $a->toArray(),
                    'opd' => $a->opd->toArray(),
                    'holder_opd' => $holderOpd->toArray(),
                    'user' => $party($u, $holderOpdId),
                    'responsible' => $party($r, $ownerId)
                ],
                'approvals' => []
            ]);
            if ($draft !== null) {
                $document = $b->draftDocument()->create([
                    ...BastDocuments::draftPayload($draft), 'kind' => 'draft', 'uploaded_by' => $actor->id,
                ]);
                Audit::create([
                    'actor_id' => $actor->id,
                    'action' => 'bast.draft.uploaded',
                    'data' => ['bast' => $b->id, 'evidence' => $document->id, 'sha256' => $document->sha256],
                ]);
            }
            Audit::create(['actor_id' => $actor->id, 'action' => 'bast.created', 'data' => ['bast' => $b->id]]);

            return $b;
        });
    }

    public function approve(User $actor, Bast $b): void {
        DB::transaction(function () use ($actor, $b) {
            $a = Asset::lockForUpdate()->findOrFail($b->asset_id);
            $b = Bast::lockForUpdate()->findOrFail($b->id);
            Access::bast($actor, $b);
            abort_unless($b->status === 'pending', 422, 'BAST sudah ditutup.');
            abort_unless($a->isOperational(), 422, 'Aset nonaktif tidak dapat disetujui.');
            $slot = $b->signerSlot((int) $actor->id);
            abort_unless($slot, 403);
            abort_unless(
                $actor->active &&
                    $actor->hasFunctionInOpd(
                        ['manager' => 'manager', 'user' => 'holder', 'responsible' => 'responsible'][$slot],
                        $slot === 'user' ? $b->holderOpdId() : (int) $a->opd_id
                    ),
                403
            );
            $approvals = $b->approvals;
            abort_if(isset($approvals[$slot]), 422, 'Persetujuan sudah dicatat.');
            $approvals[$slot] = ['user_id' => $actor->id, 'at' => now()->toIso8601String()];
            $b->approvals = $approvals;
            if (count(array_intersect_key($approvals, $b->signerSlots())) === count($b->signerSlots())) {
                abort_unless(
                    $b->type === 'handover'
                        ? $a->holder_id === null
                        : $a->holder_id === $b->user_id && $a->holderOpdId() === $b->holderOpdId(),
                    409,
                    'Status pengguna aset berubah.'
                );
                $a->holder_id = $b->type === 'handover' ? $b->user_id : null;
                $targetOpd = $b->type === 'handover'
                    ? Opd::findOrFail($b->holderOpdId()) : Opd::findOrFail((int) $a->opd_id);
                $a->fill([...AssetCoordinates::fromOpd($targetOpd), 'coordinate_source' => 'opd']);
                $a->save();
                $b->status = 'completed';
                $b->pending_asset_id = null;
                AssetHistory::create([
                    'asset_id' => $a->id,
                    'bast_id' => $b->id,
                    'event' => $b->type,
                    'snapshot' => $b->snapshot
                ]);
            }
            $b->save();
            Audit::create([
                'actor_id' => $actor->id,
                'action' => 'bast.approved',
                'data' => ['bast' => $b->id, 'function' => $slot]
            ]);
        });
    }

    public function cancel(User $actor, Bast $b, string $reason): void {
        DB::transaction(function () use ($actor, $b, $reason) {
            $a = Asset::lockForUpdate()->findOrFail($b->asset_id);
            $b = Bast::lockForUpdate()->findOrFail($b->id);
            Access::bast($actor, $b);
            $canCancel =
                $actor->admin() ||
                $actor->id === $b->responsible_id ||
                ($actor->id === $b->manager_id && (!$b->twoParty() || Access::canPrepareBast($actor, $b->asset)));
            abort_unless($b->status === 'pending' && $canCancel, 403);
            $b->update(['status' => 'cancelled', 'pending_asset_id' => null, 'reason' => $reason]);
            Audit::create([
                'actor_id' => $actor->id,
                'action' => 'bast.cancelled',
                'data' => ['bast' => $b->id, 'reason' => $reason]
            ]);
        });
    }
}
