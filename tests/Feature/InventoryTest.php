<?php

namespace Tests\Feature;

use App\Http\Controllers\AssetController;
use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $o = Opd::create(['name' => 'Dinas Komunikasi dan Informatika', 'address' => 'Jalan Mayjen Soetoyo Nomor 46, Subang, Jawa Barat 41211', 'phone' => 'Telepon (0260) 411318, Faksimile (0260) 411318']);
        $people = [];
        foreach (['manager' => 'Ratna Wulandari', 'holder' => 'Rizky Pratama', 'responsible' => 'Hendra Saputra'] as $f => $n) {
            $people[] = User::create(['name' => $n, 'email' => $f.'@example.test', 'password' => 'TestingPassword123', 'role' => 'user', 'functions' => [$f], 'opd_id' => $o->id, 'active' => true, 'nip' => '198001012006041001', 'position' => ['manager' => 'Pengelola Aset', 'holder' => 'Pengguna Aset', 'responsible' => 'Penanggung Jawab Aset'][$f]]);
        }
        $a = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'INV-001', 'code' => '1.3.2.06.02.01.022', 'name' => 'Handy Talky', 'category' => 'Komunikasi', 'brand' => 'Hytera', 'model' => 'PNC 380 Pro', 'serial' => 'DEMO-SN-001', 'imei' => 'DEMO-IMEI', 'acquired_at' => '2025-01-12', 'price' => 5000000, 'condition' => 'Baik', 'location' => 'Ruang Persandian', 'opd_id' => $o->id, 'unit' => 'Unit', 'accessories' => "Charger\nBaterai\nBeltclip HT\nTali gantungan\nKartu SIM"]);

        return [$a, ...$people];
    }

    private function data($a, $m, $u, $p, $type = 'handover', $number = 'BAST/001/2026'): array
    {
        return ['asset_id' => $a->id, 'manager_id' => $m->id, 'user_id' => $u->id, 'responsible_id' => $p->id, 'number' => $number, 'type' => $type, 'occurred_at' => '2026-06-02'];
    }

    public function test_searchable_inventory_opd_filter_and_owner_form_follow_access_scope(): void
    {
        [$asset, $manager] = $this->fixture();
        $other = Opd::create(['name' => 'Unit Kerja Rahasia Uji', 'address' => 'Alamat']);
        $foreign = $asset->replicate();
        $foreign->uuid = (string) Str::uuid();
        $foreign->inventory_id = 'INV-OTHER-OPD';
        $foreign->serial = null;
        $foreign->imei = null;
        $foreign->opd_id = $other->id;
        $foreign->save();

        $this->actingAs($manager);
        foreach (['dashboard', 'assets.index'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee('id="inventory-filter-opd"', false)->assertSee('Semua Unit Kerja')
                ->assertSee($asset->opd->name)->assertDontSee($other->name)
                ->assertSee('admin-opd-search.js');
            $this->get(route($route, ['opd_id' => $other->id]))->assertOk()
                ->assertSee('Unit Kerja tidak tersedia')->assertDontSee($other->name)
                ->assertDontSee($foreign->inventory_id);
        }
        $this->get(route('assets.create'))->assertOk()
            ->assertSee('id="asset-owner-opd"', false)->assertDontSee($other->name);
        $this->get(route('assets.edit', $asset))->assertOk()
            ->assertSee('id="asset-owner-opd"', false)->assertDontSee($other->name);
        $manager->update(['role' => 'admin']);
        $this->actingAs($manager)->get(route('assets.index', ['opd_id' => $other->id]))
            ->assertOk()->assertSee($other->name)->assertSee($foreign->inventory_id);
    }

    public function test_manager_approval_then_return_and_immutable_snapshot(): void
    {
        [$a,$m,$u,$p] = $this->fixture();
        $s = app(BastWorkflow::class);
        $b = $s->create($m, $this->data($a, $m, $u, $p));
        $this->assertNull($a->fresh()->holder_id);
        $s->approve($m, $b);
        $this->assertEquals($u->id, $a->fresh()->holder_id);
        $u->update(['name' => 'Nama baru']);
        $this->assertEquals('Rizky Pratama', $b->fresh()->snapshot['user']['name']);
        $pdf = $this->actingAs($m)->get(route('basts.pdf', $b));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        if (getenv('ASETRA_RENDER_SAMPLES')) {
            file_put_contents('/tmp/asetra-handover.pdf', $pdf->getContent());
        }
        $ret = $s->create($m, $this->data($a->fresh(), $m, $u, $p, 'return', 'BAST/002/2026'));
        $s->approve($m, $ret);
        $this->assertNull($a->fresh()->holder_id);
        $this->assertSame(2, AssetHistory::count());
        $res = $this->actingAs($m)->get(route('basts.pdf', $ret))->assertOk();
        if (getenv('ASETRA_RENDER_SAMPLES')) {
            file_put_contents('/tmp/asetra-return.pdf', $res->getContent());
        }
    }

    public function test_duplicate_pending_and_invalid_return_are_rejected(): void
    {
        [$a,$m,$u,$p] = $this->fixture();
        $this->actingAs($m)->post(route('basts.store'), $this->data($a, $m, $u, $p, 'return'))->assertStatus(422);
        $this->post(route('basts.store'), $this->data($a, $m, $u, $p))->assertRedirect();
        $this->post(route('basts.store'), $this->data($a, $m, $u, $p, 'handover', 'BAST/2'))->assertSessionHasErrors('asset_id');
        $this->assertSame(1, Bast::count());
    }

    public function test_cross_opd_and_user_write_are_blocked(): void
    {
        [$a,$m,$u,$p] = $this->fixture();
        $this->actingAs($u)->get(route('assets.show', $a))->assertForbidden();
        $this->get(route('assets.create'))->assertForbidden();
        $o = Opd::create(['name' => 'Lain', 'address' => 'Alamat']);
        $m->update(['opd_id' => $o->id]);
        $this->actingAs($m)->get(route('assets.show', $a))->assertForbidden();
        $this->post(route('assets.labels'), ['ids' => [$a->id]])->assertForbidden();
        $this->get(route('track', $a->uuid))->assertOk()->assertSee($a->inventory_id)
            ->assertSee('Serial Number')->assertSee('IMEI')
            ->assertSee($a->serial)->assertSee($a->imei);
        $this->get(route('assets.show', $a))->assertForbidden();
    }

    public function test_current_holder_card_shows_responsive_fields_in_detail_and_fragment(): void
    {
        [$asset, $manager, $holder, $responsible] = $this->fixture();
        $url = route('assets.show', $asset);
        $fragment = route('assets.show', ['asset' => $asset, 'modal' => 1, 'fragment' => 1]);

        $this->actingAs($manager)->get($url)->assertOk()
            ->assertSee('class="asset-current-holder-grid"', false)
            ->assertSee('Belum ada pengguna aktif.')->assertSee('Unit Kerja pemilik')
            ->assertDontSee('<dt>NIP</dt>', false)->assertDontSee('<dt>Jabatan</dt>', false);
        $this->get($fragment)->assertOk()->assertSee('class="asset-current-holder-grid"', false);

        $workflow = app(BastWorkflow::class);
        $bast = $workflow->create($manager, $this->data($asset, $manager, $holder, $responsible));
        $workflow->approve($manager, $bast);

        foreach ([$url, $fragment] as $detailUrl) {
            $this->get($detailUrl)->assertOk()
                ->assertSee('class="asset-current-holder-grid"', false)
                ->assertSee($holder->name)->assertSee('Unit Kerja pengguna aktif')
                ->assertSee('<dd>'.$holder->nip.'</dd>', false)
                ->assertSee('<dd>'.$holder->position.'</dd>', false)
                ->assertSee('Unit Kerja pemilik')->assertDontSee('Belum ada pengguna aktif.');
        }
    }

    public function test_pages_filters_sort_labels_and_admin(): void
    {
        config(['asetra.tracking_url' => 'https://qr.example.com']);
        [$a,$m,$u,$p] = $this->fixture();
        $m->update(['role' => 'admin']);
        foreach (['dashboard', 'assets.index', 'assets.create', 'basts.index', 'admin', 'profile'] as $route) {
            $this->actingAs($m)->get(route($route))->assertOk();
        }$this->get(route('assets.show', $a))->assertOk();
        $this->get(route('assets.edit', $a))->assertOk();
        $this->get(route('basts.create', $a))->assertOk();
        $this->post(route('assets.labels'), ['ids' => [$a->id]])->assertOk()->assertSee('70mm', false);
        foreach (AssetController::FIELDS as $field) {
            $this->get(route('assets.index', ['sort' => $field, 'dir' => 'asc', 'per_page' => 25]))->assertOk();
        }$this->get(route('assets.index', ['q' => 'no-match']))->assertSee('Tidak ada aset sesuai filter.');
        $this->get(route('assets.export'))->assertOk();
    }

    public function test_only_assigned_accounts_approve_and_cancel_preserves_asset(): void
    {
        [$a,$m,$u,$p] = $this->fixture();
        $b = app(BastWorkflow::class)->create($m, $this->data($a, $m, $u, $p));
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'TestingPassword123', 'role' => 'admin', 'active' => true]);
        $this->actingAs($admin)->post(route('basts.approve', $b), ['confirmation' => 1])->assertForbidden();
        $this->actingAs($u)->post(route('basts.cancel', $b), ['reason' => 'Salah dokumen'])->assertForbidden();
        $this->actingAs($p)->post(route('basts.approve', $b), ['confirmation' => 1])->assertForbidden();
        $this->post(route('basts.cancel', $b), ['reason' => 'Koreksi dokumen'])->assertRedirect();
        $this->assertEquals('cancelled', $b->fresh()->status);
        $this->assertNull($a->fresh()->holder_id);
        $this->assertNull($b->fresh()->pending_asset_id);
    }

    public function test_math_captcha_is_one_use_and_account_login_works(): void
    {
        [$a,$m] = $this->fixture();
        config(['asetra.captcha' => ' Math ']);
        $first = $this->get('/login')->assertOk();
        $second = $this->get('/login')->assertOk();
        $firstId = $first->viewData('challenge');
        $secondId = $second->viewData('challenge');
        $this->assertNotSame($firstId, $secondId);
        $firstAnswer = (string) ($first->viewData('a') + $first->viewData('b'));
        $secondAnswer = (string) ($second->viewData('a') + $second->viewData('b'));
        $credentials = ['email' => $m->email, 'password' => 'TestingPassword123'];
        $this->post('/login', [...$credentials, 'captcha_challenge' => $secondId, 'captcha' => '0'])->assertSessionHasErrors('captcha');
        $this->post('/login', [...$credentials, 'captcha_challenge' => $secondId, 'captcha' => $secondAnswer])->assertSessionHasErrors('captcha');
        $this->post('/login', [...$credentials, 'captcha_challenge' => $firstId, 'captcha' => $firstAnswer])->assertRedirect('/');
        $this->assertAuthenticatedAs($m);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_accessory_chips_form_preserves_string_storage_and_validation(): void
    {
        [$a,$m] = $this->fixture();
        $legacy = "Charger, Baterai; Kabel 1,5 m\nBeltclip";
        $a->update(['accessories' => $legacy]);
        $this->actingAs($m)->get(route('assets.create'))->assertOk()
            ->assertSee('data-accessory-editor', false)->assertSee('js/accessory-chips.js')
            ->assertDontSee('data-accessory-add', false);
        $this->get(route('assets.edit', $a))->assertOk()
            ->assertSee('name="accessories"', false)->assertSee($legacy)
            ->assertSee('data-accessory-draft', false)->assertDontSee('data-accessory-add', false)
            ->assertSee('Tekan Enter untuk menjadikan teks sebagai tag.');
        $data = $a->only(AssetController::FIELDS);
        unset($data['holder_id'], $data['archived']);
        $data['acquired_at'] = '2025-01-12';
        $this->put(route('assets.update', $a), $data)->assertRedirect();
        $this->assertSame($legacy, $a->fresh()->accessories);
        $data['accessories'] = "Charger\nKabel 1,5 m\nBeltclip";
        $this->put(route('assets.update', $a), $data)->assertRedirect();
        $this->assertSame($data['accessories'], $a->fresh()->accessories);
        $previous = $data['accessories'];
        $data['accessories'] = str_repeat('a', 1501);
        $this->from(route('assets.edit', $a))->put(route('assets.update', $a), $data)->assertSessionHasErrors('accessories');
        $this->assertSame($previous, $a->fresh()->accessories);
        $this->get(route('assets.edit', $a))->assertOk()->assertSee($data['accessories']);
        $data['accessories'] = ['forged'];
        $this->put(route('assets.update', $a), $data)->assertSessionHasErrors('accessories');
        $this->get(route('assets.edit', $a))->assertOk();
        $data['accessories'] = '';
        $this->put(route('assets.update', $a), $data)->assertRedirect();
        $this->assertNull($a->fresh()->accessories);
        $data['inventory_id'] = 'CHIPS-NEW';
        $data['serial'] = 'CHIPS-NEW-SN';
        $data['accessories'] = "Adaptor\nKabel USB";
        $this->post(route('assets.store'), $data)->assertRedirect();
        $this->assertDatabaseHas('assets', ['inventory_id' => 'CHIPS-NEW', 'accessories' => $data['accessories']]);
    }

    public function test_inventory_displays_and_sorts_serial_numbers(): void
    {
        [$asset, $manager] = $this->fixture();
        $second = $asset->replicate();
        $second->fill([
            'uuid' => (string) Str::uuid(), 'inventory_id' => 'INV-SERIAL-2',
            'name' => 'Second asset', 'serial' => 'AAA-0002', 'imei' => null,
        ])->save();
        $blank = $asset->replicate();
        $blank->fill([
            'uuid' => (string) Str::uuid(), 'inventory_id' => 'INV-SERIAL-3',
            'name' => 'Asset without serial', 'serial' => null, 'imei' => null,
        ])->save();

        $this->actingAs($manager)->get(route('assets.index'))->assertOk()
            ->assertSee('Serial Number')
            ->assertSee('<td data-label="Serial Number"><span class="asset-serial-number">DEMO-SN-001</span></td>', false)
            ->assertSee('<td data-label="Serial Number"><span class="asset-serial-number">—</span></td>', false);
        $this->get(route('assets.index', ['q' => 'AAA-0002']))->assertOk()
            ->assertSee('AAA-0002')->assertDontSee('DEMO-SN-001');
        $this->get(route('assets.index', ['sort' => 'serial', 'dir' => 'asc']))
            ->assertOk()->assertSeeInOrder(['AAA-0002', 'DEMO-SN-001']);
        $this->get(route('assets.index', ['sort' => 'serial', 'dir' => 'desc']))
            ->assertOk()->assertSeeInOrder(['DEMO-SN-001', 'AAA-0002']);
    }

    public function test_inventory_categories_are_editable_filterable_and_scoped(): void
    {
        [$a,$m] = $this->fixture();
        $other = $a->replicate();
        $other->fill([
            'uuid' => (string) Str::uuid(), 'inventory_id' => 'INV-CATEGORY-2',
            'serial' => 'CATEGORY-SN-2', 'imei' => null,
            'name' => 'Router kategori', 'category' => 'Jaringan',
        ])->save();
        $private = $a->replicate();
        $private->fill([
            'uuid' => (string) Str::uuid(), 'inventory_id' => 'INV-CATEGORY-3',
            'serial' => 'CATEGORY-SN-3', 'imei' => null,
            'opd_id' => Opd::create(['name' => 'Unit lain', 'address' => 'Alamat'])->id,
            'category' => 'Kategori khusus unit lain',
        ])->save();

        $this->actingAs($m)->get(route('assets.index', ['category' => 'Jaringan']))
            ->assertOk()->assertSee('Router kategori')->assertDontSee('Handy Talky')
            ->assertSee('<td data-label="Kategori"><span class="asset-category-badge">Jaringan</span></td>', false)
            ->assertSee('asset-label-toolbar', false)->assertSee('asset-label-summary', false)
            ->assertViewHas('categories', fn($categories) => $categories->contains('Persandian')
                && $categories->contains('Jaringan') && $categories->contains('Komunikasi')
                && !$categories->contains('Kategori khusus unit lain'))
            ->assertViewHas('assets', fn($assets) => $assets->total() === 1);
        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('categories', fn($categories) => $categories->contains('Jaringan')
                && $categories->contains('Persandian') && !$categories->contains('Kategori khusus unit lain'));
        $this->get(route('assets.index', ['category' => 'Kategori khusus unit lain']))
            ->assertOk()->assertViewHas('assets', fn($assets) => $assets->total() === 0);
        $this->get(route('assets.index', ['sort' => 'category', 'dir' => 'asc']))
            ->assertOk()->assertViewHas('assets', fn($assets) => $assets->first()->category === 'Jaringan');
        $this->get(route('assets.index', ['category' => 'Kategori tidak ada']))
            ->assertOk()->assertSee('colspan="7"', false)->assertSee('Tidak ada aset sesuai filter.');
        $this->get(route('assets.index', ['q' => 'Jaringan']))
            ->assertOk()->assertViewHas('assets', fn($assets) => $assets->total() === 1);
        $this->get(route('assets.create'))->assertOk()
            ->assertSee('<select name="category"', false)->assertSee('Persandian');
        $data = $a->only(AssetController::FIELDS);
        unset($data['holder_id'], $data['archived']);
        $data['acquired_at'] = '2025-01-12';
        $data['category'] = 'Radio Khusus';
        $this->put(route('assets.update', $a), $data)->assertSessionHasErrors('category');
        \App\Models\AssetCategory::create(['name' => 'Radio Khusus', 'name_key' => 'radio khusus']);
        $this->put(route('assets.update', $a), $data)->assertRedirect();
        $this->assertSame('Radio Khusus', $a->fresh()->category);
        $this->get(route('assets.edit', $a))->assertOk()->assertSee('Radio Khusus');
        $this->get(route('assets.index', ['category' => 'Radio Khusus']))
            ->assertOk()->assertViewHas('assets', fn($assets) => $assets->total() === 1)
            ->assertSee('Radio Khusus');

        $admin = User::create(['name' => 'Admin kategori', 'email' => 'admin-scope@example.test',
            'password' => 'TestingPassword123', 'role' => 'admin', 'active' => true]);
        $this->actingAs($admin)->get(route('assets.index'))
            ->assertOk()->assertViewHas('categories', fn($categories) => $categories->contains('Kategori khusus unit lain')
                && $categories->contains('Persandian'));
    }

    public function test_imei_search_and_dashboard_follow_the_full_filtered_scope(): void
    {
        [$asset, $manager, $holder] = $this->fixture();
        $asset->update(['imei' => '123456789012345']);
        $used = $asset->replicate();
        $used->fill(['uuid' => (string) Str::uuid(), 'inventory_id' => 'FILTER-USED',
            'serial' => 'FILTER-SN-USED', 'imei' => null, 'price' => 2000000,
            'holder_id' => $holder->id])->save();
        $inactive = $asset->replicate();
        $inactive->fill(['uuid' => (string) Str::uuid(), 'inventory_id' => 'FILTER-INACTIVE',
            'serial' => 'FILTER-SN-INACTIVE', 'imei' => null, 'price' => 9000000,
            'archived' => true, 'lifecycle_state' => 'archived'])->save();
        $other = $asset->replicate();
        $other->fill(['uuid' => (string) Str::uuid(), 'inventory_id' => 'FILTER-OTHER',
            'serial' => 'FILTER-SN-OTHER', 'imei' => null, 'category' => 'Jaringan',
            'price' => 3000000])->save();
        $private = $asset->replicate();
        $private->fill(['uuid' => (string) Str::uuid(), 'inventory_id' => 'FILTER-PRIVATE',
            'serial' => 'FILTER-SN-PRIVATE', 'imei' => '123456789012399',
            'opd_id' => Opd::create(['name' => 'OPD Filter Lain', 'address' => 'Alamat'])->id])->save();

        $this->actingAs($manager)->get(route('assets.index', ['q' => '1234567890123', 'lifecycle' => 'all']))
            ->assertOk()->assertViewHas('assets', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $asset->id);
        $this->get(route('dashboard', ['q' => '1234567890123', 'lifecycle' => 'all']))->assertOk()
            ->assertViewHas('dashboard', fn ($d) => $d['total'] === 1 && (float) $d['value'] === 5000000.0
                && $d['available'] === 1 && $d['used'] === 0 && $d['inactive'] === 0);
        $this->get(route('assets.index', ['category' => 'Komunikasi', 'lifecycle' => 'all']))
            ->assertOk()->assertViewHas('assets', fn ($rows) => $rows->total() === 3);
        $this->get(route('dashboard', ['category' => 'Komunikasi', 'lifecycle' => 'all']))->assertOk()
            ->assertViewHas('dashboard', fn ($d) => $d['total'] === 2 && (float) $d['value'] === 7000000.0
                && $d['available'] === 1 && $d['used'] === 1 && $d['inactive'] === 1);
        $this->get(route('dashboard', ['category' => 'Komunikasi', 'lifecycle' => 'all', 'status' => 'used']))
            ->assertOk()->assertViewHas('dashboard', fn ($d) => $d['total'] === 1 && $d['used'] === 1
                && $d['available'] === 0 && $d['inactive'] === 0 && (float) $d['value'] === 2000000.0);
        $this->get(route('dashboard', ['category' => 'Komunikasi', 'lifecycle' => 'archived']))
            ->assertOk()->assertViewHas('dashboard', fn ($d) => $d['total'] === 0 && $d['inactive'] === 1
                && (float) $d['value'] === 0.0);
        // Reset links to the unfiltered inventory; both lifecycle groups are visible.
        $this->get(route('assets.index'))->assertOk()
            ->assertSee('value="all" selected', false)
            ->assertViewHas('assets', fn ($rows) => $rows->total() === 4);
        $this->get(route('dashboard'))->assertOk()->assertSee('value="all" selected', false)
            ->assertViewHas('dashboard', fn ($d) => $d['total'] === 3 && $d['inactive'] === 1
                && $d['available'] === 2 && $d['used'] === 1 && (float) $d['value'] === 10000000.0);
        $this->get(route('assets.index', ['category' => 'Komunikasi']))
            ->assertOk()->assertViewHas('assets', fn ($rows) => $rows->total() === 3);
        $this->get(route('dashboard', ['category' => 'Komunikasi']))->assertOk()
            ->assertViewHas('dashboard', fn ($d) => $d['total'] === 2 && $d['inactive'] === 1);
        $this->get(route('dashboard', ['category' => 'Komunikasi', 'lifecycle' => 'active']))
            ->assertOk()->assertViewHas('dashboard', fn ($d) => $d['total'] === 2 && $d['inactive'] === 0);
        $this->get(route('dashboard', ['q' => 'missing-asset-filter', 'lifecycle' => 'all']))
            ->assertOk()->assertViewHas('dashboard', fn ($d) => $d['total'] === 0 && $d['inactive'] === 0
                && $d['available'] === 0 && $d['used'] === 0 && (float) $d['value'] === 0.0);
        for ($i = 1; $i <= 10; $i++) {
            $copy = $asset->replicate();
            $copy->fill(['uuid' => (string) Str::uuid(), 'inventory_id' => 'FILTER-PAGE-'.$i,
                'serial' => 'FILTER-SN-PAGE-'.$i, 'imei' => null])->save();
        }
        $this->get(route('assets.index', ['category' => 'Komunikasi', 'per_page' => 10, 'page' => 2]))
            ->assertOk()->assertViewHas('assets', fn ($rows) => $rows->total() === 13 && $rows->count() === 3);
        $this->get(route('dashboard', ['category' => 'Komunikasi', 'per_page' => 10, 'page' => 2]))->assertOk()
            ->assertViewHas('dashboard', fn ($d) => $d['total'] === 12 && $d['available'] === 11
                && $d['used'] === 1 && $d['inactive'] === 1 && (float) $d['value'] === 57000000.0);
    }

    public function test_dashboard_activity_follows_filtered_assets(): void
    {
        [$asset, $manager, $holder, $responsible] = $this->fixture();
        $workflow = app(BastWorkflow::class);
        $bast = $workflow->create($manager, [...$this->data($asset, $manager, $holder, $responsible),
            'occurred_at' => now()->toDateString()]);
        $workflow->approve($manager, $bast);

        $this->actingAs($manager)->get(route('dashboard', ['category' => 'Komunikasi', 'lifecycle' => 'all']))
            ->assertOk()->assertViewHas('dashboard', fn ($d) => array_sum(array_column($d['months'], 'handover')) === 1);
        $this->get(route('dashboard', ['category' => 'Jaringan', 'lifecycle' => 'all']))
            ->assertOk()->assertViewHas('dashboard', fn ($d) => array_sum(array_column($d['months'], 'handover')) === 0);
    }

    public function test_asset_write_validation_and_history(): void
    {
        [$a,$m] = $this->fixture();
        $data = $a->only(AssetController::FIELDS);
        unset($data['holder_id'],$data['archived']);
        $data['acquired_at'] = '2025-01-12';
        $data['inventory_id'] = 'INV-002';
        $data['serial'] = 'DEMO-SN-002';
        $this->actingAs($m)->post(route('assets.store'), $data)->assertRedirect();
        $this->assertDatabaseHas('assets', ['inventory_id' => 'INV-002', 'holder_id' => null]);
        $this->assertSame(1, AssetHistory::count());
        $this->post(route('assets.store'), $data)->assertSessionHasErrors(['inventory_id', 'serial']);
    }
    public function test_manual_asset_photo_upload_preview_validation_and_replacement_are_scoped(): void
    {
        [$a, $m, $u] = $this->fixture();
        $data = $a->only(AssetController::FIELDS);
        unset($data['holder_id'], $data['archived']);
        $data['acquired_at'] = '2025-01-12';
        $data['inventory_id'] = 'INV-PHOTO';
        $data['serial'] = 'PHOTO-SN';
        $fake = fn ($name = 'device.jpg') => \Illuminate\Http\UploadedFile::fake()->image($name, 480, 320);
        $this->actingAs($m)->get(route('assets.create'))->assertOk()
            ->assertSee('multipart/form-data', false)->assertSee('data-asset-photos', false);
        $this->post(route('assets.store'), [...$data, 'photos' => [$fake(), $fake('side.png')]])->assertRedirect();
        $asset = Asset::where('inventory_id', 'INV-PHOTO')->sole();
        $ids = $asset->photo_ids;
        $this->assertCount(2, $ids);
        $this->assertDatabaseCount('asset_photo_versions', 2);
        $this->get(route('assets.edit', $asset))->assertOk()->assertSee('remove_photos[]', false);
        $this->get(route('assets.photo', [$asset, $ids[0]]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($u)->get(route('assets.photo', [$asset, $ids[0]]))->assertForbidden();
        $this->actingAs($m);
        $this->put(route('assets.update', $asset), [...$data, 'photos' => [$fake(), $fake()]])
            ->assertSessionHasErrors('photos');
        $this->put(route('assets.update', $asset), [...$data, 'photos' => [$fake()->size(2049)]])
            ->assertSessionHasErrors('photos.0');
        $this->put(route('assets.update', $asset), [...$data, 'photos' => [\Illuminate\Http\UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')]])
            ->assertSessionHasErrors('photos.0');
        $this->assertSame($ids, $asset->fresh()->photo_ids);
        $this->put(route('assets.update', $asset), [...$data, 'remove_photos' => [$ids[0]], 'photos' => [$fake()]])
            ->assertRedirect();
        $this->assertCount(2, $asset->fresh()->photo_ids);
        $this->assertNotContains($ids[0], $asset->fresh()->photo_ids);
        $this->get(route('assets.photo', [$asset, $ids[0]]))->assertNotFound();
        $this->assertDatabaseCount('asset_photo_versions', 3);
        $this->assertNotEmpty(\App\Services\AssetPhotos::bytes($asset->uuid, $ids[0]));
    }

}
