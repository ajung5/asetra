<?php

namespace App\Services;

use App\Models\Bast;
use setasign\Fpdi\Fpdi;

final class BastPhotoAppendix
{
    public static function hasPhotos(Bast $bast): bool
    {
        $items = $bast->snapshot['assets'] ?? [];
        return count($items) > 1 && collect($items)->contains(fn ($item) =>
            !empty($item['photo_ids']) || (!empty($bast->snapshot['preview']) && isset($item['demo_photo'])));
    }

    /** Append after the existing inventory table, never modify its nine columns. */
    public static function appendTo(Fpdi $pdf, Bast $bast, float $unit = 1): void
    {
        if (!self::hasPhotos($bast)) {
            return;
        }
        $mm = static fn (float $value): float => $value * $unit;
        $text = static function ($value, int $limit = 90): string {
            $clean = mb_substr(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', (string) $value) ?? '', 0, $limit);
            return iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean) ?: '-';
        };
        $write = static function ($x, $y, $w, $h, $value, $align = 'L') use ($pdf, $mm): void {
            $pdf->SetXY($mm($x), $mm($y));
            $pdf->Cell($mm($w), $mm($h), $value, 0, 0, $align);
        };
        $count = 0;
        foreach ($bast->assetsSnapshot() as $index => $item) {
            $ids = $item['photo_ids'] ?? [];
            $demo = !empty($bast->snapshot['preview']) && in_array($item['demo_photo'] ?? '', ['laptop', 'router'], true);
            if (!$ids && !$demo) {
                continue;
            }
            if ($count % 2 === 0) {
                $pdf->AddPage('L', [$mm(210), $mm(297)]);
                $pdf->SetTextColor(17, 17, 17);
                $pdf->SetFont('Arial', 'B', 12);
                $write(17, 13, 263, 7, 'LAMPIRAN FOTO ASET - '.($bast->type === 'return' ? 'BAP' : 'BAST'), 'C');
                $pdf->SetFont('Arial', '', 10);
                $write(17, 22, 170, 6, 'Nomor: '.$text($bast->number, 75));
                $write(192, 22, 88, 6, 'Tanggal: '.$bast->occurred_at->format('d-m-Y'), 'R');
                if ($bast->status !== 'completed' || !empty($bast->snapshot['preview'])) {
                    $pdf->SetFont('Arial', 'B', 8);
                    $stamp = !empty($bast->snapshot['preview']) ? 'PREVIEW - BUKAN DOKUMEN RESMI'
                        : ($bast->status === 'cancelled' ? 'DIBATALKAN' : 'DRAFT - MENUNGGU PERSETUJUAN');
                    $write(17, 7, 263, 5, $stamp, 'C');
                }
                $pdf->SetDrawColor(180, 180, 180);
                $pdf->Line($mm(17), $mm(30), $mm(280), $mm(30));
                $pdf->SetFont('Arial', '', 8);
                $write(17, 197, 263, 5, 'Asetra v'.config('asetra.version').' | Dokumen '.$text($bast->uuid, 70));
            }
            $y = 34 + ($count % 2) * 79;
            $pdf->SetFont('Arial', 'B', 10);
            $name = $text(($index + 1).'. '.$item['name'], 160);
            while ($pdf->GetStringWidth($name) > $mm(261) && strlen($name) > 4) {
                $name = substr($name, 0, -4).'...';
            }
            $write(17, $y, 263, 5, $name);
            $pdf->SetFont('Arial', '', 8);
            $write(17, $y + 5, 263, 5, 'ID: '.$text($item['inventory_id'], 100));
            $pdf->SetFont('Arial', '', 9);
            $photoCount = $demo ? 1 : count($ids);
            for ($i = 0; $i < $photoCount; $i++) {
                $bytes = $demo
                    ? file_get_contents(resource_path('demo/asset-photo-'.$item['demo_photo'].'.jpg'))
                    : AssetPhotos::bytes($item['uuid'], $ids[$i]);
                $info = getimagesizefromstring($bytes);
                $scale = min(82 / $info[0], 53 / $info[1]);
                $w = $info[0] * $scale;
                $h = $info[1] * $scale;
                $x = 17 + $i * 89;
                $pdf->Rect($mm($x), $mm($y + 11), $mm(85), $mm(55));
                $path = tempnam(sys_get_temp_dir(), 'asetra-photo-');
                if ($path === false) {
                    throw new \RuntimeException('Tidak dapat menyiapkan foto lampiran.');
                }
                try {
                    if (file_put_contents($path, $bytes) !== strlen($bytes)) {
                        throw new \RuntimeException('Tidak dapat menyiapkan foto lampiran.');
                    }
                    $pdf->Image($path, $mm($x + (85 - $w) / 2), $mm($y + 11 + (55 - $h) / 2), $mm($w), $mm($h), 'JPG');
                } finally {
                    @unlink($path);
                }
                $write($x, $y + 67, 85, 5, 'Foto '.($i + 1).($demo ? ' (contoh)' : ''), 'C');
            }
            ++$count;
        }
    }
}
