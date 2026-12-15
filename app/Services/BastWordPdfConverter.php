<?php

namespace App\Services;

use App\Models\Bast;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class BastWordPdfConverter
{
    public function convert(UploadedFile $file, Bast $bast): string
    {
        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false) {
            throw ValidationException::withMessages(['draft_pdf' => 'Word tidak dapat dibaca.']);
        }

        return $this->convertBytes($bytes, $bast);
    }

    public function convertBytes(string $bytes, Bast $bast): string
    {
        if ($bytes === '' || strlen($bytes) > BastDocuments::MAX_KB * 1024) {
            throw ValidationException::withMessages(['draft_pdf' => 'File Word tidak valid atau melebihi 2 MB.']);
        }
        $directory = storage_path('app/private/word-'.bin2hex(random_bytes(16)));
        File::makeDirectory($directory, 0700, true);
        try {
            $path = $directory.'/draft.docx';
            if (file_put_contents($path, $bytes) !== strlen($bytes)) {
                throw ValidationException::withMessages(['draft_pdf' => 'Word tidak dapat disalin untuk diproses.']);
            }
            app(BastWordTemplate::class)->fill($path, $bast);

            return $this->render($path, $directory);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    protected function render(string $path, string $directory): string
    {
        $binary = config('asetra.soffice') ?: 'soffice';
        // Isolated profile, no shell, bounded execution and minimized inherited environment.
        $env = array_fill_keys(array_unique([...array_keys(getenv()), ...array_keys($_ENV)]), false);
        $env['PATH'] = '/usr/local/bin:/usr/bin:/bin';
        $env['HOME'] = $directory;
        $env['TMPDIR'] = $directory;
        $env['LANG'] = 'C.UTF-8';
        $profile = 'file://'.implode('/', array_map('rawurlencode', explode('/', $directory))).'/profile';
        $process = new Process([
            $binary, '-env:UserInstallation='.$profile, '--headless', '--norestore', '--nodefault',
            '--convert-to', 'pdf:writer_pdf_Export:{"SelectPdfVersion":{"type":"long","value":"1"}}', '--outdir', $directory, $path,
        ], $directory, $env, null, 25);
        try {
            $process->disableOutput();
            $process->run();
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['draft_pdf' => 'Word belum bisa dikonversi. Hubungi admin untuk memeriksa LibreOffice di server atau coba unggah PDF.']);
        }
        $pdf = $directory.'/draft.pdf';
        if (! $process->isSuccessful() || ! is_file($pdf) || filesize($pdf) > BastDocuments::MAX_KB * 1024) {
            throw ValidationException::withMessages(['draft_pdf' => 'Konversi Word ke PDF gagal atau hasilnya lebih dari 2 MB. Pastikan LibreOffice tersedia dan file tidak rusak.']);
        }

        $bytes = file_get_contents($pdf);
        if ($bytes === false) {
            throw ValidationException::withMessages(['draft_pdf' => 'PDF hasil konversi tidak dapat dibaca.']);
        }

        return $bytes;
    }
}
