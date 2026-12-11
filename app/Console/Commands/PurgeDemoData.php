<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurgeDemoData extends Command
{
    protected $signature = 'asetra:purge-demo {--apply : Hapus data dummy secara permanen}';

    protected $description = 'Preview atau hapus data demo lama tanpa mereset database';

    public function handle(): int
    {
        try {
            return DB::transaction(function (): int {
                $expectedAssets = [];
                $expectedUsers = [];
                foreach (['diskominfo', 'bapenda', 'bpbd'] as $slug) {
                    $department = strtoupper($slug);
                    for ($i = 1; $i <= 10; $i++) {
                        $identity = $department.'-'.sprintf('%03d', $i);
                        $expectedAssets['DEMO-'.$identity] = $identity;
                    }
                    foreach (['holder' => ['pengguna', 6], 'manager' => ['pengelola', 3], 'responsible' => ['penanggungjawab', 3]] as $function => [$label, $count]) {
                        for ($i = 1; $i <= $count; $i++) {
                            $sequence = sprintf('%02d', $i);
                            $expectedUsers[$label.$sequence.'.'.$slug.'@asetra.example.test'] = 'DUMMY-'.$department.'-'.strtoupper($function).'-'.$sequence;
                        }
                    }
                }

                $assets = DB::table('assets')->whereIn('inventory_id', array_keys($expectedAssets))->lockForUpdate()->get();
                foreach ($assets as $asset) {
                    if ($asset->lifecycle_state !== 'active' || $asset->archived
                        || DB::table('asset_histories')->where('asset_id',$asset->id)->where('event','like','lifecycle.%')->exists()
                        || DB::table('asset_disposals')->where('asset_id',$asset->id)->exists()) {
                        throw new RuntimeException('Aset demo telah memiliki riwayat lifecycle; purge dibatalkan: '.$asset->inventory_id);
                    }
                    $identity = $expectedAssets[$asset->inventory_id] ?? null;
                    if (! $identity || ($asset->serial !== 'DEMO-SN-'.$identity && $asset->document !== 'DEMO/PENGADAAN/'.$identity)) {
                        throw new RuntimeException('Identitas aset ambigu: '.$asset->inventory_id);
                    }
                }
                $users = DB::table('users')->whereIn('email', array_keys($expectedUsers))->lockForUpdate()->get()->filter(function ($user) use ($expectedUsers) {
                    if ($user->role === 'admin') {
                        return false;
                    }
                    if ($user->role !== 'user' || ! isset($expectedUsers[$user->email]) || $user->nip !== $expectedUsers[$user->email]) {
                        throw new RuntimeException('Identitas akun ambigu: '.$user->email);
                    }
                    return true;
                });
                $opds = DB::table('opds')->whereIn('name', ['Badan Pendapatan Daerah (Demo)', 'Badan Penanggulangan Bencana Daerah (Demo)'])->lockForUpdate()->get()->filter(fn ($opd) => in_array($opd->name, ['Badan Pendapatan Daerah (Demo)', 'Badan Penanggulangan Bencana Daerah (Demo)'], true));

                $assetIds = $assets->pluck('id')->map(fn ($id) => (int) $id)->all();
                $userIds = $users->pluck('id')->map(fn ($id) => (int) $id)->all();
                $opdIds = $opds->pluck('id')->map(fn ($id) => (int) $id)->all();
                $emails = $users->pluck('email')->all();

                if (DB::table('user_opd_assignments')->whereNotIn('user_id', $userIds)->whereIn('opd_id', $opdIds)->exists()
                    || DB::table('user_opd_assignments')->whereIn('user_id', $userIds)->whereNotIn('opd_id', $opdIds)->exists()) {
                    throw new RuntimeException('Penugasan Unit Kerja tambahan mencampur data asli dan demo.');
                }
                // Never detach real records from dummy users/OPDs automatically.
                if (DB::table('assets')->whereNotIn('id', $assetIds)->where(function ($q) use ($userIds, $opdIds) {
                    $q->whereIn('holder_id', $userIds)->orWhereIn('opd_id', $opdIds);
                })->exists() || DB::table('users')->whereNotIn('id', $userIds)->whereIn('opd_id', $opdIds)->exists()) {
                    throw new RuntimeException('Data asli masih terhubung ke akun atau Unit Kerja demo. Periksa relasi terlebih dahulu.');
                }
                foreach ($assets as $asset) {
                    if ($asset->holder_id !== null && ! in_array((int) $asset->holder_id, $userIds, true)) {
                        throw new RuntimeException('Aset demo memiliki pemegang non-demo: '.$asset->inventory_id);
                    }
                }
                $basts = DB::table('basts')->where(function ($q) use ($assetIds, $userIds) {
                    $q->whereIn('asset_id', $assetIds)->orWhereIn('pending_asset_id', $assetIds)
                        ->orWhereIn('manager_id', $userIds)->orWhereIn('user_id', $userIds)->orWhereIn('responsible_id', $userIds);
                })->lockForUpdate()->get();
                foreach ($basts as $bast) {
                    if (! in_array((int) $bast->asset_id, $assetIds, true)
                        || ($bast->pending_asset_id !== null && ! in_array((int) $bast->pending_asset_id, $assetIds, true))
                        || ! in_array((int) $bast->manager_id, $userIds, true)
                        || ! in_array((int) $bast->user_id, $userIds, true)
                        || ! in_array((int) $bast->responsible_id, $userIds, true)) {
                        throw new RuntimeException('BAST mencampur data asli dan demo: '.$bast->number);
                    }
                }
                $bastIds = $basts->pluck('id')->map(fn ($id) => (int) $id)->all();
                if (DB::table('bast_additional_assets')->whereIn('bast_id', $bastIds)->orWhereIn('asset_id', $assetIds)->exists()) {
                    throw new RuntimeException('Purge ditolak: data demo terhubung dengan dokumen multi-aset.');
                }
                if (DB::table('bast_evidence')->whereIn('bast_id', $bastIds)->exists()) {
                    throw new RuntimeException('Purge ditolak: BAST memiliki draf unggahan atau arsip bertanda tangan.');
                }
                $histories = DB::table('asset_histories')->where(function ($q) use ($assetIds, $bastIds) {
                    $q->whereIn('asset_id', $assetIds)->orWhereIn('bast_id', $bastIds);
                })->lockForUpdate()->get();
                foreach ($histories as $history) {
                    if (! in_array((int) $history->asset_id, $assetIds, true)
                        || ($history->bast_id !== null && ! in_array((int) $history->bast_id, $bastIds, true))) {
                        throw new RuntimeException('Riwayat aset mencampur data asli dan demo: '.$history->id);
                    }
                }

                $targets = ['asset' => $assetIds, 'bast' => $bastIds, 'user' => $userIds, 'opd' => $opdIds];
                $auditIds = [];
                foreach (DB::table('audits')->orderBy('id')->cursor() as $audit) {
                    $data = json_decode($audit->data, true);
                    $dummyActor = in_array((int) $audit->actor_id, $userIds, true);
                    $dummyTarget = false;
                    $otherTarget = false;
                    foreach ($targets as $key => $ids) {
                        if (is_array($data) && isset($data[$key]) && is_numeric($data[$key])) {
                            if (in_array((int) $data[$key], $ids, true)) {
                                $dummyTarget = true;
                            } else {
                                $otherTarget = true;
                            }
                        }
                    }
                    if (($dummyActor && ! $dummyTarget) || ($dummyTarget && $otherTarget)) {
                        throw new RuntimeException('Audit berisi relasi tidak pasti atau non-demo: '.$audit->id);
                    }
                    if ($dummyTarget) {
                        $auditIds[] = (int) $audit->id;
                    }
                }

                // Foreign-key-safe order; no global truncation or schema changes.
                $queries = [
                    'audits' => DB::table('audits')->whereIntegerInRaw('id', $auditIds),
                    'asset_histories' => DB::table('asset_histories')->whereIntegerInRaw('id', $histories->pluck('id')->all()),
                    'basts' => DB::table('basts')->whereIntegerInRaw('id', $bastIds),
                    'assets' => DB::table('assets')->whereIntegerInRaw('id', $assetIds),
                    'sessions' => DB::table('sessions')->whereIn('user_id', $userIds),
                    'password_reset_tokens' => DB::table('password_reset_tokens')->whereIn('email', $emails),
                    'user_opd_assignments' => DB::table('user_opd_assignments')->whereIn('user_id', $userIds),
                    'users' => DB::table('users')->whereIn('id', $userIds),
                    'opds' => DB::table('opds')->whereIn('id', $opdIds),
                ];

                $this->info('Database: '.DB::connection()->getDatabaseName());
                $rows = [];
                foreach ($queries as $table => $query) {
                    $rows[] = [$table, $query->count()];
                }
                $this->table(['Tabel', 'Record dummy'], $rows);
                if (! $this->option('apply')) {
                    $this->info('Preview saja. Tidak ada perubahan. Gunakan --apply setelah backup dan hentikan akses aplikasi.');
                    return self::SUCCESS;
                }
                foreach ($queries as $query) {
                    $query->delete();
                }
                return self::SUCCESS;
            });
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            $this->error('Pembersihan dibatalkan. Transaksi tidak disimpan.');
            return self::FAILURE;
        }
    }
}
