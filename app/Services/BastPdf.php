<?php

namespace App\Services;

use App\Models\Bast;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;

final class BastPdf
{
    public static function make(Bast $bast): PdfDocument|BastMergedPdf
    {
        $multi = count($bast->assetsSnapshot()) > 1;
        $main = self::configure(Pdf::loadView('basts.pdf', ['bast' => $bast, 'omitAppendix' => $multi])->setPaper('a4', 'portrait'));
        if (! $multi) {
            return BastPhotoAppendix::hasPhotos($bast)
                ? new BastMergedPdf($main, null, $bast)
                : $main;
        }
        $appendix = self::configure(Pdf::loadView('basts.pdf-appendix-document', [
            'bast' => $bast, 'items' => $bast->assetsSnapshot(),
        ])->setPaper('a4', 'landscape'));

        return new BastMergedPdf($main, $appendix, $bast);
    }

    private static function configure(PdfDocument $pdf): PdfDocument
    {
        $options = $pdf->getDomPDF()->getOptions();
        // Keep Arial with native font metrics for BAST and BAP.
        $options->setFontHeightRatio(1.0);
        foreach (array_unique([$options->getFontDir(), $options->getFontCache()]) as $directory) {
            if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
                throw new \RuntimeException('Direktori cache font PDF tidak dapat dibuat: '.$directory);
            }
            if (! is_writable($directory)) {
                throw new \RuntimeException('Direktori cache font PDF tidak dapat ditulis: '.$directory);
            }
        }

        return $pdf;
    }
}
