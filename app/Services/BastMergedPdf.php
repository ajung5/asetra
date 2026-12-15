<?php

namespace App\Services;

use Barryvdh\DomPDF\PDF;
use App\Models\Bast;
use Illuminate\Http\Response;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class BastMergedPdf
{
    private ?string $bytes = null;

    public function __construct(private PDF $main, private ?PDF $appendix, private Bast $bast, private bool $includePhotos = true) {}

    public function output(): string
    {
        if ($this->bytes !== null) {
            return $this->bytes;
        }
        $merged = new Fpdi('P', 'pt');
        $merged->SetAutoPageBreak(false);
        foreach (array_filter([$this->main, $this->appendix]) as $part) {
            $count = $merged->setSourceFile(StreamReader::createByString($part->output()));
            for ($page = 1; $page <= $count; $page++) {
                $template = $merged->importPage($page);
                $size = $merged->getTemplateSize($template);
                $merged->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $merged->useTemplate($template, 0, 0, $size['width'], $size['height']);
            }
        }

        if ($this->includePhotos) BastPhotoAppendix::appendTo($merged, $this->bast, 72 / 25.4);
        return $this->bytes = $merged->Output('S');
    }

    private function response(string $filename, string $disposition): Response
    {
        $bytes = $this->output();

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $filename),
            'Content-Length' => (string) strlen($bytes),
        ]);
    }

    public function stream(string $filename = 'document.pdf'): Response
    {
        return $this->response($filename, 'inline');
    }

    public function download(string $filename = 'document.pdf'): Response
    {
        return $this->response($filename, 'attachment');
    }
}
