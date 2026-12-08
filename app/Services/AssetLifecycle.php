<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssetLifecycle {
    public const STATES = [
        'active' => 'Aktif',
        'archived' => 'Diarsipkan',
        'deleted' => 'Terhapus (koreksi)',
        'disposal_pending' => 'Usulan diproses',
        'disposal_verified' => 'Usulan terverifikasi',
        'destroyed' => 'Dimusnahkan',
        'disposed' => 'Dihapus secara administratif'
    ];
    public const ACTIONS = [
        'archive' => 'Arsipkan aset',
        'activate' => 'Aktifkan kembali',
        'delete' => 'Hapus data (soft delete)',
        'restore' => 'Pulihkan data',
        'purge' => 'Hapus data permanen',
        'propose' => 'Ajukan pemusnahan / penghapusan BMD',
        'verify' => 'Verifikasi usulan',
        'reject' => 'Tolak / batalkan usulan',
        'finalize' => 'Catat pelaksanaan'
    ];
    public static function canList(User $u): bool {
        return $u->active && ($u->admin() || count($u->opdIdsForFunctions(['manager', 'responsible'])) > 0);
    }
    public static function canManage(User $u, Asset $a): bool {
        return $u->active && ($u->admin() || $u->hasFunctionInOpd('manager', (int) $a->opd_id));
    }
    public static function canReview(User $u, Asset $a): bool {
        return $u->active && ($u->admin() || $u->hasFunctionInOpd('responsible', (int) $a->opd_id));
    }
    public static function canRead(User $u, Asset $a): bool {
        return self::canManage($u, $a) || self::canReview($u, $a);
    }
    public static function eligible(User $u, Asset $a, string $action, ?AssetDisposal $proposal): bool {
        $s = $a->lifecycleState();
        $manage = self::canManage($u, $a);
        $review = self::canReview($u, $a);
        $admin = $u->active && $u->admin();
        return match ($action) {
            'archive' => $manage && $s === 'active',
            'activate' => $manage && $s === 'archived',
            'delete' => $manage && in_array($s, ['active', 'archived'], true) && !$a->ever_bast,
            'restore' => $manage && $s === 'deleted',
            'purge' => $admin && $s === 'deleted' && !$a->ever_bast,
            'propose' => $manage && in_array($s, ['active', 'archived', 'destroyed'], true),
            'verify' => $review &&
                $s === 'disposal_pending' &&
                $proposal?->status === 'pending' &&
                (int) $proposal->proposed_by !== (int) $u->id,
            'reject' => $review &&
                in_array($s, ['disposal_pending', 'disposal_verified'], true) &&
                $proposal &&
                in_array($proposal->status, ['pending', 'verified'], true),
            'finalize' => $admin &&
                $s === 'disposal_verified' &&
                $proposal?->status === 'verified' &&
                (int) $proposal->proposed_by !== (int) $u->id,
            default => false
        };
    }
    public static function current(Asset $a): ?AssetDisposal {
        return AssetDisposal::where('asset_id', $a->id)
            ->whereIn('status', ['pending', 'verified'])
            ->latest('id')
            ->first();
    }
    private function record(User $u, Asset $a, string $action, string $reason, array $before, array $extra = []): void {
        $data = [
            'asset' => $a->id,
            'uuid' => $a->uuid,
            'inventory_id' => $a->inventory_id,
            'reason' => $reason,
            'before' => $before,
            'after' => $a->toArray(),
            'actor' => $u->name,
            ...$extra
        ];
        AssetHistory::create(['asset_id' => $a->id, 'event' => 'lifecycle.' . $action, 'snapshot' => $data]);
        Audit::create(['actor_id' => $u->id, 'action' => 'asset.lifecycle.' . $action, 'data' => $data]);
    }
    private function state(Asset $a, string $state): void {
        $a->forceFill([
            'lifecycle_state' => $state,
            'archived' => $state !== 'active',
            'lifecycle_revision' => (int) $a->lifecycle_revision + 1
        ])->save();
    }
    private function noTransactions(Asset $a): void {
        abort_if(
            $a->ever_bast ||
                Bast::where('asset_id', $a->id)->exists() ||
                AssetHistory::where('asset_id', $a->id)
                    ->where(fn($q) => $q->whereNotNull('bast_id')->orWhereIn('event', ['handover', 'return']))
                    ->exists(),
            422,
            'Aset memiliki riwayat BAST. Gunakan arsip atau proses BMD, bukan penghapusan data.'
        );
        abort_if(
            AssetDisposal::where('asset_id', $a->id)->exists(),
            422,
            'Aset memiliki riwayat usulan BMD. Riwayat wajib dipertahankan.'
        );
    }
    /** Called only with validated input; all status checks repeated under the asset lock. */
    public function execute(User $u, Asset $asset, string $action, array $d, array $files = []): void {
        DB::transaction(function () use ($u, $asset, $action, $d, $files) {
            $a = Asset::lockForUpdate()->findOrFail($asset->id);
            abort_unless(self::canRead($u, $a), 403);
            $proposal = self::current($a);
            abort_unless(
                (int) $a->lifecycle_revision === (int) $d['revision'],
                409,
                'Status aset telah berubah. Muat ulang halaman.'
            );
            if (in_array($action, ['verify', 'reject', 'finalize'], true)) {
                abort_unless(
                    $proposal && (int) $proposal->id === (int) $d['proposal_id'],
                    409,
                    'Usulan berubah. Muat ulang halaman.'
                );
            }
            abort_unless(
                self::eligible($u, $a, $action, $proposal),
                403,
                'Tindakan tidak diizinkan pada status atau kewenangan ini.'
            );
            // A legacy archived asset may still have a holder: allow activation to enable return.
            if ($action !== 'activate') {
                abort_if($a->holder_id !== null, 422, 'Kembalikan aset dari pengguna terlebih dahulu.');
                abort_if(
                    Bast::where('asset_id', $a->id)->where('status', 'pending')->exists(),
                    422,
                    'Selesaikan atau batalkan BAST pending terlebih dahulu.'
                );
            }
            $reason = trim($d['reason']);
            $before = $a->toArray();
            $extra = [];
            switch ($action) {
                case 'archive':
                    $this->state($a, 'archived');
                    break;
                case 'activate':
                    $this->state($a, 'active');
                    break;
                case 'delete':
                    $this->noTransactions($a);
                    $this->state($a, 'deleted');
                    break;
                case 'restore':
                    // Restore to archived, then explicitly activate if appropriate.
                    $this->state($a, 'archived');
                    break;
                case 'purge':
                    $this->noTransactions($a);
                    // Retain the tombstone and complete administration history in audit.
                    $histories = AssetHistory::where('asset_id', $a->id)->orderBy('id')->get()->toArray();
                    Audit::create([
                        'actor_id' => $u->id,
                        'action' => 'asset.lifecycle.purge',
                        'data' => [
                            'asset' => $a->id,
                            'uuid' => $a->uuid,
                            'inventory_id' => $a->inventory_id,
                            'reason' => $reason,
                            'actor' => $u->name,
                            'before' => $before,
                            'histories' => $histories
                        ]
                    ]);
                    AssetHistory::where('asset_id', $a->id)->delete();
                    $a->delete();
                    return;
                case 'propose':
                    abort_if($proposal !== null, 422, 'Masih ada usulan aktif.');
                    abort_if(
                        $a->lifecycleState() === 'destroyed' && $d['kind'] !== 'disposal',
                        422,
                        'Aset telah dimusnahkan; hanya penghapusan administratif yang dapat diajukan.'
                    );
                    $proposal = AssetDisposal::create([
                        'asset_id' => $a->id,
                        'kind' => $d['kind'],
                        'status' => 'pending',
                        'previous_state' => $a->lifecycleState(),
                        'reason' => $reason,
                        'proposed_by' => $u->id
                    ]);
                    $this->state($a, 'disposal_pending');
                    $extra = ['proposal' => $proposal->id, 'kind' => $proposal->kind];
                    break;
                case 'verify':
                    $proposal->update([
                        'status' => 'verified',
                        'reviewed_by' => $u->id,
                        'reviewed_at' => now(),
                        'review_note' => $reason
                    ]);
                    $this->state($a, 'disposal_verified');
                    $extra = ['proposal' => $proposal->id];
                    break;
                case 'reject':
                    $proposal->update([
                        'status' => 'rejected',
                        'reviewed_by' => $u->id,
                        'reviewed_at' => now(),
                        'review_note' => $reason
                    ]);
                    $this->state($a, $proposal->previous_state);
                    $extra = ['proposal' => $proposal->id];
                    break;
                case 'finalize':
                    $bounds = BastWorkflow::dateBounds($a);
                    $last = AssetDisposal::where('asset_id', $a->id)
                        ->where('status', 'finalized')
                        ->latest('id')
                        ->first();
                    $minimum = max($bounds['min'], $last?->record['performed_at'] ?? $bounds['min']);
                    if ($d['performed_at'] < $minimum || $d['performed_at'] > $bounds['max']) {
                        throw ValidationException::withMessages([
                            'performed_at' =>
                                'Tanggal pelaksanaan harus antara ' . $minimum . ' dan ' . $bounds['max'] . '.'
                        ]);
                    }
                    if ($proposal->kind === 'destruction' && !isset($files['photo'])) {
                        throw ValidationException::withMessages(['photo' => 'Foto pemusnahan wajib disertakan.']);
                    }
                    abort_unless(isset($files['document']), 422, 'Dokumen PDF wajib disertakan.');
                    $meta = [];
                    foreach ($files as $kind => $file) {
                        $bytes = file_get_contents($file->getRealPath());
                        abort_if(
                            $bytes === false || strlen($bytes) === 0 || strlen($bytes) > 2 * 1024 * 1024,
                            422,
                            'Bukti tidak dapat dibaca atau melebihi 2 MB.'
                        );
                        $e = $proposal
                            ->evidence()
                            ->create([
                                'kind' => $kind,
                                'mime' => $file->getMimeType(),
                                'size' => strlen($bytes),
                                'sha256' => hash('sha256', $bytes),
                                'content' => base64_encode($bytes)
                            ]);
                        $meta[] = ['id' => $e->id, 'kind' => $kind, 'sha256' => $e->sha256, 'size' => $e->size];
                    }
                    $record = array_intersect_key(
                        $d,
                        array_flip([
                            'approval_number',
                            'minutes_number',
                            'performed_at',
                            'method',
                            'operator',
                            'condition',
                            'note'
                        ])
                    );
                    $record['reason'] = $reason;
                    $proposal->update([
                        'status' => 'finalized',
                        'finalized_by' => $u->id,
                        'finalized_at' => now(),
                        'record' => $record
                    ]);
                    $this->state($a, $proposal->kind === 'destruction' ? 'destroyed' : 'disposed');
                    $extra = [
                        'proposal' => $proposal->id,
                        'kind' => $proposal->kind,
                        'record' => $record,
                        'evidence' => $meta
                    ];
                    break;
                default:
                    abort(404);
            }
            $this->record($u, $a, $action, $reason, $before, $extra);
        }, 3);
    }
}
