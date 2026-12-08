<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Opd;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

final class AssetCoordinates
{
    public const FIELDS = ['latitude', 'longitude', 'show_map_on_qr'];

    public const MAP_FRAME_SOURCES = 'https://maps.google.com https://www.google.com';

    public static function normalize(array $data): array
    {
        foreach (['latitude', 'longitude'] as $field) {
            if (is_string($data[$field] ?? null)) {
                $value = trim($data[$field]);
                $data[$field] = $value === '' ? null : str_replace([',', '−'], ['.', '-'], $value);
            }
        }

        $value = $data['show_map_on_qr'] ?? null;
        if (is_string($value)) {
            $value = mb_strtolower(trim($value));
        }
        $data['show_map_on_qr'] = match ($value) {
            true, 1, '1', 'ya' => 1,
            false, 0, '0', 'tidak', '', null => 0,
            default => $value,
        };

        return $data;
    }

    public static function rules(): array
    {
        return [
            'latitude' => ['bail', 'nullable', 'required_with:longitude', 'required_if:show_map_on_qr,1', 'numeric', 'between:-90,90'],
            'longitude' => ['bail', 'nullable', 'required_with:latitude', 'required_if:show_map_on_qr,1', 'numeric', 'between:-180,180'],
            'show_map_on_qr' => ['boolean'],
        ];
    }

    public static function messages(): array
    {
        return [
            'latitude.required_with' => 'Isi latitude bersama longitude.',
            'longitude.required_with' => 'Isi longitude bersama latitude.',
            'latitude.required_if' => 'Isi latitude untuk menampilkan peta di QR publik.',
            'longitude.required_if' => 'Isi longitude untuk menampilkan peta di QR publik.',
            'latitude.numeric' => 'Latitude harus berupa angka desimal.',
            'longitude.numeric' => 'Longitude harus berupa angka desimal.',
            'latitude.between' => 'Latitude harus antara −90 dan 90.',
            'longitude.between' => 'Longitude harus antara −180 dan 180.',
            'show_map_on_qr.boolean' => 'Pilih Ya atau Tidak untuk peta QR publik.',
        ];
    }

    public static function rounded(array $validated): array
    {
        foreach (['latitude', 'longitude'] as $field) {
            if (isset($validated[$field])) {
                $validated[$field] = round((float) $validated[$field], 6);
            }
        }

        return $validated;
    }

    public static function forSave(array $submitted, ?Asset $asset = null): array
    {
        if ($submitted === []) {
            return [];
        }

        $current = $asset === null ? [] : Arr::only($asset->getAttributes(), self::FIELDS);
        $data = self::normalize(array_replace($current, $submitted));
        $validated = Validator::make($data, self::rules(), self::messages())->validate();

        return self::rounded($validated);
    }

    /** Validasi koordinat Unit Kerja, tanpa field kontrol publik aset. */
    public static function forOpd(array $submitted): array
    {
        $normalized = self::normalize($submitted);
        $coordinates = Arr::only($normalized, ['latitude', 'longitude']);
        $rules = [
            'latitude' => ['bail', 'nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['bail', 'nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ];
        $validated = Validator::make($coordinates, $rules, self::messages())->validate();

        return Arr::only(self::rounded($validated), ['latitude', 'longitude']);
    }

    public static function fromOpd(Opd $opd): array
    {
        // Normalisasi agar koordinat tidak pernah terisi sebelah saja.
        if ($opd->latitude === null || $opd->longitude === null) {
            return ['latitude' => null, 'longitude' => null];
        }

        return ['latitude' => $opd->latitude, 'longitude' => $opd->longitude];
    }

    public static function currentOpd(Asset $asset): Opd
    {
        $id = $asset->holderOpdId() ?? (int) $asset->opd_id;

        return Opd::findOrFail($id);
    }

    /** Unit Kerja berubah koordinat: hanya aset yang masih mengikuti Unit Kerja ikut berubah. */
    public static function syncOpd(Opd $opd): void
    {
        Asset::query()->where('coordinate_source', 'opd')
            ->where(function ($q) use ($opd) {
                $q->where('opd_id', $opd->id)->orWhereNotNull('holder_id');
            })->chunkById(150, function ($assets) use ($opd) {
                foreach ($assets as $asset) {
                    $currentId = $asset->holderOpdId() ?? (int) $asset->opd_id;
                    if ($currentId !== (int) $opd->id) {
                        continue;
                    }
                    $asset->fill(self::fromOpd($opd));
                    if ($asset->isDirty(['latitude', 'longitude'])) {
                        $asset->save();
                    }
                }
            });
    }

    /** @return array{point: string, embed: string, url: string}|null */
    public static function maps(Asset $asset): ?array
    {
        if ($asset->latitude === null || $asset->longitude === null) {
            return null;
        }

        $point = $asset->latitude.','.$asset->longitude;

        return [
            'point' => $point,
            'embed' => 'https://maps.google.com/maps?'.http_build_query(['q' => $point, 'z' => 16, 'output' => 'embed']),
            'url' => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $point]),
        ];
    }
}
