<?php

namespace App\Services;

use App\Models\Opd;
use App\Models\User;
use Illuminate\Support\Collection;

class ImportSchema {
    public const ASSET_COORDINATE_HEADERS = ['latitude', 'longitude', 'tampilkan_peta_qr'];

    public const FUNCTIONS = ['pengelola' => 'manager', 'pengguna' => 'holder', 'penanggung_jawab' => 'responsible'];

    public static function authorize(User $actor, string $kind): void {
        abort_unless(in_array($kind, ['assets', 'users', 'opds'], true), 404);
        abort_unless($actor->active, 403);
        if (in_array($kind, ['users', 'opds'], true)) {
            abort_unless($actor->admin(), 403);
        } else {
            Access::manage($actor);
        }
    }

    public static function opds(User $actor): Collection {
        return Opd::query()
            ->when(!$actor->admin(), fn($q) => $q->whereIn('id', $actor->opdIdsForFunctions(['manager'])))
            ->orderBy('name')
            ->get();
    }

    public static function limit(string $kind): int {
        return $kind === 'assets' ? 500 : 100;
    }

    public static function label(string $kind): string {
        return match ($kind) {
            'users' => 'pengguna',
            'opds' => 'Unit Kerja',
            default => 'aset'
        };
    }

    /** Header => [model attribute, required, instruction, example]. */
    public static function columns(string $kind): array {
        if ($kind === 'opds') {
            return [
                'nama_opd' => ['name', true, 'Nama Unit Kerja unik, maksimal 150 karakter.', 'Nama perangkat daerah'],
                'alamat' => ['address', true, 'Alamat kop dokumen, maksimal 400 karakter.', 'Alamat kantor'],
                'telepon' => [
                    'phone',
                    false,
                    'Telepon/faks, maksimal 100 karakter. Gunakan TEXT untuk mempertahankan nol awal.',
                    '0260411318'
                ],
                'latitude' => ['latitude', false, 'Koordinat Unit Kerja, -90 hingga 90. Isi bersama longitude.', '-6.571800'],
                'longitude' => ['longitude', false, 'Koordinat Unit Kerja, -180 hingga 180. Isi bersama latitude.', '107.764400']
            ];
        }
        if ($kind === 'users') {
            return [
                'nama' => ['name', true, 'Nama lengkap pengguna.', 'Siti Rahma'],
                'email' => [
                    'email',
                    true,
                    'Email unik. Email yang sudah ada ditolak; akun lama tidak ditimpa.',
                    'siti.rahma@example.go.id'
                ],
                'nip' => [
                    'nip',
                    false,
                    'Opsional. Jika diisi, format TEXT agar angka panjang dan nol awal tidak berubah. Maksimal 30 karakter.',
                    '198501012010012001'
                ],
                'jabatan' => ['position', true, 'Jabatan untuk identitas penandatangan BAST.', 'Pengelola Barang'],
                'fungsi' => [
                    'functions',
                    true,
                    'pengelola / pengguna / penanggung_jawab. Beberapa fungsi dipisahkan koma.',
                    'pengguna'
                ],
                'opd_id' => [
                    'opd_id',
                    true,
                    'Gunakan ID dari Referensi Unit Kerja. Untuk beberapa Unit Kerja: 1,2,3 (ID pertama utama; jabatan dan fungsi sama).',
                    '1,2'
                ],
                'password' => [
                    'password',
                    true,
                    'Minimal 12 karakter, huruf besar, huruf kecil, angka dan simbol; maksimal 72 byte. Gunakan password berbeda untuk tiap akun.',
                    'Isi password awal masing-masing'
                ],
                'aktif' => ['active', true, '1 = aktif, 0 = nonaktif. Semua akun impor memiliki role user.', '1']
            ];
        }

        return [
            'id_inventaris' => [
                'inventory_id',
                true,
                'Unik. Format TEXT; jangan gunakan ID aset yang sudah ada.',
                'INV-2026-001'
            ],
            'kode_barang' => ['code', true, 'Format TEXT agar nol awal tetap utuh.', '1.3.2.10.01'],
            'nama_aset' => ['name', true, 'Nama aset.', 'Laptop operasional'],
            'kategori' => ['category', true, 'Kategori aset.', 'Komputer'],
            'merek' => ['brand', true, 'Merek aset.', 'Lenovo'],
            'model' => ['model', false, 'Tipe atau model.', 'ThinkPad'],
            'serial' => ['serial', false, 'Unik jika diisi. Format TEXT.', 'SN-001'],
            'imei' => ['imei', false, 'Format TEXT agar digit tetap utuh.', ''],
            'tanggal_perolehan' => [
                'acquired_at',
                true,
                'Tanggal Excel atau teks YYYY-MM-DD; tidak boleh di masa depan.',
                '2026-01-15'
            ],
            'harga' => [
                'price',
                true,
                'Angka rupiah tanpa Rp atau pemisah ribuan. Desimal memakai titik, maksimal 2 angka.',
                '12500000'
            ],
            'sumber_dana' => ['source', false, 'Sumber dana pengadaan.', 'APBD'],
            'penyedia' => ['vendor', false, 'Nama penyedia.', ''],
            'dokumen_pengadaan' => ['document', false, 'Nomor dokumen pengadaan.', ''],
            'kelengkapan' => ['accessories', false, 'Kelengkapan aset, maksimal 1500 karakter.', 'Charger dan tas'],
            'kondisi' => ['condition', true, 'Baik / Rusak ringan / Rusak berat.', 'Baik'],
            'lokasi' => ['location', true, 'Lokasi penempatan.', 'Ruang administrasi'],
            'latitude' => [
                'latitude', false, 'Derajat desimal −90 sampai 90. Isi bersama longitude.', '-6.571800'
            ],
            'longitude' => [
                'longitude', false, 'Derajat desimal −180 sampai 180. Isi bersama latitude.', '107.764400'
            ],
            'tampilkan_peta_qr' => [
                'show_map_on_qr', false, 'Ya untuk QR publik (kedua koordinat wajib). Tidak atau kosong untuk internal.', 'Tidak'
            ],
            'satuan' => ['unit', true, 'Satuan aset.', 'Unit'],
            'catatan' => ['note', false, 'Catatan tambahan, maksimal 1500 karakter.', ''],
            'opd_id' => ['opd_id', true, 'Gunakan ID pada sheet Referensi Unit Kerja.', '1']
        ];
    }
}
