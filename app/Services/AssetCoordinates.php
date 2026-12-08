<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Opd;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

final class AssetCoordinates
{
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
            'latitude' => ['bail', 'nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['bail', 'nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'show_map_on_qr' => ['boolean'],
        ];
    }

    public static function messages(): array
    {
        return [
            'latitude.required_with' => 'Isi latitude bersama longitude.',
            'longitude.required_with' => 'Isi longitude bersama latitude.',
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

    public static function currentOpd(Asset $asset): ?Opd
    {
        return Opd::find($asset->holderOpdId() ?? (int) $asset->opd_id);
    }

    /** @return array{point: string, unit: string, embed: string, url: string}|null */
    public static function maps(Asset $asset): ?array
    {
        $opd = self::currentOpd($asset);
        if (!$opd || $opd->latitude === null || $opd->longitude === null) {
            return null;
        }

        $point = $opd->latitude.','.$opd->longitude;

        return [
            'point' => $point,
            'unit' => $opd->name,
            'embed' => 'https://maps.google.com/maps?'.http_build_query(['q' => $point, 'z' => 16, 'output' => 'embed']),
            'url' => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $point]),
        ];
    }
}
