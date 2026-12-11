<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\BastPreset;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastPdf;
use App\Services\BastPresetText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BastPresetTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $opd = Opd::create(['name' => 'Unit Preset', 'address' => 'Subang']);
        $person = fn ($name, $function) => User::create([
            'name' => $name, 'email' => $name.'@example.test', 'password' => 'TestingPassword123',
            'role' => 'user', 'active' => true, 'functions' => [$function], 'position' => 'Staff', 'opd_id' => $opd->id,
        ]);
        $manager = $person('Manager', 'manager');
        $holder = $person('Holder', 'holder');
        $responsible = $person('Responsible', 'responsible');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'TestingPassword123', 'role' => 'admin', 'active' => true, 'functions' => []]);
        $asset = fn ($id) => Asset::create([
            'uuid' => (string) Str::uuid(), 'inventory_id' => $id, 'name' => 'Barang '.$id, 'code' => 'KODE',
            'category' => 'Jaringan', 'brand' => 'Brand', 'model' => 'Model', 'acquired_at' => '2025-01-01',
            'condition' => 'Baik', 'location' => 'Ruang', 'opd_id' => $opd->id,
        ]);
        $a = $asset('PRESET-A');
        $b = $asset('PRESET-B');
        $payload = [
            'number' => 'PRESET/001', 'type' => 'handover', 'occurred_at' => '2025-02-01',
            'asset_id' => $a->id, 'asset_ids' => [$b->id], 'holder_opd_id' => $opd->id,
            'user_id' => $holder->id, 'responsible_id' => $responsible->id, 'draft_source' => 'system',
        ];

        return compact('admin', 'manager', 'holder', 'responsible', 'a', 'b', 'payload');
    }

    public function test_admin_manages_separate_presets_and_other_users_cannot_change_them(): void
    {
        extract($this->fixture());
        $route = route('admin.bast-presets.store', 'handover');
        $data = ['name' => 'Draf Peminjaman', 'active' => true, 'content' => BastPresetText::defaults('handover')];

        $this->post($route, $data)->assertRedirect(route('login'));
        $this->actingAs($manager)->post($route, $data)->assertForbidden();
        $this->assertDatabaseCount('bast_presets', 0);

        $this->actingAs($admin)->get(route('admin.bast-presets.create', 'handover'))->assertOk()->assertSee('Placeholder dinamis');
        $this->post($route, $data)->assertRedirect(route('admin.bast-presets.index', 'handover'));
        $preset = BastPreset::sole();
        $this->assertSame('handover', $preset->type);
        $this->assertSame(1, $preset->revision);
        $this->assertDatabaseHas('audits', ['action' => 'bast-preset.created', 'actor_id' => $admin->id]);
        $this->get(route('admin.bast-presets.index', 'return'))->assertOk()->assertDontSee('Draf Peminjaman');
        $this->put(route('admin.bast-presets.update', ['return', $preset]), $data)->assertNotFound();

        $bad = $data;
        $bad['content']['opening'] = '{tidak_dikenal}';
        $this->post($route, $bad)->assertSessionHasErrors('content.opening');
        $this->assertDatabaseCount('bast_presets', 1);
    }

    public function test_selection_is_type_scoped_and_preset_snapshot_remains_unchanged_after_edit(): void
    {
        extract($this->fixture());
        $content = array_replace(BastPresetText::defaults('handover'), [
            'title' => 'DRAFT UJI {unit_pemilik}',
            'opening' => 'Pembuka {tanggal} dengan {jumlah_aset} item.',
            'terms' => 'Ketentuan khusus untuk {pengguna}. <script>alert(1)</script>',
        ]);
        $preset = BastPreset::factory()->create(['name' => 'Draft Serah Terima', 'content' => $content]);
        $returnPreset = BastPreset::factory()->forReturn()->create(['name' => 'Draft Pengembalian']);
        $inactive = BastPreset::factory()->create(['name' => 'Draft Nonaktif', 'active' => false]);
        $this->actingAs($manager)->get(route('basts.create', $a))->assertOk()->assertSee('Draft Serah Terima')->assertDontSee('Draft Pengembalian')->assertDontSee('Draft Nonaktif');

        foreach ([$returnPreset, $inactive] as $rejected) {
            $this->post(route('basts.store'), [...$payload, 'preset_id' => $rejected->id])->assertSessionHasErrors('preset_id');
        }
        $this->assertDatabaseCount('basts', 0);
        $this->assertFalse($a->fresh()->ever_bast);

        $this->post(route('basts.store'), [...$payload, 'preset_id' => $preset->id])->assertRedirect();
        $doc = Bast::sole();
        $this->assertSame($content, $doc->snapshot['draft_preset']['content']);
        $html = view('basts.pdf', ['bast' => $doc])->render();
        $this->assertStringContainsString('DRAFT UJI UNIT PRESET', $html);
        $this->assertStringContainsString('dengan 2 item.', $html);
        $this->assertStringContainsString('Ketentuan khusus untuk Holder. &lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);

        $this->actingAs($admin)->put(route('admin.bast-presets.update', ['handover', $preset]), [
            'name' => 'Draft Revisi', 'active' => false,
            'content' => array_replace($content, ['title' => 'JUDUL BARU']),
        ])->assertRedirect();
        $this->assertSame(2, $preset->fresh()->revision);
        $this->assertFalse($preset->fresh()->active);
        $this->assertStringContainsString('DRAFT UJI UNIT PRESET', view('basts.pdf', ['bast' => $doc->fresh()])->render());

        $this->actingAs($manager)->post(route('basts.approve', $doc), ['confirmation' => 1])->assertRedirect();
        $this->get(route('basts.create', $a))->assertOk()->assertSee('Draft Pengembalian')->assertDontSee('Draft Revisi');
        $this->post(route('basts.store'), array_replace($payload, [
            'type' => 'return', 'number' => 'PRESET/002', 'occurred_at' => '2025-02-02', 'preset_id' => $returnPreset->id,
        ]))->assertRedirect();
        $returned = Bast::where('number', 'PRESET/002')->firstOrFail();
        $this->assertSame('return', $returned->snapshot['draft_preset']['type']);
        $returnHtml = view('basts.pdf', ['bast' => $returned])->render();
        [$main, $appendix] = explode('data-layout="asset-appendix"', $returnHtml, 2);
        $this->assertStringNotContainsString('PRESET-A', $main);
        $this->assertStringContainsString('BERITA ACARA PENGEMBALIAN (BAP)', $appendix);
        $this->assertStringContainsString('PRESET-B', $appendix);
    }

    public function test_multi_asset_appendix_follows_signatures_and_single_asset_stays_inline(): void
    {
        extract($this->fixture());
        $this->actingAs($manager)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $html = view('basts.pdf', ['bast' => $doc])->render();
        [$main, $appendix] = explode('data-layout="asset-appendix"', $html, 2);
        $this->assertStringContainsString('data-layout="signatures"', $main);
        $this->assertStringNotContainsString('PRESET-A', $main);
        $this->assertStringNotContainsString('PRESET-B', $main);
        $this->assertStringContainsString('LAMPIRAN DAFTAR ASET', $appendix);
        $this->assertStringContainsString('PRESET-A', $appendix);
        $this->assertStringContainsString('PRESET-B', $appendix);
        $this->assertStringContainsString('Tahun perolehan: 2025', $appendix);

        $pdf = BastPdf::make($doc);
        $bytes = $pdf->output();
        $this->assertStringStartsWith('%PDF', $bytes);
        $this->assertGreaterThanOrEqual(2, $pdf->getDomPDF()->getCanvas()->get_page_count());

        $this->post(route('basts.cancel', $doc), ['reason' => 'Uji transaksi satu aset'])->assertRedirect();
        $this->post(route('basts.store'), array_replace($payload, ['number' => 'PRESET/003', 'asset_ids' => []]))->assertRedirect();
        $single = Bast::where('number', 'PRESET/003')->firstOrFail();
        $singleHtml = view('basts.pdf', ['bast' => $single])->render();
        $this->assertStringContainsString('data-layout="goods-row-1"', $singleHtml);
        $this->assertStringNotContainsString('data-layout="asset-appendix"', $singleHtml);
    }

    public function test_manager_can_select_draft_on_pending_document_but_holder_and_completed_documents_cannot(): void
    {
        extract($this->fixture());
        $preset = BastPreset::factory()->create();
        $returnPreset = BastPreset::factory()->forReturn()->create();
        $this->actingAs($holder)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $url = route('basts.preset.update', $doc);
        $this->put($url, ['preset_id' => $preset->id])->assertForbidden();
        $this->actingAs($manager)->get(route('basts.show', $doc))->assertOk()->assertSee('Ganti draft sebelum persetujuan');
        $this->put($url, ['preset_id' => $returnPreset->id])->assertSessionHasErrors('preset_id');
        $this->put($url, ['preset_id' => $preset->id])->assertRedirect();
        $this->assertSame($preset->id, $doc->fresh()->snapshot['draft_preset']['id']);
        $this->put($url, ['preset_id' => ''])->assertRedirect();
        $this->assertArrayNotHasKey('draft_preset', $doc->fresh()->snapshot);
        $this->post(route('basts.approve', $doc), ['confirmation' => 1])->assertRedirect();
        $this->put($url, ['preset_id' => $preset->id])->assertForbidden();
    }

    public function test_large_appendix_paginates_without_repeating_asset_details_in_main_document(): void
    {
        extract($this->fixture());
        $ids = [$b->id];
        for ($i = 3; $i <= 25; $i++) {
            $item = $a->replicate();
            $item->uuid = (string) Str::uuid();
            $item->inventory_id = sprintf('LARGE-%03d', $i);
            $item->name = 'Barang '.$item->inventory_id;
            $item->save();
            $ids[] = $item->id;
        }
        $this->actingAs($manager)->post(route('basts.store'), array_replace($payload, ['asset_ids' => $ids]))->assertRedirect();
        $doc = Bast::sole();
        $html = view('basts.pdf', ['bast' => $doc])->render();
        [$main, $appendix] = explode('data-layout="asset-appendix"', $html, 2);
        $this->assertStringNotContainsString('LARGE-025', $main);
        $this->assertSame(25, substr_count($appendix, 'data-layout="appendix-asset"'));
        $this->assertStringContainsString('LARGE-025', $appendix);
        $pdf = BastPdf::make($doc);
        $this->assertStringStartsWith('%PDF', $pdf->output());
        $this->assertGreaterThan(3, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }
}
