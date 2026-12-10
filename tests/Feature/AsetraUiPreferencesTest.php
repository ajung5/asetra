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
            ->assertSee('class="asetra-workspace-root"', false)
            ->assertSee('workspace3', false)
            ->assertSeeInOrder(['<header class="dark-header">', '<main class="dark-content" id="workspace-main">', '</main>', '<footer class="dark-footer">'], false)
            ->assertSee('asetra-theme-init.js')
            ->assertSee('asset-detail-dialog')
            ->assertSee('Nama Aset')
            ->assertSee('UI-LIST-001')
            ->assertSee('data-label="Nama Aset"', false);
    }

    public function test_all_list_filters_use_shared_responsive_toolbar(): void
    {
        $opd = Opd::create(['name' => 'Unit Kerja Filter UI', 'address' => 'Kantor']);
        $admin = User::create(['name' => 'Admin Filter UI', 'email' => 'filter-ui@example.test',
            'password' => 'TestingPassword123!', 'role' => 'admin', 'active' => true, 'opd_id' => $opd->id]);

        $this->actingAs($admin);
        foreach (['dashboard', 'assets.index', 'assets.disposals.index', 'basts.index',
            'basts.returns', 'admin.users.index', 'admin.opds.index', 'admin.categories.index'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee('asetra-filters.css')
                ->assertSee('asetra-filter-toolbar', false)
                ->assertSee('asetra-filter-search', false)
                ->assertSee('asetra-filter-actions', false)
                ->assertSee('name="q"', false);
        }
    }

    public function test_coordinates_are_clickable_from_authorized_asset_detail(): void
    {
        $opd = Opd::create(['name' => 'Unit Kerja UI', 'address' => 'Kantor', 'latitude' => '-6.571800', 'longitude' => '107.764400']);
        $admin = User::create(['name' => 'Admin UI', 'email' => 'admin-ui@example.test',
            'password' => 'TestingPassword123!', 'role' => 'admin', 'active' => true, 'opd_id' => $opd->id]);
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'UI-001',
            'code' => '1.1', 'name' => 'Laptop kantor', 'category' => 'TIK', 'brand' => 'Test',
            'condition' => 'Baik', 'location' => 'Ruang', 'unit' => 'Unit',
            'acquired_at' => '2025-01-01', 'price' => '1000', 'opd_id' => $opd->id]);

        $this->actingAs($admin)->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('Lokasi Unit Kerja saat ini')
            ->assertSee('Buka peta lokasi aset')
            ->assertDontSee('asetra-coordinate-link', false)
            ->assertDontSee('>Buka Google Maps<', false);
    }
}
