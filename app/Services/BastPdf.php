<?php

namespace App\Services;

use App\Models\Bast;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;

final class BastPdf
{
    public static function make(Bast $bast): PdfDocument
    {
        $pdf = Pdf::loadView('basts.pdf', compact('bast'))->setPaper('a4', 'portrait');
        $options = $pdf->getDomPDF()->getOptions();
        // Dompdf's default 1.1 inflates actual font metrics, even with explicit CSS line-height.
        // Keep Arial at 12pt; use native font metrics only for the BAST renderer.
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
