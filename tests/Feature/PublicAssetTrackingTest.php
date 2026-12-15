<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\AssetTracking;
use App\Services\Qr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicAssetTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function specimen(): array
    {
        $opd = Opd::create(['name' => 'OPD Publik Contoh', 'address' => 'PRIVATE-ADDRESS-190']);
        $manager = User::create(['name' => 'PRIVATE-MANAGER-190', 'email' => 'manager190@example.test', 'password' => 'TestingPassword123', 'role' => 'user', 'functions' => ['manager'], 'opd_id' => $opd->id, 'active' => true]);
        $holder = User::create(['name' => 'PRIVATE-HOLDER-190', 'email' => 'holder190@example.test', 'nip' => '198101012010011002', 'position' => 'PRIVATE-POSITION-190', 'password' => 'TestingPassword123', 'role' => 'user', 'functions' => ['holder'], 'opd_id' => $opd->id, 'active' => true]);
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'PUB-190', 'code' => '1.3.2.06.02.01.022', 'name' => 'Router <Test>', 'category' => 'Jaringan', 'brand' => 'MikroTik', 'model' => 'RB750Gr3', 'serial' => 'PRIVATE-SERIAL-190', 'imei' => 'PRIVATE-IMEI-190', 'acquired_at' => '2025-01-12', 'price' => 987654321, 'condition' => 'Baik', 'location' => 'PRIVATE-LOCATION-190', 'note' => 'PRIVATE-NOTE-190', 'opd_id' => $opd->id, 'holder_id' => $holder->id, 'unit' => 'Unit']);
        return [$asset, $manager, $holder];
    }

    public function test_guest_can_verify_but_cannot_access_internal_detail(): void
    {
        [$asset] = $this->specimen();
        $response = $this->get(route('track', $asset->uuid))->assertOk()
            ->assertSee('Terdaftar · Aktif')->assertSee($asset->name)->assertSee('PUB-190')
            ->assertSee($asset->code)->assertSee('MikroTik')->assertSee('RB750Gr3')->assertSee('2025')->assertSee('Unit Kerja pemilik')->assertSee('OPD Publik Contoh')
            ->assertSee('Serial Number')->assertSee('IMEI')
            ->assertViewHas('verification', fn ($verification) =>
                $verification['fields']['Serial Number'] === $asset->serial
                && $verification['fields']['IMEI'] === $asset->imei)
            ->assertSee($asset->serial)->assertSee($asset->imei)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        foreach (['198101012010011002', 'PRIVATE-POSITION-190', 'PRIVATE-LOCATION-190', 'PRIVATE-NOTE-190', 'PRIVATE-ADDRESS-190', 'PRIVATE-HOLDER-190', 'PRIVATE-MANAGER-190', 'holder190@example.test', '987654321', '987.654.321', '2025-01-12', 'Riwayat pengguna aset'] as $secret) {
            $response->assertDontSee($secret);
        }
        $this->get(route('assets.show', $asset))->assertRedirect(route('login'));
        $this->post(route('assets.labels'), ['ids' => [$asset->id]])->assertRedirect(route('login'));
        $this->get('/track/not-a-uuid')->assertNotFound()->assertSee('Aset tidak ditemukan');
        $this->get(route('track', (string) Str::uuid()))->assertNotFound()->assertSee('Aset tidak ditemukan');
        $asset->update(['archived' => true, 'lifecycle_state' => 'archived']);
        $this->get(route('track', $asset->uuid))->assertOk()->assertSee('Tidak aktif')->assertDontSee('Terdaftar · Aktif');
    }

    public function test_public_device_identifiers_handle_empty_and_short_values(): void
    {
        [$asset] = $this->specimen();
        $asset->update(['serial' => null, 'imei' => null]);
        $this->get(route('track', $asset->uuid))->assertOk()
            ->assertViewHas('verification', fn ($verification) =>
                $verification['fields']['Serial Number'] === '—'
                && $verification['fields']['IMEI'] === '—');

        $asset->update(['serial' => 'AB12', 'imei' => '987']);
        $this->get(route('track', $asset->uuid))->assertOk()
            ->assertViewHas('verification', fn ($verification) =>
                $verification['fields']['Serial Number'] === 'AB12'
                && $verification['fields']['IMEI'] === '987')
            ->assertSee('AB12')->assertSee('987');

        $asset->update(['serial' => '0', 'imei' => '0']);
        $this->get(route('track', $asset->uuid))->assertOk()
            ->assertViewHas('verification', fn ($verification) =>
                $verification['fields']['Serial Number'] === '0'
                && $verification['fields']['IMEI'] === '0');
    }

    public function test_asset_coordinates_only_appear_on_operational_opted_in_qr_pages(): void
    {
        [$asset, $manager] = $this->specimen();
        $payload = $asset->only(['inventory_id', 'code', 'name', 'category', 'brand', 'condition', 'location', 'unit', 'price', 'opd_id']);
        $payload['acquired_at'] = $asset->acquired_at->toDateString();
        $track = route('track', $asset->uuid);

        $asset->opd->update(['latitude' => '-6.571800', 'longitude' => '107.764400']);
        $this->actingAs($manager)->put(route('assets.update', $asset), [...$payload, 'latitude' => '-5', 'longitude' => '100', 'show_map_on_qr' => '0'])
            ->assertSessionHasNoErrors()->assertRedirect(route('assets.show', $asset));
        $this->assertNull($asset->fresh()->latitude);
        $this->get($track)->assertOk()->assertDontSee('maps.google.com')->assertDontSee('-6.571800')->assertDontSee('Lokasi aset saat ini');

        $this->put(route('assets.update', $asset), [...$payload, 'show_map_on_qr' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect(route('assets.show', $asset));
        $response = $this->get($track)->assertOk()->assertSee('maps.google.com/maps', false)
            ->assertSee('-6.571800,107.764400')->assertDontSee('PRIVATE-LOCATION-190');
        $this->assertStringContainsString(
            'frame-src https://maps.google.com https://www.google.com',
            $response->headers->get('Content-Security-Policy')
        );

        $asset->update(['archived' => true, 'lifecycle_state' => 'archived']);
        $this->get($track)->assertOk()->assertSee('Tidak aktif')->assertDontSee('maps.google.com');
    }

    public function test_qr_uses_same_configured_origin_even_when_request_and_app_url_change(): void
    {
        [$asset, $manager] = $this->specimen();
        config(['asetra.tracking_url' => 'https://qr.example.com/', 'app.url' => 'http://localhost:8000']);
        $expected = 'https://qr.example.com/track/'.$asset->uuid;
        $svg = 'data:image/svg+xml;base64,'.base64_encode(Qr::svg($expected));
        $this->assertSame($expected, AssetTracking::url($asset->uuid));
        $this->actingAs($manager)->post('http://localhost:8000/labels', ['ids' => [$asset->id]])->assertOk()->assertSee($svg, false);
        config(['app.url' => 'https://new-app.example.com']);
        $this->post('https://new-app.example.com/labels', ['ids' => [$asset->id]])->assertOk()->assertSee($svg, false);
        $this->get('https://new-app.example.com/assets/'.$asset->id)->assertOk()->assertSee($svg, false);
        $this->assertSame($expected, AssetTracking::url($asset->uuid));
    }

    public function test_invalid_or_missing_tracking_origin_cannot_generate_printable_qr(): void
    {
        [$asset, $manager] = $this->specimen();
        foreach ([null, '', 'http://localhost:8000', 'https://localhost', 'https://localhost.local', 'https://127.0.0.1', 'https://[::1]', 'https://192.168.1.10', 'http://qr.example.com', 'https://qr.example.com:8000', 'https://qr.example.com/path', 'https://qr.example.com?x=1', 'https://qr.example.com#x', 'https://user@qr.example.com'] as $invalid) {
            config(['asetra.tracking_url' => $invalid]);
            $this->assertNull(AssetTracking::baseUrl());
        }
        config(['asetra.tracking_url' => null]);
        $this->actingAs($manager)->post(route('assets.labels'), ['ids' => [$asset->id]])->assertStatus(422)->assertSee('ASETRA_TRACKING_URL');
        $this->get(route('assets.show', $asset))->assertOk()->assertSee('ASETRA_TRACKING_URL')->assertDontSee('data:image/svg+xml;base64,', false);
        // Public verification remains available regardless of the printing configuration.
        $this->get(route('track', $asset->uuid))->assertOk()->assertSee('PUB-190');
    }

    public function test_public_tracking_is_rate_limited(): void
    {
        [$asset] = $this->specimen();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);
        for ($i = 0; $i < 60; $i++) {
            $this->get(route('track', $asset->uuid))->assertOk();
        }
        $this->get(route('track', $asset->uuid))->assertStatus(429);
    }
}
