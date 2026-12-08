<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AsetraUiPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_defaults_to_light_and_has_sidebar_theme_controls(): void
    {
        $opd = Opd::create(['name' => 'Unit Kerja UI', 'address' => 'Kantor']);
        $admin = User::create(['name' => 'Admin UI', 'email' => 'admin-ui@example.test',
            'password' => 'TestingPassword123!', 'role' => 'admin', 'active' => true, 'opd_id' => $opd->id]);

        Asset::create([
            'uuid' => (string) Str::uuid(), 'inventory_id' => 'UI-LIST-001',
            'code' => '1.1', 'name' => 'Aset uji tabel', 'category' => 'TIK',
            'brand' => 'Test', 'condition' => 'Baik', 'location' => 'Ruang',
            'unit' => 'Unit', 'acquired_at' => '2025-01-01',
            'price' => 1000, 'opd_id' => $opd->id,
        ]);

        $this->actingAs($admin)->get(route('assets.index'))
            ->assertOk()->assertSee('data-theme="light"', false)
            ->assertSee('id="asetra-theme-toggle"', false)
            ->assertSee('id="asetra-sidebar-collapse"', false)
            ->assertSee('asetra-ui-responsive.css')
            ->assertSee('asetra-theme-init.js')
            ->assertSee('asset-detail-dialog')
            ->assertSee('Nama Aset')
            ->assertSee('UI-LIST-001')
            ->assertSee('data-label="Nama Aset"', false);
    }

    public function test_coordinates_are_clickable_from_authorized_asset_detail(): void
    {
        $opd = Opd::create(['name' => 'Unit Kerja UI', 'address' => 'Kantor']);
        $admin = User::create(['name' => 'Admin UI', 'email' => 'admin-ui@example.test',
            'password' => 'TestingPassword123!', 'role' => 'admin', 'active' => true, 'opd_id' => $opd->id]);
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'UI-001',
            'code' => '1.1', 'name' => 'Laptop kantor', 'category' => 'TIK', 'brand' => 'Test',
            'condition' => 'Baik', 'location' => 'Ruang', 'unit' => 'Unit',
            'acquired_at' => '2025-01-01', 'price' => '1000', 'opd_id' => $opd->id,
            'latitude' => '-6.571800', 'longitude' => '107.764400']);

        $this->actingAs($admin)->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('Koordinat lokasi aset')
            ->assertSee('Buka peta lokasi aset')
            ->assertDontSee('asetra-coordinate-link', false)
            ->assertDontSee('>Buka Google Maps<', false);
    }
}
