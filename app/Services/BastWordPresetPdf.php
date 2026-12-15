<?php

namespace App\Services;

use App\Models\Bast;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** PDF result for a native Word preset; no HTML table styling is applied. */
final class BastWordPresetPdf
{
    private ?string $bytes = null;

    public function __construct(private Bast $bast, private array $content) {}

    public function output(): string
    {
        return $this->bytes ??= BastWordPreset::render($this->bast, $this->content);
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
