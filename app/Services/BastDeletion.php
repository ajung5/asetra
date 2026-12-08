<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BastDeletion {
    private function admin(User $actor): void {
        abort_unless($actor->active && $actor->admin(), 403);
    }

    public static function resetAllowed(): bool {
        return app()->environment('local') &&
            config('database.default') === 'sqlite' &&
            DB::connection()->getDriverName() === 'sqlite';
    }

    private function reject(string $message): never {
        throw ValidationException::withMessages(['ids' => $message]);
    }

    /** Replay completed transactions, including the OPD captured in their snapshots. */
    private function replay(iterable $records): array {
        $holder = null;
        $opd = null;
        foreach ($records as $record) {
            $userId = (int) $record->user_id;
            $opdId = $record->holderOpdId();
            if (
                $opdId <= 0 ||
                ($record->type === 'handover' && $holder !== null) ||
                ($record->type === 'return' && ($holder !== $userId || $opd !== $opdId)) ||
                !in_array($record->type, ['handover', 'return'], true)
            ) {
                $this->reject('Rantai BAST tidak konsisten. Lakukan pemeriksaan data sebelum menghapus transaksi.');
            }
            [$holder, $opd] = $record->type === 'handover' ? [$userId, $opdId] : [null, null];
        }

        return [$holder, $opd];
    }

    public function delete(User $actor, array $ids, string $reason): int {
        $this->admin($actor);
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids || count($ids) > 100 || mb_strlen(trim($reason)) < 5) {
            $this->reject('Pilih 1–100 BAST dan isi alasan penghapusan.');
        }

        return DB::transaction(function () use ($actor, $ids, $reason) {
            $selected = Bast::whereIn('id', $ids)->get(['id', 'asset_id']);
            if ($selected->count() !== count($ids)) {
                $this->reject('Sebagian BAST sudah tidak tersedia. Muat ulang halaman.');
            }
            // Same ordering as create/approve/cancel: asset first, then BAST.
            $assets = Asset::whereIn('id', $selected->pluck('asset_id')->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $plans = [];
            $found = 0;
            foreach ($assets as $asset) {
                if (!$asset->isOperational()) {
                    $this->reject('BAST aset nonaktif ' . $asset->inventory_id . ' dilindungi.');
                }
                $records = Bast::where('asset_id', $asset->id)
                    ->orderBy('occurred_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $remove = $records->filter(fn($b) => in_array((int) $b->id, $ids, true));
                if (DB::table('bast_evidence')->whereIn('bast_id', $remove->pluck('id'))->exists()) {
                    $this->reject('BAST dengan draf unggahan atau arsip bertanda tangan dilindungi dan tidak dapat dihapus.');
                }
                $found += $remove->count();
                $remaining = $records->reject(fn($b) => in_array((int) $b->id, $ids, true));
                $completed = $records->where('status', 'completed');
                $removeCompleted = $remove->where('status', 'completed');
                $old = $asset->holder_id === null ? null : (int) $asset->holder_id;
                $new = $old;
                if ($removeCompleted->isNotEmpty()) {
                    if ($remaining->contains('status', 'pending')) {
                        $this->reject(
                            'Aset ' .
                                $asset->inventory_id .
                                ' masih memiliki BAST pending. Pilih juga BAST pending tersebut atau batalkan dahulu.'
                        );
                    }
                    $suffix = $completed
                        ->take(-$removeCompleted->count())
                        ->pluck('id')
                        ->values()
                        ->all();
                    if ($suffix !== $removeCompleted->pluck('id')->values()->all()) {
                        $this->reject(
                            'BAST aset ' .
                                $asset->inventory_id .
                                ' memiliki transaksi lanjutan. Pilih rangkaian transaksi selesai dari yang terbaru.'
                        );
                    }
                    [$current, $currentOpd] = $this->replay($completed);
                    if ($current !== $old || $currentOpd !== $asset->holderOpdId()) {
                        $this->reject(
                            'Status pengguna aset ' .
                                $asset->inventory_id .
                                ' tidak sesuai riwayat. Penghapusan dibatalkan.'
                        );
                    }
                    [$new, $newOpd] = $this->replay($remaining->where('status', 'completed'));
                    if ($new !== null) {
                        $person = User::find($new);
                        if (
                            !$person ||
                            !$person->active ||
                            !$person->hasFunctionInOpd('holder', $newOpd) ||
                            !filled($person->positionForOpd($newOpd))
                        ) {
                            $this->reject(
                                'Pengguna sebelumnya sudah tidak memiliki penugasan yang valid. Pilih juga serah terima terkait atau perbaiki penugasan.'
                            );
                        }
                    }
                }
                $plans[] = [$asset, $remove, $old, $new];
            }
            if ($found !== count($ids)) {
                $this->reject('Data BAST berubah selama proses. Muat ulang halaman.');
            }
            // All plans are validated before the first write. Any failure rolls back the batch.
            foreach ($plans as [$asset, $remove, $old, $new]) {
                $removeIds = $remove->pluck('id')->all();
                AssetHistory::whereIn('bast_id', $removeIds)->delete();
                foreach ($remove as $record) {
                    Audit::create([
                        'actor_id' => $actor->id,
                        'action' => 'bast.deleted',
                        'data' => [
                            'bast' => $record->id,
                            'uuid' => $record->uuid,
                            'number' => $record->number,
                            'asset' => $asset->id,
                            'type' => $record->type,
                            'status' => $record->status,
                            'reason' => trim($reason),
                            'holder_before' => $old,
                            'holder_after' => $new
                        ]
                    ]);
                }
                Bast::whereIn('id', $removeIds)->delete();
                if ($new !== $old) {
                    $asset->holder_id = $new;
                    $asset->save();
                }
            }

            return $found;
        }, 3);
    }

    /** Local-only logical backup of exactly the rows reset by this operation. */
    private function backup(array $payload): string {
        $directory = storage_path('app/private/bast-reset-backups');
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Direktori backup BAST tidak dapat dibuat.');
        }
        $filename = 'bast-reset-' . now()->format('Ymd-His') . '-' . Str::uuid() . '.json';
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $handle = fopen($path, 'xb');
        if ($handle === false) {
            throw new \RuntimeException('Backup BAST tidak dapat dibuat.');
        }
        try {
            if (!chmod($path, 0600) || fwrite($handle, $json) !== strlen($json) || !fflush($handle)) {
                throw new \RuntimeException('Backup BAST tidak lengkap. Reset dibatalkan.');
            }
            if (function_exists('fsync') && !fsync($handle)) {
                throw new \RuntimeException('Backup BAST gagal disinkronkan.');
            }
        } finally {
            fclose($handle);
        }
        if (!hash_equals(hash('sha256', $json), hash_file('sha256', $path) ?: '')) {
            throw new \RuntimeException('Integritas backup BAST gagal.');
        }

        return $filename;
    }

    public function reset(User $actor, string $reason): array {
        $this->admin($actor);
        abort_unless(self::resetAllowed(), 403, 'Reset BAST hanya tersedia pada SQLite lokal.');
        if (mb_strlen(trim($reason)) < 5) {
            $this->reject('Alasan reset wajib diisi.');
        }

        return DB::transaction(function () use ($actor, $reason) {
            $assets = DB::table('assets')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'holder_id', 'updated_at', 'lifecycle_state', 'archived']);
            $protected = $assets->filter(fn($a) => $a->lifecycle_state !== 'active' || $a->archived)->pluck('id');
            if (
                $assets->contains(fn($a) => $protected->contains($a->id) && $a->holder_id !== null) ||
                DB::table('basts')->whereIn('asset_id', $protected)->exists()
            ) {
                $this->reject('Reset ditolak: terdapat BAST aset nonaktif yang harus dipertahankan.');
            }
            $basts = DB::table('basts')->orderBy('id')->lockForUpdate()->get();
            if (DB::table('bast_evidence')->exists()) {
                $this->reject('Reset ditolak: draf unggahan atau arsip bertanda tangan harus dipertahankan.');
            }
            $historyQuery = fn() => DB::table('asset_histories')->where(
                fn($q) => $q->whereNotNull('bast_id')->orWhereIn('event', ['handover', 'return'])
            );
            $histories = $historyQuery()->orderBy('id')->lockForUpdate()->get();
            $backup = $this->backup([
                'schema' => 'asetra-bast-reset-v1',
                'at' => now()->toIso8601String(),
                'actor_id' => $actor->id,
                'reason' => trim($reason),
                'basts' => $basts->all(),
                'asset_histories' => $histories->all(),
                'asset_holders' => $assets->all()
            ]);
            $historyQuery()->delete();
            DB::table('basts')->delete();
            DB::table('assets')
                ->whereNotNull('holder_id')
                ->update(['holder_id' => null, 'updated_at' => now()]);
            Audit::create([
                'actor_id' => $actor->id,
                'action' => 'bast.reset',
                'data' => [
                    'reason' => trim($reason),
                    'count' => $basts->count(),
                    'history_count' => $histories->count(),
                    'backup' => $backup
                ]
            ]);

            return ['count' => $basts->count(), 'backup' => $backup];
        });
    }
}
