<?php

namespace App\Services;

use App\Models\Bast;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Retain the original DOCX in each preset revision and transaction snapshot. */
final class BastWordPreset
{
    public static function fromUpload(UploadedFile $file): array
    {
        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false || $bytes === '' || strlen($bytes) > BastDocuments::MAX_KB * 1024) {
            throw ValidationException::withMessages(['preset_word' => 'File Word tidak valid atau melebihi 2 MB.']);
        }

        return [
            'format' => 'word',
            'filename' => mb_substr(basename($file->getClientOriginalName()), 0, 180),
            'size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'docx' => base64_encode($bytes),
        ];
    }

    public static function render(Bast $bast, array $content): string
    {
        $bytes = base64_decode($content['docx'] ?? '', true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > BastDocuments::MAX_KB * 1024
            || strlen($bytes) !== ($content['size'] ?? null)
            || ! is_string($content['sha256'] ?? null)
            || ! hash_equals($content['sha256'], hash('sha256', $bytes))) {
            throw ValidationException::withMessages(['preset_word' => 'Integritas template Word tidak sesuai. Unggah ulang template.']);
        }
        try {
            // The same validated, isolated DOCX conversion path used by transaction uploads.
            $pdf = app(BastWordPdfConverter::class)->convertBytes($bytes, $bast);
            if (! str_starts_with($pdf, '%PDF-') || strlen($pdf) > BastDocuments::MAX_KB * 1024
                || (new \finfo(FILEINFO_MIME_TYPE))->buffer($pdf) !== 'application/pdf') {
                throw ValidationException::withMessages(['preset_word' => 'Hasil konversi Word tidak valid atau terlalu besar.']);
            }

            return BastUploadedFooter::render($bast, $pdf);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['preset_word' => str_replace(' atau coba unggah PDF', '', $e->validator->errors()->first())]);
        } catch (HttpException $e) {
            if ($e->getStatusCode() !== 422) {
                throw $e;
            }
            throw ValidationException::withMessages(['preset_word' => 'PDF hasil konversi Word tidak dapat diberi footer. Periksa format dokumen dan konfigurasi LibreOffice.']);
        }
    }

    /** Keep the source hash, not another copy of the Word file, in audit records. */
    public static function auditSnapshot(?array $snapshot): ?array
    {
        if (($snapshot['content']['format'] ?? null) === 'word') {
            unset($snapshot['content']['docx']);
        }

        return $snapshot;
    }
}
