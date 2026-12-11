<?php

namespace App\Services;

use App\Models\Bast;
use Illuminate\Support\Carbon;

final class BastAppendix
{
    // The supplied A4 landscape reference has 263 mm of usable page width.
    public const COLUMNS = [
        'No.' => 10,
        'Nama Barang / Merek / Tipe' => 58,
        'Kode Barang' => 32,
        'ID Barang' => 22.5,
        'Tahun Perolehan' => 22,
        'Nomor Seri (SN)' => 36,
        'Jumlah / Satuan' => 19.5,
        'Kelengkapan' => 33,
        'Kondisi / Keterangan' => 30,
    ];

    public static function title(Bast $bast): string
    {
        return $bast->type === 'return'
            ? 'LAMPIRAN BERITA ACARA PENGEMBALIAN BARANG'
            : 'LAMPIRAN BERITA ACARA SERAH TERIMA BARANG';
    }

    public static function subtitle(Bast $bast): string
    {
        return 'BARANG INVENTARIS '.mb_strtoupper($bast->snapshot['opd']['name'] ?? 'PEMERINTAH DAERAH KABUPATEN SUBANG');
    }

    public static function parties(Bast $bast): array
    {
        $s = $bast->snapshot;
        $owner = $bast->twoParty() ? ($s['responsible'] ?? []) : ($s['manager'] ?? []);
        $holder = $s['user'] ?? [];

        return $bast->type === 'return' ? [$holder, $owner] : [$owner, $holder];
    }

    public static function rows(array $items): array
    {
        $rows = [];
        foreach ($items as $i => $asset) {
            $text = static fn ($key) => filled($asset[$key] ?? null) ? trim((string) $asset[$key]) : '—';
            $serial = [$text('serial')];
            if (filled($asset['imei'] ?? null)) {
                $serial[] = 'IMEI: '.$text('imei');
            }
            $rows[] = [
                [(string) ($i + 1)],
                [$text('name'), $text('brand'), $text('model')],
                [$text('code')],
                [$text('inventory_id')],
                [filled($asset['acquired_at'] ?? null) ? Carbon::parse($asset['acquired_at'])->setTimezone(config('app.timezone'))->format('Y') : '—'],
                $serial,
                ['1 '.$text('unit')],
                [$text('accessories')],
                [$text('condition')],
            ];
        }

        return $rows;
    }
}
