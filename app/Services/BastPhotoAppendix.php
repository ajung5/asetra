<?php

namespace App\Services;

use App\Models\Bast;
use setasign\Fpdi\Fpdi;

final class BastPhotoAppendix
{
    public static function hasPhotos(Bast $bast): bool
    {
        $snapshot = $bast->snapshot ?? [];
        $items = $snapshot['assets'] ?? (isset($snapshot['asset']) ? [$snapshot['asset']] : []);
        return collect($items)->contains(fn ($item) =>
            self::primaryPhotoId($item) !== null || (!empty($snapshot['preview'])
                && in_array($item['demo_photo'] ?? '', ['laptop', 'router'], true)));
    }

    /** The first retained photo in the snapshot is the primary photo. */
    public static function primaryPhotoId(array $item): ?string
    {
        return $item['photo_ids'][0] ?? null;
    }

    /** A uniform 3:2 canvas; preserve all content with white padding, not cropping. */
    public static function fitPhoto(string $bytes): string
    {
        $source = @imagecreatefromstring($bytes);
        if (!$source) {
            throw new \RuntimeException('Foto lampiran tidak dapat dibaca.');
        }
        $canvas = imagecreatetruecolor(810, 540);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        $scale = min(810 / imagesx($source), 540 / imagesy($source));
        $w = max(1, (int) round(imagesx($source) * $scale));
        $h = max(1, (int) round(imagesy($source) * $scale));
        imagecopyresampled($canvas, $source, intdiv(810 - $w, 2), intdiv(540 - $h, 2), 0, 0, $w, $h, imagesx($source), imagesy($source));
        ob_start();
        imagejpeg($canvas, null, 80);
        $jpeg = ob_get_clean();
        if (!is_string($jpeg) || $jpeg === '') {
            throw new \RuntimeException('Foto lampiran tidak dapat diproses.');
        }

        return $jpeg;
    }

    /** Append after the main document or its multi-asset inventory table. */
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
        $items = $bast->assetsSnapshot();
        foreach ($items as $index => $item) {
            $photoId = self::primaryPhotoId($item);
            $demo = !empty($bast->snapshot['preview']) && in_array($item['demo_photo'] ?? '', ['laptop', 'router'], true);
            if (!$photoId && !$demo) {
                continue;
            }
            if ($count % 6 === 0) {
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
            // Three assets across and two rows on each A4 landscape page.
            $slot = $count % 6;
            $x = count($items) === 1 ? 106 : 17 + ($slot % 3) * 89;
            $y = 34 + intdiv($slot, 3) * 79;
            $pdf->SetFont('Arial', 'B', 10);
            $name = $text(($index + 1).'. '.$item['name'], 160);
            while ($pdf->GetStringWidth($name) > $mm(83) && strlen($name) > 4) {
                $name = substr($name, 0, -4).'...';
            }
            $write($x, $y, 85, 5, $name);
            $pdf->SetFont('Arial', '', 7);
            $pdf->SetXY($mm($x), $mm($y + 5));
            $pdf->MultiCell($mm(85), $mm(3), 'ID: '.$text($item['inventory_id'], 100), 0, 'L');

            $bytes = $demo
                ? file_get_contents(resource_path('demo/asset-photo-'.$item['demo_photo'].'.jpg'))
                : AssetPhotos::bytes($item['uuid'], $photoId);
            $jpeg = self::fitPhoto($bytes);
            $path = tempnam(sys_get_temp_dir(), 'asetra-photo-');
            if ($path === false) {
                throw new \RuntimeException('Tidak dapat menyiapkan foto lampiran.');
            }
            try {
                if (file_put_contents($path, $jpeg) !== strlen($jpeg)) {
                    throw new \RuntimeException('Tidak dapat menyiapkan foto lampiran.');
                }
                $pdf->Image($path, $mm($x + 2), $mm($y + 16), $mm(81), $mm(54), 'JPG');
                $pdf->Rect($mm($x + 2), $mm($y + 16), $mm(81), $mm(54));
            } finally {
                @unlink($path);
            }
            $pdf->SetFont('Arial', '', 8);
            $write($x, $y + 71, 85, 5, $demo ? 'Foto utama (contoh)' : 'Foto utama', 'C');
            ++$count;
        }
    }
}
