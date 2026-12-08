<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenStreetMapPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_opd_editors_load_osm_picker_without_google_api_key(): void
    {
        $opd = Opd::create(['name' => 'Unit Uji', 'address' => 'Subang']);
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin-osm@example.test', 'password' => 'Password12345!',
            'role' => 'admin', 'active' => true, 'opd_id' => $opd->id,
        ]);
        $asset = Asset::create([
            'uuid' => (string) Str::uuid(), 'inventory_id' => 'OSM-01', 'code' => 'K',
            'name' => 'Printer', 'category' => 'Elektronik', 'brand' => 'Epson',
            'condition' => 'Baik', 'location' => 'Ruang Utama', 'unit' => 'Unit',
            'acquired_at' => '2025-01-01', 'price' => 1, 'opd_id' => $opd->id,
        ]);
        $this->actingAs($admin);
        foreach (['admin.opds.create', 'admin.opds.edit', 'assets.create', 'assets.edit'] as $route) {
            $url = match ($route) {
                'admin.opds.edit' => route($route, $opd),
                'assets.edit' => route($route, $asset),
                default => route($route),
            };
            $response = $this->get($url)->assertOk();
            if (str_starts_with($route, 'admin.opds.')) {
                $response->assertSee('data-osm-map', false)
                    ->assertSee('unpkg.com/leaflet@1.9.4/dist/leaflet.js', false);
            } else {
                $response->assertDontSee('data-osm-map', false)
                    ->assertDontSee('name="latitude"', false)
                    ->assertDontSee('name="longitude"', false)
                    ->assertDontSee('name="coordinate_source"', false)
                    ->assertDontSee('unpkg.com/leaflet@1.9.4/dist/leaflet.js', false);
            }
            $response->assertDontSee('maps.googleapis.com/maps/api/js', false);
        }
    }

    public function test_leaflet_script_uses_osm_tiles_and_click_or_drag_selection(): void
    {
        $script = file_get_contents(public_path('js/asetra-coordinate-picker.js'));
        $this->assertIsString($script);
        $this->assertStringContainsString('tile.openstreetmap.org', $script);
        $this->assertStringContainsString("map.on('click'", $script);
        $this->assertStringContainsString("marker.on('dragend'", $script);
        $this->assertStringNotContainsString('coordinate_source', $script);
        $this->assertStringNotContainsString('maps.googleapis.com/maps/api/js', $script);
    }
}
