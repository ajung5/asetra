<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bast_presets', function (Blueprint $table) {
            $table->string('default_key', 32)->nullable()->unique();
        });

        foreach (['handover' => 'BAST', 'return' => 'BAP'] as $type => $label) {
            foreach (['single' => '1 item aset', 'multiple' => 'Multi-aset'] as $scope => $scopeLabel) {
                DB::table('bast_presets')->insert([
                    'type' => $type, 'asset_scope' => $scope, 'default_key' => $type.':'.$scope,
                    'name' => 'Standar '.$label.' — '.$scopeLabel, 'active' => true, 'revision' => 1,
                    'content' => json_encode($this->defaults($type), JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Do not discard edited text on rollback; the records become ordinary presets.
        Schema::table('bast_presets', function (Blueprint $table) {
            $table->dropUnique(['default_key']);
            $table->dropColumn('default_key');
        });
    }

    private function defaults(string $type): array
    {
        $return = $type === 'return';

        return [
            'title' => "BERITA ACARA SERAH TERIMA\n".($return ? 'PENGEMBALIAN' : 'PENYERAHAN')." BARANG INVENTARIS\nMILIK PEMERINTAH DAERAH KABUPATEN SUBANG\nPADA {unit_pemilik}",
            'opening' => 'Pada hari ini {tanggal}, kami yang bertanda tangan di bawah ini:',
            'transfer' => ($return ? 'Menyerahkan pengembalian' : 'Menyerahkan').' barang inventaris milik Pemerintah Daerah Kabupaten Subang pada {unit_pemilik}, kepada:',
            'terms' => $return ? '' : implode("\n", [
                '1. Barang Inventaris yang dipinjamkan tersebut merupakan Barang Milik Daerah Pemerintah Kabupaten Subang yang dipergunakan untuk menunjang pelaksanaan tugas, fungsi, dan kegiatan operasional kedinasan sesuai dengan peruntukannya.',
                '2. Sejak Berita Acara Serah Terima Peminjaman ini ditandatangani, segala bentuk pengamanan, pengurusan dan pemeliharaan kehilangan atas Barang Inventaris/BMD yang menjadi objek peminjaman tersebut di atas sepenuhnya menjadi tanggung jawab Peminjam.',
                '3. Barang Inventaris tersebut tidak diperbolehkan:',
                'a. Dipindahtangankan atau dipinjamkan kepada pihak lain dalam bentuk apapun;',
                'b. Diubah atau dimodifikasi pengaturannya, termasuk konfigurasi perangkat, reset, atau pemasangan perangkat lunak/pengaturan lain tanpa persetujuan Pengurus Barang;',
                'c. Dibuka, dilepas, atau dirusak stempel, label, atau tanda inventaris yang melekat pada perangkat (termasuk segel pengamanan);',
                'd. Digunakan untuk kepentingan di luar tugas kedinasan;',
                'e. Apabila Peminjam alih tugas, mutasi, atau pensiun, maka Barang Inventaris dimaksud wajib diserahkan kembali kepada Dinas Komunikasi dan Informatika melalui petugas Pengurus Barang.',
                'Apabila terjadi kehilangan atas Barang Inventaris/BMD tersebut di atas sepenuhnya menjadi kewajiban dan tanggung jawab Peminjam untuk diproses melalui Tuntutan Ganti Rugi (TGR) sesuai dengan peraturan perundang-undangan yang berlaku.',
            ]),
            'closing' => 'Demikian Berita Acara Serah Terima '.($return ? 'Pengembalian ' : '').'ini dibuat dalam rangkap 2 (dua) untuk dipergunakan sebagaimana mestinya.',
        ];
    }
};
