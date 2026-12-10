<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Audit;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssetCategoryTest extends TestCase {
    use RefreshDatabase;

    public function test_migration_preserves_existing_categories_and_assets(): void {
        $opd = Opd::create(['name' => 'Unit migrasi', 'address' => 'Subang']);
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'CAT-LEGACY',
            'name' => 'Radio', 'code' => 'K', 'category' => 'Kategori lama khusus', 'brand' => 'Test',
            'acquired_at' => '2025-01-01', 'condition' => 'Baik', 'location' => 'Ruang', 'opd_id' => $opd->id]);
        $oldTimestamp = $asset->fresh()->getRawOriginal('updated_at');
        $normalized = require database_path('migrations/2026_12_10_000001_normalize_asset_category_foreign_key.php');
        $normalized->down();
        $migration = require database_path('migrations/2026_12_08_000003_create_asset_categories.php');
        $migration->down();
        $migration->up();
        $normalized->up();
        $this->assertSame($oldTimestamp, $asset->fresh()->getRawOriginal('updated_at'));
        $this->assertSame('Kategori lama khusus', $asset->fresh()->assetCategory->name);
        $this->assertDatabaseHas('asset_categories', ['name' => 'Kategori lama khusus']);
        $this->assertDatabaseHas('asset_categories', ['name' => 'Jaringan']);
        $this->assertSame('Kategori lama khusus', $asset->fresh()->category);
        $this->assertDatabaseCount('assets', 1);
    }

    public function test_admin_manages_categories_and_renames_existing_assets(): void {
        $opd = Opd::create(['name' => 'Unit kerja uji', 'address' => 'Subang']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-category@example.test',
            'password' => 'TestingPassword123', 'role' => 'admin', 'active' => true]);
        $manager = User::create(['name' => 'Manager', 'email' => 'manager-category@example.test',
            'password' => 'TestingPassword123', 'role' => 'user', 'functions' => ['manager'],
            'opd_id' => $opd->id, 'active' => true]);

        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk()->assertSee('Manajemen Kategori Aset');
        $this->get(route('admin.categories.create'))->assertOk();
        $this->post(route('admin.categories.store'), ['name' => 'Radio Digital'])->assertRedirect(route('admin.categories.index'));
        $category = AssetCategory::where('name', 'Radio Digital')->sole();
        $this->post(route('admin.categories.store'), ['name' => 'radio digital'])->assertSessionHasErrors('name');
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'CAT-1', 'name' => 'Radio',
            'code' => 'K', 'category' => $category->name, 'brand' => 'Test', 'acquired_at' => '2025-01-01',
            'condition' => 'Baik', 'location' => 'Ruang', 'opd_id' => $opd->id]);

        $this->get(route('admin.categories.index', ['q' => 'Radio Digital']))->assertOk()->assertSee('1 aset');
        $this->get(route('admin.categories.edit', $category))->assertOk();
        $this->put(route('admin.categories.update', $category), ['name' => 'Jaringan'])->assertSessionHasErrors('name');
        $this->put(route('admin.categories.update', $category), ['name' => 'Radio Dinas'])->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Radio Dinas', $asset->fresh()->category);
        $this->assertSame('Radio Dinas', $category->fresh()->name);
        $this->assertSame($category->id, $asset->fresh()->category_id);
        $this->assertSame($category->id, $asset->fresh()->assetCategory->id);
        $this->assertDatabaseMissing('asset_categories', ['name' => 'Radio Digital']);
        $this->assertSame(1, Audit::where('action', 'asset-category.updated')->count());

        $this->actingAs($manager)->get(route('admin.categories.index'))->assertForbidden();
        $this->get(route('admin.categories.create'))->assertForbidden();
        $this->get(route('admin.categories.edit', $category))->assertForbidden();
        $this->post(route('admin.categories.store'), ['name' => 'Dilarang'])->assertForbidden();
        $this->put(route('admin.categories.update', $category), ['name' => 'Dilarang'])->assertForbidden();
        $this->get(route('assets.create'))->assertOk()->assertSee('Radio Dinas')->assertDontSee('Radio Digital');
        $this->get(route('assets.index', ['category' => 'Radio Dinas']))->assertOk()
            ->assertViewHas('assets', fn($assets) => $assets->total() === 1);
    }

    public function test_category_fk_restricts_deletion_of_used_master(): void
    {
        $opd = Opd::create(['name' => 'Unit FK', 'address' => 'Subang']);
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'CAT-FK',
            'name' => 'Radio', 'code' => 'K', 'category' => 'Komunikasi', 'brand' => 'Test',
            'acquired_at' => '2025-01-01', 'condition' => 'Baik', 'location' => 'Ruang', 'opd_id' => $opd->id]);
        $this->assertSame('Komunikasi', $asset->assetCategory->name);
        $this->expectException(\Illuminate\Database\QueryException::class);
        $asset->assetCategory->delete();
    }
}
