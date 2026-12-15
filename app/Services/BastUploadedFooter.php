<?php

namespace App\Services;

use App\Models\Bast;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Decorate ONLY an uploaded BAST draft for PDF preview/download.
 * The original PDF bytes remain unchanged in BastEvidence (sha256-verifiable).
 * Never use this routine for externally signed PDFs, as rewriting invalidates signatures.
 */
final class BastUploadedFooter
{
    public static function render(Bast $bast, string $original): string
    {
        if (!class_exists(Fpdi::class)) {
            throw new \RuntimeException(
                'PDF footer membutuhkan setasign/fpdf dan setasign/fpdi. Jalankan composer install.'
            );
        }

        try {
            $pdf = new Fpdi('P', 'mm');
            $pdf->SetAutoPageBreak(false);
            $pages = $pdf->setSourceFile(StreamReader::createByString($original));
            if ($pages < 1 || $pages > 100) {
                throw new \RuntimeException('Jumlah halaman PDF di luar batas 1 sampai 100.');
            }

            $footer = ! empty($bast->snapshot['preview'])
                ? 'Asetra v'.config('asetra.version').' - PREVIEW - BUKAN DOKUMEN RESMI'
                : 'Asetra v'.config('asetra.version').' '.chr(149).' Dokumen '.$bast->uuid;
            for ($page = 1; $page <= $pages; $page++) {
                // Source documents may be portrait, landscape or non-A4.
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);
                $width = (float) $size['width'];
                $height = (float) $size['height'];
                if ($width <= 20 || $height <= 30 || $width > 1000 || $height > 1000) {
                    throw new \RuntimeException('Ukuran halaman PDF tidak didukung.');
                }
                $pdf->AddPage($size['orientation'], [$width, $height]);
                // Slightly reduce all source content so the footer never overlays text.
                // Its original aspect ratio and target page size remain unchanged.
                $scale = min(($width - 3) / $width, ($height - 13) / $height);
                $scaledWidth = $width * $scale;
                $scaledHeight = $height * $scale;
                $x = ($width - $scaledWidth) / 2;
                $pdf->useTemplate($template, $x, 1.2, $scaledWidth, $scaledHeight);

                $pdf->SetFont('Arial', '', 7);
                $pdf->SetTextColor(119, 119, 119);
                $pdf->SetXY(10, $height - 9);
                $pdf->Cell($width - 20, 4, $footer, 0, 0, 'L', false);
            }
            BastPhotoAppendix::appendTo($pdf, $bast);
            return $pdf->Output('S');
        } catch (\Throwable $e) {
            Log::warning('Draf BAST tidak dapat diberi footer saat pratinjau.', [
                'bast_id' => $bast->id,
                'error_type' => get_class($e),
            ]);
            throw new HttpException(422,
                'PDF draf unggahan tidak dapat diproses untuk footer. Coba simpan ulang PDF tanpa password ' .
                'dan tanpa object-stream terkompresi, lalu unggah ulang. File asli tetap tersimpan.');
        }
    }
}
