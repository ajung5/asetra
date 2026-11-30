<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoInventorySeeder extends Seeder
{
    public const PASSWORD = 'AsetraDemo!2026';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Dummy inventory hanya boleh dibuat pada APP_ENV=local atau testing.');
        }

        DB::transaction(function (): void {
            $password = Hash::make(self::PASSWORD);
            $workflow = app(BastWorkflow::class);
            $acquired = now()->subYear()->startOfYear()->toDateString();
            $handover = now()->subYear()->startOfYear()->addMonth()->toDateString();

            foreach ($this->departments() as $slug => $department) {
                // Reuse the default Diskominfo without changing its existing letterhead.
                $opd = Opd::firstOrCreate(['name' => $department['name']], [
                    'address' => $department['address'],
                    'phone' => $department['phone'],
                ]);
                $people = $this->people($opd, $slug, $password);

                foreach ($this->catalog() as $offset => [$name, $category, $brand, $model, $price, $accessories]) {
                    $sequence = $offset + 1;
                    $identity = strtoupper($slug).'-'.sprintf('%03d', $sequence);
                    $inventoryId = 'DEMO-'.$identity;
                    $number = 'DEMO/BAST/'.$identity;
                    $existing = Asset::where('inventory_id', $inventoryId)->first();
                    if ($existing) {
                        // Never reset a demo asset that has since been edited or returned.
                        if ($existing->opd_id !== $opd->id || ! Bast::where('asset_id', $existing->id)->where('number', $number)->exists()) {
                            throw new RuntimeException("ID {$inventoryId} sudah dipakai data lain/tidak lengkap; seeder dibatalkan tanpa menimpa data.");
                        }

                        continue;
                    }

                    $asset = Asset::create([
                        'uuid' => (string) Str::uuid(),
                        'inventory_id' => $inventoryId,
                        'code' => 'DEMO-KODE-'.sprintf('%03d', $sequence),
                        'name' => $name,
                        'category' => $category,
                        'brand' => $brand,
                        'model' => $model,
                        'serial' => 'DEMO-SN-'.$identity,
                        'imei' => $category === 'Komunikasi' ? 'DEMO-IMEI-'.$identity : null,
                        'acquired_at' => $acquired,
                        'price' => $price,
                        'source' => 'APBD (simulasi)',
                        'vendor' => 'CV Penyedia Contoh (dummy)',
                        'document' => 'DEMO/PENGADAAN/'.$identity,
                        'accessories' => $accessories,
                        'condition' => 'Baik',
                        'location' => ['Ruang Sekretariat', 'Ruang Pelayanan', 'Ruang Operasional'][$offset % 3],
                        'unit' => 'Unit',
                        'note' => 'DATA DUMMY — untuk pengujian aplikasi, bukan inventaris resmi.',
                        'opd_id' => $opd->id,
                    ]);
                    AssetHistory::create([
                        'asset_id' => $asset->id,
                        'event' => 'registered',
                        'snapshot' => ['before' => null, 'after' => $asset->toArray(), 'actor' => 'DemoInventorySeeder'],
                    ]);

                    $manager = $people['manager'][$offset % 3];
                    $holder = $people['holder'][$offset % 6];
                    $responsible = $people['responsible'][$offset % 3];
                    // Exercise the same validation, snapshot, history, and approval path as real BAST.
                    $bast = $workflow->create($manager, [
                        'number' => $number,
                        'type' => 'handover',
                        'occurred_at' => $handover,
                        'asset_id' => $asset->id,
                        'manager_id' => $manager->id,
                        'user_id' => $holder->id,
                        'responsible_id' => $responsible->id,
                    ]);
                    foreach ([$manager, $holder, $responsible] as $signer) {
                        $workflow->approve($signer, $bast);
                    }
                }
            }
        });

        $this->command?->info('Dummy inventory siap: 3 OPD, 36 akun non-admin, 30 aset, 30 BAST. Data yang sudah ada tidak direset. Lihat docs/DUMMY_DATA.md.');
    }

    private function people(Opd $opd, string $slug, string $password): array
    {
        $result = [];
        $names = [
            'holder' => ['Rizky Pratama', 'Dewi Anggraini', 'Andi Setiawan', 'Siti Nurhaliza', 'Budi Santoso', 'Nadia Putri'],
            'manager' => ['Ratna Wulandari', 'Fajar Maulana', 'Intan Permata'],
            'responsible' => ['Hendra Saputra', 'Rina Kurniasih', 'Dedi Firmansyah'],
        ];
        $labels = ['holder' => 'pengguna', 'manager' => 'pengelola', 'responsible' => 'penanggungjawab'];
        foreach ($names as $function => $list) {
            foreach ($list as $offset => $name) {
                $sequence = sprintf('%02d', $offset + 1);
                $email = "{$labels[$function]}{$sequence}.{$slug}@asetra.example.test";
                $nip = 'DUMMY-'.strtoupper($slug).'-'.strtoupper($function).'-'.$sequence;
                $user = User::where('email', $email)->first();
                if ($user && ($user->admin() || $user->opd_id !== $opd->id || $user->nip !== $nip)) {
                    throw new RuntimeException("Email {$email} sudah dipakai akun lain/admin; seeder dibatalkan tanpa mengubah akun.");
                }
                $result[$function][] = $user ?? User::create([
                    'name' => $name.' (Demo '.strtoupper($slug).')',
                    'email' => $email,
                    'password' => $password,
                    'role' => 'user',
                    'functions' => [$function],
                    'opd_id' => $opd->id,
                    'nip' => $nip,
                    'position' => ['holder' => 'Staf Pengguna Aset', 'manager' => 'Pengelola Aset', 'responsible' => 'Penanggung Jawab Aset'][$function].' (Dummy)',
                    'active' => true,
                ]);
            }
        }

        return $result;
    }

    private function departments(): array
    {
        return [
            'diskominfo' => ['name' => 'Dinas Komunikasi dan Informatika', 'address' => 'Jalan Mayjen Soetoyo Nomor 46, Subang, Jawa Barat 41211', 'phone' => 'Telepon (0260) 411318, Faksimile (0260) 411318'],
            'bapenda' => ['name' => 'Badan Pendapatan Daerah (Demo)', 'address' => 'Alamat contoh Bapenda, Kabupaten Subang — DATA DUMMY', 'phone' => 'Tidak tersedia (dummy)'],
            'bpbd' => ['name' => 'Badan Penanggulangan Bencana Daerah (Demo)', 'address' => 'Alamat contoh BPBD, Kabupaten Subang — DATA DUMMY', 'phone' => 'Tidak tersedia (dummy)'],
        ];
    }

    private function catalog(): array
    {
        // Prices and codes are illustrative, not procurement references or official classifications.
        return [
            ['Laptop Lenovo ThinkPad E14', 'Elektronik', 'Lenovo', 'ThinkPad E14', 14000000, 'Charger, tas laptop'],
            ['PC Dell OptiPlex', 'Elektronik', 'Dell', 'OptiPlex 7010', 12000000, 'Keyboard, mouse, kabel daya'],
            ['Printer Epson EcoTank', 'Elektronik', 'Epson', 'L3250', 3500000, 'Kabel daya, kabel USB'],
            ['Monitor LG 24 inci', 'Elektronik', 'LG', '24MR400', 2200000, 'Kabel HDMI, kabel daya'],
            ['Handy Talky Hytera', 'Komunikasi', 'Hytera', 'PNC 380 Pro', 5000000, "Charger\nBaterai\nBeltclip\nTali gantungan"],
            ['Router MikroTik', 'Jaringan', 'MikroTik', 'RB750Gr3', 1000000, 'Adaptor daya'],
            ['Switch jaringan', 'Jaringan', 'TP-Link', 'TL-SG1024D', 1800000, 'Kabel daya, bracket rack'],
            ['UPS APC', 'Elektronik', 'APC', 'BX1200', 2500000, 'Kabel daya'],
            ['Proyektor Epson', 'Elektronik', 'Epson', 'EB-X49', 7500000, 'Remote, kabel HDMI, tas'],
            ['Kursi kerja', 'Furnitur', 'Chitose', 'Ergonomic', 1800000, 'Sandaran dan roda lengkap'],
        ];
    }
}
