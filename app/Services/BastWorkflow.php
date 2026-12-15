<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\BastPreset;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BastWorkflow
{
    /** Shared form/server bounds. Re-read inside the asset lock on submission. */
    public static function dateBounds(Asset $asset): array
    {
        $acquired = $asset->acquired_at->toDateString();
        $last = Bast::forAsset($asset->id)->where('status', 'completed')->max('occurred_at');
        $last = $last ? substr((string) $last, 0, 10) : null;

        return [
            'acquired' => $acquired,
            'latest' => $last,
            'min' => max($acquired, $last ?? $acquired),
            'max' => now()->toDateString(),
        ];
    }

    private function validateDate(Asset $asset, mixed $date): void
    {
        Validator::make(
            ['occurred_at' => $date],
            [
                'occurred_at' => 'required|date_format:Y-m-d',
            ],
            [
                'occurred_at.required' => 'Tanggal kejadian wajib diisi.',
                'occurred_at.date_format' => 'Gunakan format tanggal YYYY-MM-DD.',
            ]
        )->validate();
        $bounds = self::dateBounds($asset);
        if ($bounds['min'] > $bounds['max']) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Belum ada tanggal BAST yang valid. Tanggal minimum ('.
                    $bounds['min'].
                    ') melewati hari ini. Periksa data perolehan dan riwayat BAST aset.',
            ]);
        }
        if ($date < $bounds['min']) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Tanggal BAST paling awal '.
                    $bounds['min'].
                    ' (perolehan: '.
                    $bounds['acquired'].
                    '; transaksi terakhir: '.
                    ($bounds['latest'] ?? 'belum ada').
                    '). Pilih tanggal tersebut atau sesudahnya.',
            ]);
        }
        if ($date > $bounds['max']) {
            throw ValidationException::withMessages([
                'occurred_at' => 'Tanggal BAST tidak boleh melewati hari ini ('.$bounds['max'].').',
            ]);
        }
    }

    private function resolvePreset(string $type, ?int $id, int $assetCount): ?BastPreset
    {
        if ($id === null) {
            $standard = BastPreset::where('default_key', $type.':'.BastPreset::scopeForCount($assetCount))->lockForUpdate()->first();

            return $standard && ! $standard->usesOriginalLayout() ? $standard : null;
        }
        $preset = BastPreset::whereKey($id)->where('type', $type)->where('asset_scope', BastPreset::scopeForCount($assetCount))->where('active', true)->lockForUpdate()->first();
        if (! $preset) {
            throw ValidationException::withMessages(['preset_id' => 'Preset tidak aktif atau tidak sesuai jenis berita acara dan jumlah aset. Pilih draft yang cocok, ya.']);
        }

        return $preset->usesOriginalLayout() ? null : $preset;
    }

    public function updatePreset(User $actor, Bast $bast, ?int $id): void
    {
        DB::transaction(function () use ($actor, $bast, $id) {
            $locked = Bast::lockForUpdate()->findOrFail($bast->id);
            Access::bast($actor, $locked);
            abort_unless(Access::canApproveBast($actor, $locked), 403);
            abort_if($locked->draftDocument()->exists(), 422, 'Draf PDF unggahan tidak dapat diganti dengan preset.');
            $preset = $this->resolvePreset($locked->type, $id, count($locked->assetsSnapshot()));
            $snapshot = $locked->snapshot;
            $before = $snapshot['draft_preset'] ?? null;
            if ($preset) {
                $snapshot['draft_preset'] = $preset->documentSnapshot();
            } else {
                unset($snapshot['draft_preset']);
            }
            $after = $snapshot['draft_preset'] ?? null;
            if ($before !== $after) {
                $locked->update(['snapshot' => $snapshot]);
                Audit::create([
                    'actor_id' => $actor->id, 'action' => 'bast.preset.updated',
                    'data' => ['bast' => $locked->id, 'before' => BastWordPreset::auditSnapshot($before), 'after' => BastWordPreset::auditSnapshot($after)],
                ]);
            }
        });
    }

    public function create(User $actor, array $d, ?UploadedFile $draft = null): Bast
    {
        return DB::transaction(function () use ($actor, $d, $draft) {
            $ids = array_values(array_unique(array_map('intval', [$d['asset_id'], ...($d['asset_ids'] ?? [])])));
            abort_unless(count($ids) <= 100, 422, 'Maksimal 100 aset dalam satu dokumen.');
            $notes = trim(str_replace(["\r\n", "\r"], "\n", $d['appendix_notes'] ?? ''));
            unset($d['appendix_notes']);
            if ($notes !== '') {
                if (count($ids) < 2) {
                    throw ValidationException::withMessages(['appendix_notes' => 'Catatan lampiran tersedia untuk dokumen dengan lebih dari satu aset.']);
                }
                if ($draft && strtolower($draft->getClientOriginalExtension()) !== 'docx') {
                    throw ValidationException::withMessages(['appendix_notes' => 'PDF unggahan tidak diubah oleh Asetra. Tambahkan catatan langsung pada PDF atau gunakan draf Asetra/Word.']);
                }
                if (mb_strlen($notes) > 1000 || substr_count($notes, "\n") >= 12 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $notes)) {
                    throw ValidationException::withMessages(['appendix_notes' => 'Catatan maksimal 1.000 karakter dan 12 baris, tanpa karakter kontrol yang tidak didukung.']);
                }
            }

            $assets = Asset::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($assets->count() === count($ids), 422, 'Ada aset yang tidak ditemukan.');
            $a = $assets->get((int) $d['asset_id']);
            Access::prepareBast($actor, $a);
            abort_unless($a->isOperational(), 422, 'Aset nonaktif tidak dapat dibuatkan BAST.');
            if (Bast::forAsset($a->id)->where('status', 'pending')->exists()) {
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
                ! $holderOpdId || (isset($d['holder_opd_id']) && (int) $d['holder_opd_id'] !== $holderOpdId),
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
            foreach ($assets as $item) {
                Access::prepareBast($actor, $item);
                abort_unless(Access::canPrepareForOthers($actor, $item) ||
                    ($actor->id === $u->id && ($d['type'] === 'return' || $holderOpdId === $ownerId)), 403);
                abort_unless($item->isOperational() && (int) $item->opd_id === $ownerId, 422,
                    'Semua aset harus aktif dan memiliki Unit Kerja pemilik yang sama.');
                abort_unless($d['type'] === 'handover' ? $item->holder_id === null :
                    ($item->holder_id === $u->id && $item->holderOpdId() === $holderOpdId), 422,
                    'Status dan pengguna seluruh aset harus sesuai jenis transaksi.');
                if (Bast::forAsset($item->id)->where('status', 'pending')->exists()) {
                    throw ValidationException::withMessages(['asset_id' => 'Masih ada BAST menunggu untuk aset '.$item->inventory_id.'.']);
                }
                $this->validateDate($item, $d['occurred_at'] ?? null);
                $item->forceFill(['ever_bast' => true])->save();
            }
            if ($draft !== null && isset($d['preset_id'])) {
                throw ValidationException::withMessages(['preset_id' => 'Pilih preset atau draf unggahan, bukan keduanya.']);
            }
            $preset = $draft ? null : $this->resolvePreset($d['type'], isset($d['preset_id']) ? (int) $d['preset_id'] : null, count($ids));
            unset($d['asset_ids'], $d['preset_id']);
            $party = fn ($p, $opdId) => [...$p->only(['id', 'name', 'nip']), 'position' => $p->positionForOpd($opdId)];
            $b = Bast::create([
                ...$d,
                'uuid' => (string) Str::uuid(),
                'pending_asset_id' => $a->id,
                'manager_id' => $actor->id,
                'snapshot' => [
                    'approval_scheme' => 'two_party',
                    'approval_mode' => 'manager_only',
                    'prepared_by' => $actor->only(['id', 'name']),
                    ...($notes !== '' ? ['appendix_notes' => $notes] : []),
                    ...($preset ? ['draft_preset' => $preset->documentSnapshot()] : []),
                    'asset' => $a->toArray(),
                    ...(count($ids) > 1 ? ['assets' => collect($ids)->map(fn ($id) => $assets->get($id)->toArray())->all()] : []),
                    'opd' => $a->opd->toArray(),
                    'holder_opd' => $holderOpd->toArray(),
                    'user' => $party($u, $holderOpdId),
                    'responsible' => $party($r, $ownerId),
                ],
                'approvals' => [],
            ]);
            $b->additionalAssets()->attach(array_values(array_diff($ids, [$a->id])));
            if ($draft !== null) {
                $document = $b->draftDocument()->create([
                    ...BastDocuments::draftPayload($draft, $b), 'kind' => 'draft', 'uploaded_by' => $actor->id,
                ]);
                if (strtolower($draft->getClientOriginalExtension()) === 'docx') {
                    $snapshot = $b->snapshot;
                    $snapshot['word_source_sha256'] = hash_file('sha256', $draft->getRealPath());
                    $b->update(['snapshot' => $snapshot]);
                }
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

    public function approve(User $actor, Bast $b): void
    {
        DB::transaction(function () use ($actor, $b) {
            $ids = $b->assetIds();
            $assets = Asset::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $b = Bast::lockForUpdate()->findOrFail($b->id);
            abort_unless($assets->count() === count($ids), 409);
            $a = $assets->firstWhere('id', $b->asset_id);
            Access::bast($actor, $b);
            abort_unless($b->status === 'pending', 422, 'BAST sudah ditutup.');
            abort_unless($a->isOperational(), 422, 'Aset nonaktif tidak dapat disetujui.');
            abort_unless(Access::canApproveBast($actor, $b), 403);
            $slot = 'manager';
            // Preserve historical partial approvals but require an explicit current manager approval.
            $snapshot = $b->snapshot;
            $snapshot['approval_mode'] = 'manager_only';
            if (isset($b->approvals['manager'])) {
                $snapshot['previous_manager_approval'] = $b->approvals['manager'];
            }
            $snapshot['approved_by'] = $actor->only(['id', 'name', 'nip']);
            $b->snapshot = $snapshot;
            $approvals = $b->approvals ?? [];
            $approvals[$slot] = ['user_id' => $actor->id, 'at' => now()->toIso8601String()];
            $b->approvals = $approvals;
            foreach ($assets as $a) {
                abort_unless($a->isOperational() && (int) $a->opd_id === (int) $b->snapshot['asset']['opd_id'], 409);
                abort_unless(
                    $b->type === 'handover'
                        ? $a->holder_id === null
                        : $a->holder_id === $b->user_id && $a->holderOpdId() === $b->holderOpdId(),
                    409,
                    'Status pengguna aset berubah.'
                );
                $a->holder_id = $b->type === 'handover' ? $b->user_id : null;
                $a->save();
                AssetHistory::create([
                    'asset_id' => $a->id,
                    'bast_id' => $b->id,
                    'event' => $b->type,
                    'snapshot' => array_replace($b->snapshot, ['asset' => collect($b->assetsSnapshot())->firstWhere('id', $a->id) ?? $b->snapshot['asset']]),
                ]);
            }
            $b->status = 'completed';
            $b->pending_asset_id = null;
            $b->save();
            Audit::create([
                'actor_id' => $actor->id,
                'action' => 'bast.approved',
                'data' => ['bast' => $b->id, 'function' => $slot],
            ]);
        });
    }

    public function cancel(User $actor, Bast $b, string $reason): void
    {
        DB::transaction(function () use ($actor, $b, $reason) {
            $ids = $b->assetIds();
            $assets = Asset::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $b = Bast::lockForUpdate()->findOrFail($b->id);
            abort_unless($assets->count() === count($ids), 409);
            Access::bast($actor, $b);
            $canCancel =
                $actor->admin() ||
                $actor->id === $b->responsible_id ||
                ($actor->id === $b->manager_id && (! $b->twoParty() || Access::canPrepareBast($actor, $b->asset)));
            abort_unless($b->status === 'pending' && $canCancel, 403);
            $b->update(['status' => 'cancelled', 'pending_asset_id' => null, 'reason' => $reason]);
            Audit::create([
                'actor_id' => $actor->id,
                'action' => 'bast.cancelled',
                'data' => ['bast' => $b->id, 'reason' => $reason],
            ]);
        });
    }
}
