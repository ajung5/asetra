<?php

namespace App\Services;

use App\Models\Bast;

final class BastPresetText
{
    public const TOKENS = [
        '{nomor}', '{tanggal}', '{unit_pemilik}', '{unit_pengguna}',
        '{pengguna}', '{penanggung_jawab}', '{jumlah_aset}', '{pihak_penyerah}', '{pihak_penerima}',
    ];

    public static function defaults(string $type): array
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

    /** Plain-text substitution only; never evaluate a template as PHP or Blade. */
    public static function render(string $text, Bast $bast): string
    {
        $s = $bast->snapshot;
        $ownerParty = $bast->twoParty() ? ($s['responsible'] ?? []) : ($s['manager'] ?? []);
        $holder = $s['user'] ?? [];
        $return = $bast->type === 'return';

        return strtr($text, [
            '{nomor}' => $bast->number,
            '{tanggal}' => IndonesianDate::full($bast->occurred_at),
            '{unit_pemilik}' => $s['opd']['name'] ?? '—',
            '{unit_pengguna}' => $s['holder_opd']['name'] ?? ($s['opd']['name'] ?? '—'),
            '{pengguna}' => $holder['name'] ?? '—',
            '{penanggung_jawab}' => $s['responsible']['name'] ?? '—',
            '{jumlah_aset}' => (string) count($bast->assetsSnapshot()),
            '{pihak_penyerah}' => ($return ? $holder : $ownerParty)['name'] ?? '—',
            '{pihak_penerima}' => ($return ? $ownerParty : $holder)['name'] ?? '—',
        ]);
    }
}
