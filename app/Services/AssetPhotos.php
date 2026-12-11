<?php

namespace App\Services;

use App\Models\Asset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AssetPhotos
{
    public const MAX_COUNT = 3;
    public const MAX_KB = 2048;
    public const MAX_PIXELS = 12000000;
    public const MAX_BYTES = 60000;

    public static function rules(): array
    {
        return [
            'photos' => 'sometimes|array|max:'.self::MAX_COUNT,
            'photos.*' => 'bail|required|file|extensions:jpg,jpeg,png|mimetypes:image/jpeg,image/png|max:'.self::MAX_KB,
            'remove_photos' => 'sometimes|array|max:'.self::MAX_COUNT,
            'remove_photos.*' => 'required|uuid|distinct',
        ];
    }

    /** Decode and re-encode, strip metadata and enforce a small printable JPEG. */
    public static function normalize(UploadedFile $file): string
    {
        $fail = static fn () => ValidationException::withMessages([
            'photos' => 'Foto harus berupa JPG/JPEG/PNG valid, maksimal 2 MB dan 12 megapiksel.',
        ]);
        $path = $file->getRealPath();
        $raw = $path === false ? false : file_get_contents($path);
        if ($raw === false || strlen($raw) > self::MAX_KB * 1024) {
            throw $fail();
        }
        $info = @getimagesizefromstring($raw);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($raw);
        if (!$info || !in_array($mime, ['image/jpeg', 'image/png'], true) ||
            ($info['mime'] ?? '') !== $mime || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw $fail();
        }
        $image = @imagecreatefromstring($raw);
        if (!$image) {
            throw $fail();
        }
        // White background also makes transparent PNGs printable.
        foreach ([1000, 800, 640, 480, 320] as $limit) {
            $scale = min(1, $limit / max($info[0], $info[1]));
            $w = max(1, (int) round($info[0] * $scale));
            $h = max(1, (int) round($info[1] * $scale));
            $canvas = imagecreatetruecolor($w, $h);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
            foreach ([85, 70, 55] as $quality) {
                ob_start();
                imagejpeg($canvas, null, $quality);
                $jpeg = ob_get_clean();
                if (is_string($jpeg) && $jpeg !== '' && strlen($jpeg) <= self::MAX_BYTES) {
                    return $jpeg;
                }
            }
            unset($canvas);
        }
        throw $fail();
    }

    /** Called within the asset transaction and after the existing row lock. */
    public static function replace(Asset $asset, array $remove, array $photos): void
    {
        $current = $asset->photo_ids ?? [];
        if (array_diff($remove, $current)) {
            throw ValidationException::withMessages(['remove_photos' => 'Foto telah berubah. Muat ulang halaman edit.']);
        }
        $keep = array_values(array_diff($current, $remove));
        if (count($keep) + count($photos) > self::MAX_COUNT) {
            throw ValidationException::withMessages(['photos' => 'Maksimal 3 foto per aset. Hapus foto lama jika perlu.']);
        }
        foreach ($photos as $jpeg) {
            $id = (string) Str::uuid();
            DB::table('asset_photo_versions')->insert([
                'id' => $id, 'asset_uuid' => $asset->uuid, 'size' => strlen($jpeg),
                'sha256' => hash('sha256', $jpeg), 'content' => base64_encode($jpeg), 'created_at' => now(),
            ]);
            $keep[] = $id;
        }
        if ($keep !== $current) {
            $asset->update(['photo_ids' => $keep]);
        }
    }

    public static function bytes(string $assetUuid, string $id): string
    {
        abort_unless(Str::isUuid($id) && Str::isUuid($assetUuid), 404);
        $row = DB::table('asset_photo_versions')->where('id', $id)->where('asset_uuid', $assetUuid)->first();
        abort_unless($row, 404, 'Foto aset tidak ditemukan.');
        $bytes = base64_decode($row->content, true);
        abort_unless($bytes !== false && strlen($bytes) === (int) $row->size &&
            hash_equals($row->sha256, hash('sha256', $bytes)), 500, 'Integritas foto aset tidak sesuai.');
        return $bytes;
    }
}
