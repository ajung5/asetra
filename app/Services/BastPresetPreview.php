<?php

namespace App\Services;

use App\Models\Bast;
use App\Models\BastPreset;
use Illuminate\Http\Response;

final class BastPresetPreview
{
    public static function sample(string $type, string $scope, ?BastPreset $preset = null): Bast
    {
        $asset = [
            'code' => 'CONTOH-01', 'inventory_id' => 'DEMO-001', 'name' => 'Laptop Contoh',
            'brand' => 'Merek Contoh', 'model' => 'Model A', 'serial' => 'SN-DEMO-001',
            'imei' => '-', 'acquired_at' => '2025-01-01', 'unit' => 'unit',
            'condition' => 'Baik', 'accessories' => 'Adaptor; Tas',
        ];
        $items = [$asset];
        if ($scope === 'multiple') {
            $items[0]['demo_photo'] = 'laptop';
            $items[] = array_replace($asset, [
                'inventory_id' => 'DEMO-002', 'name' => 'Router Contoh',
                'demo_photo' => 'router', 'serial' => 'SN-DEMO-002', 'model' => 'Model B', 'accessories' => 'Adaptor',
            ]);
        }

        return new Bast([
            'type' => $type, 'number' => 'CONTOH/001', 'uuid' => 'PREVIEW — BUKAN DOKUMEN RESMI',
            'occurred_at' => now()->toDateString(), 'status' => 'pending',
            'snapshot' => [
                'preview' => true, 'approval_scheme' => 'two_party', 'approval_mode' => 'manager_only',
                'asset' => $asset, 'assets' => $items,
                'opd' => ['name' => 'UNIT KERJA CONTOH', 'address' => 'Alamat contoh, Subang'],
                'holder_opd' => ['name' => 'UNIT PENGGUNA CONTOH'],
                'responsible' => ['name' => 'Penanggung Jawab Contoh', 'nip' => null, 'position' => 'Pengurus Barang'],
                'user' => ['name' => 'Pengguna Contoh', 'nip' => null, 'position' => 'Staf'],
                ...($preset ? ['draft_preset' => $preset->documentSnapshot()] : []),
            ],
        ]);
    }

    public static function response(string $type, string $scope, ?BastPreset $preset = null): Response
    {
        return BastPdf::make(self::sample($type, $scope, $preset))
            ->stream('preview-'.($type === 'return' ? 'BAP' : 'BAST').'-'.$scope.'.pdf')
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
