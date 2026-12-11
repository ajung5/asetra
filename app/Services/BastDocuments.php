<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\BastEvidence;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

final class BastDocuments
{
    public const MAX_KB = 2048;

    public static function signedMaxKb(Bast $bast): int
    {
        return BastPhotoAppendix::hasPhotos($bast) ? 25600 : self::MAX_KB;
    }

    public static function canUpload(User $actor, Bast $bast): bool
    {
        return $actor->active &&
            Access::canViewBast($actor, $bast) &&
            ($actor->admin() ||
                $bast->signerSlot((int) $actor->id) !== null ||
                in_array((int) $actor->id, [(int) $bast->user_id, (int) $bast->responsible_id], true) ||
                $actor->hasFunctionInOpd('manager', (int) ($bast->snapshot['asset']['opd_id'] ?? 0)));
    }

    public static function fullyApproved(Bast $bast): bool
    {
        if ($bast->status !== 'completed') {
            return false;
        }
        foreach ($bast->signerSlots() as $slot => $id) {
            if ((int) ($bast->approvals[$slot]['user_id'] ?? 0) !== (int) $id || (int) $id <= 0) {
                return false;
            }
        }

        return true;
    }

    private static function payload(UploadedFile $file, string $kind, int $maxKb = self::MAX_KB): array
    {
        $path = $file->getRealPath();
        $bytes = $path === false ? false : file_get_contents($path);
        $field = match ($kind) {
            'draft' => 'draft_pdf',
            'signed' => 'signed_pdf',
            default => 'photo',
        };
        if ($bytes === false || strlen($bytes) === 0 || strlen($bytes) > $maxKb * 1024) {
            throw ValidationException::withMessages([$field => 'File kosong, tidak dapat dibaca, atau melebihi '.($maxKb / 1024).' MB.']);
        }
        $mime = new \finfo(FILEINFO_MIME_TYPE)->buffer($bytes);
        if ($kind !== 'photo') {
            if ($mime !== 'application/pdf' || ! str_starts_with($bytes, '%PDF-')) {
                throw ValidationException::withMessages([$field => 'Dokumen harus berupa PDF.']);
            }
        } else {
            $info = @getimagesizefromstring($bytes);
            if (
                ! in_array($mime, ['image/jpeg', 'image/png'], true) ||
                $info === false ||
                ($info['mime'] ?? '') !== $mime ||
                $info[0] * $info[1] > 40000000
            ) {
                throw ValidationException::withMessages([
                    $field => 'Foto harus JPG/PNG yang valid (maksimal 40 megapiksel).',
                ]);
            }
        }

        return [
            'mime' => $mime,
            'size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'content' => base64_encode($bytes),
        ];
    }

    public static function draftPayload(UploadedFile $file, ?Bast $bast = null): array
    {
        if (strtolower($file->getClientOriginalExtension()) !== 'docx') {
            return self::payload($file, 'draft');
        }
        if ($bast === null || $file->getSize() > self::MAX_KB * 1024) {
            throw ValidationException::withMessages(['draft_pdf' => 'File Word tidak valid atau melebihi 2 MB.']);
        }
        $bytes = app(BastWordPdfConverter::class)->convert($file, $bast);
        if (strlen($bytes) > self::MAX_KB * 1024 || ! str_starts_with($bytes, '%PDF-') ||
            (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== 'application/pdf') {
            throw ValidationException::withMessages(['draft_pdf' => 'Hasil konversi Word bukan PDF yang valid atau terlalu besar.']);
        }
        // Check that the generated draft can also be stamped by the existing PDF workflow.
        try {
            $parser = new Fpdi;
            $pages = $parser->setSourceFile(StreamReader::createByString($bytes));
            if ($pages < 1 || $pages > 100) {
                throw new \RuntimeException('PDF page limit');
            }
            for ($page = 1; $page <= $pages; $page++) {
                $parser->importPage($page);
            }
        } catch (\Throwable) {
            throw ValidationException::withMessages(['draft_pdf' => 'PDF hasil konversi Word tidak dapat dibaca oleh Asetra. Simpan Word sebagai PDF dan coba lagi.']);
        }

        return [
            'mime' => 'application/pdf', 'size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes), 'content' => base64_encode($bytes),
        ];
    }

    public static function verifiedContent(BastEvidence $document): string
    {
        $bytes = base64_decode($document->content, true);
        abort_if(
            $bytes === false ||
                strlen($bytes) !== (int) $document->size ||
                ! hash_equals($document->sha256, hash('sha256', $bytes)),
            500,
            'Integritas arsip tidak sesuai.'
        );

        return $bytes;
    }

    public function upload(
        User $actor,
        Bast $bast,
        ?UploadedFile $pdf,
        ?UploadedFile $photo,
        ?string $signatureType
    ): void {
        abort_unless(self::canUpload($actor, $bast), 403);
        abort_unless(self::fullyApproved($bast), 422, 'Semua persetujuan BAST harus selesai sebelum mengunggah arsip.');
        if ($pdf !== null && ! in_array($signatureType, ['tte', 'wet'], true)) {
            throw ValidationException::withMessages(['signature_type' => 'Pilih jenis tanda tangan.']);
        }
        abort_if($pdf === null && $photo === null, 422);
        $payloads = [];
        if ($pdf !== null) {
            $payloads['signed'] = self::payload($pdf, 'signed', self::signedMaxKb($bast));
        }
        if ($photo !== null) {
            $payloads['photo'] = self::payload($photo, 'photo');
        }
        DB::transaction(function () use ($actor, $bast, $payloads, $signatureType) {
            // Match the lock order used by BAST workflow, deletion and lifecycle.
            Asset::whereIn('id', $bast->assetIds())->orderBy('id')->lockForUpdate()->get();
            $locked = Bast::lockForUpdate()->findOrFail($bast->id);
            abort_unless(self::canUpload($actor, $locked), 403);
            abort_unless(self::fullyApproved($locked), 422, 'BAST belum selesai.');
            $existing = $locked->evidence()->pluck('kind')->all();
            if (! isset($payloads['signed']) && ! in_array('signed', $existing, true)) {
                throw ValidationException::withMessages(['photo' => 'Unggah PDF bertanda tangan terlebih dahulu.']);
            }
            foreach ($payloads as $kind => $payload) {
                if (in_array($kind, $existing, true)) {
                    throw ValidationException::withMessages([
                        $kind === 'signed' ? 'signed_pdf' : 'photo' => 'Arsip sudah tersedia dan tidak dapat ditimpa.',
                    ]);
                }
                $row = BastEvidence::create([
                    ...$payload,
                    'bast_id' => $locked->id,
                    'kind' => $kind,
                    'signature_type' => $kind === 'signed' ? $signatureType : null,
                    'uploaded_by' => $actor->id,
                ]);
                Audit::create([
                    'actor_id' => $actor->id,
                    'action' => 'bast.evidence.uploaded',
                    'data' => [
                        'bast' => $locked->id,
                        'asset' => $locked->asset_id,
                        'evidence' => $row->id,
                        'kind' => $kind,
                        'signature_type' => $row->signature_type,
                        'sha256' => $row->sha256,
                        'size' => $row->size,
                    ],
                ]);
            }
        }, 3);
    }
}
