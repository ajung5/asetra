<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\BastPreset;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastDocuments;
use App\Services\BastPdf;
use App\Services\BastPresetPreview;
use App\Services\BastPresetText;
use App\Services\BastPresetWord;
use App\Services\BastRichPreset;
use App\Services\BastWordPdfConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Symfony\Component\Process\ExecutableFinder;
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
        $data = ['name' => 'Draf Peminjaman', 'asset_scope' => 'single', 'active' => true, 'content' => BastPresetText::defaults('handover')];

        $this->post($route, $data)->assertRedirect(route('login'));
        $this->actingAs($manager)->post($route, $data)->assertForbidden();
        $this->assertDatabaseCount('bast_presets', 4);

        $this->actingAs($admin)->get(route('admin.bast-presets.create', 'handover'))->assertOk()->assertSee('Placeholder dinamis');
        $this->post($route, $data)->assertRedirect(route('admin.bast-presets.index', 'handover'));
        $preset = BastPreset::whereNull('default_key')->sole();
        $this->assertSame('handover', $preset->type);
        $this->assertSame(1, $preset->revision);
        $this->assertDatabaseHas('audits', ['action' => 'bast-preset.created', 'actor_id' => $admin->id]);
        $this->get(route('admin.bast-presets.index', 'return'))->assertOk()->assertDontSee('Draf Peminjaman');
        $this->put(route('admin.bast-presets.update', ['return', $preset]), $data)->assertNotFound();

        $bad = $data;
        $bad['content']['opening'] = '{tidak_dikenal}';
        $this->post($route, $bad)->assertSessionHasErrors('content.opening');
        $this->assertDatabaseCount('bast_presets', 5);
    }

    public function test_word_preset_redaction_round_trip_requires_admin_and_explicit_save(): void
    {
        extract($this->fixture());
        $data = ['name' => 'Preset Word', 'asset_scope' => 'multiple', 'active' => '1',
            'content' => array_replace(BastPresetText::defaults('handover'), [
                'opening' => 'Pada {tanggal}, kami menyerahkan barang & perlengkapan.',
                'terms' => "1. Satu
2. Dua < & >",
            ])];
        $export = route('admin.bast-presets.word-export', 'handover');
        $import = route('admin.bast-presets.word-import', 'handover');
        $this->actingAs($manager)->post($export, $data)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.bast-presets.create', 'handover'))->assertOk()
            ->assertSee('Unduh Word (.docx)')->assertSee('Muat redaksi Word');
        $response = $this->post($export, $data)->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $file = UploadedFile::fake()->createWithContent('preset.docx', $response->getContent());
        $this->assertSame($data['content'], app(BastPresetWord::class)->import($file));
        $this->actingAs($manager)->post($import, [...$data, 'preset_word' => $file])->assertForbidden();
        $this->actingAs($admin)->post($import, [...$data, 'preset_word' => $file])
            ->assertRedirect(route('admin.bast-presets.create', 'handover'))
            ->assertSessionHasInput('content.opening', $data['content']['opening']);
        $this->assertDatabaseCount('bast_presets', 4);

        $this->post(route('admin.bast-presets.store', 'handover'), $data)->assertRedirect();
        $preset = BastPreset::whereNull('default_key')->sole();
        $revised = array_replace($data['content'], ['terms' => 'Ketentuan setelah edit Word.']);
        $replacement = UploadedFile::fake()->createWithContent('updated.docx', app(BastPresetWord::class)->export($revised));
        $this->put(route('admin.bast-presets.word-import', ['handover', $preset]), [...$data, 'preset_word' => $replacement])
            ->assertRedirect(route('admin.bast-presets.edit', ['handover', $preset]))
            ->assertSessionHasInput('content.terms', $revised['terms']);
        $this->assertSame(1, $preset->fresh()->revision);
        $this->assertSame($data['content'], $preset->fresh()->content);
        $this->put(route('admin.bast-presets.update', ['handover', $preset]), [...$data, 'content' => $revised])->assertRedirect();
        $this->assertSame(2, $preset->fresh()->revision);
        $this->assertSame($revised, $preset->fresh()->content);
        $this->put(route('admin.bast-presets.word-import', ['return', $preset]), [...$data, 'preset_word' => $replacement])->assertNotFound();

        $bad = UploadedFile::fake()->createWithContent('bad.docx', app(BastPresetWord::class)->export(
            array_replace($revised, ['opening' => '{tanggal} {unknown}'])
        ));
        $this->post($import, [...$data, 'preset_word' => $bad])->assertSessionHasErrors('content.opening');
        $this->post($import, [...$data, 'preset_word' => UploadedFile::fake()->createWithContent('bad.docx', 'invalid')])
            ->assertSessionHasErrors('preset_word');
        $this->assertDatabaseCount('bast_presets', 5);
    }

    public function test_rich_editor_import_validates_placeholder_and_keeps_old_snapshot(): void
    {
        extract($this->fixture());
        $import = route('admin.bast-presets.rich-word-import', 'handover');
        $word = $this->wordFile('<w:p><w:r><w:t>{no</w:t></w:r><w:r><w:t>mor} / {tanggal}</w:t></w:r></w:p><w:p><w:r><w:t>{pihak_penyerah} / {pihak_penerima}</w:t></w:r></w:p><w:p><w:r><w:rPr><w:b/></w:rPr><w:t>PASAL 1</w:t></w:r></w:p><w:p><w:r><w:t>{daftar_aset}</w:t></w:r></w:p><w:tbl><w:tr><w:tc><w:p><w:r><w:t>Contoh sel</w:t></w:r></w:p></w:tc></w:tr></w:tbl>');
        $this->actingAs($manager)->postJson($import, ['preset_word' => $word])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.bast-presets.create', 'handover'))->assertOk()
            ->assertSee('Editor dokumen')->assertSee('summernote-lite.min.js')->assertSee('Upload Word (.docx)');
        $response = $this->postJson($import, ['preset_word' => $word])->assertOk();
        $html = $response->json('html');
        $this->assertStringContainsString('{nomor}', $html);
        $this->assertStringContainsString('<strong>PASAL 1</strong>', $html);
        $this->assertStringContainsString('<table>', $html);
        $this->assertDatabaseCount('bast_presets', 4);
        $data = ['name'=>'Preset Rich', 'asset_scope'=>'multiple', 'active'=>true, 'template_mode'=>'rich',
            'rich_html'=>$html.'<script>alert(1)</script><img src="https://invalid.test/pixel" onerror="alert(1)">',
            'append_assets'=>false, 'append_photos'=>false];
        $store = route('admin.bast-presets.store', 'handover');
        $this->post($store, [...$data,'append_assets'=>true])->assertSessionHasErrors('rich_html');
        $this->post($store, [...$data,'rich_html'=>str_replace('{tanggal}','{invalid}',$html)])->assertSessionHasErrors('rich_html');
        $this->post($store, $data)->assertSessionHasNoErrors()->assertRedirect();
        $preset = BastPreset::whereNull('default_key')->sole();
        $this->assertSame('rich', $preset->content['format']);
        $this->assertStringNotContainsString('<script', $preset->content['html']);
        $this->assertStringNotContainsString('invalid.test', $preset->content['html']);
        $this->assertStringNotContainsString('onerror', $preset->content['html']);
        $pdf = $this->post(route('admin.bast-presets.preview-form', 'handover'), $data)->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $this->actingAs($manager)->post(route('basts.store'), [...$payload,'preset_id'=>$preset->id])->assertRedirect();
        $doc = Bast::sole();
        $snapshot = $doc->snapshot['draft_preset'];
        $rendered = BastRichPreset::render($snapshot['content']['html'], $doc);
        $this->assertStringContainsString('PASAL 1', $rendered);
        $this->assertStringContainsString('rich-asset-table', $rendered);
        $this->assertStringContainsString('PRESET-A', $rendered);
        $this->assertStringNotContainsString('{daftar_aset}', $rendered);
        $this->actingAs($admin)->put(route('admin.bast-presets.update',['handover',$preset]),[
            ...$data, 'rich_html'=>str_replace('PASAL 1','PASAL 2',$html),
        ])->assertRedirect();
        $this->assertSame(2,$preset->fresh()->revision);
        $this->assertSame($snapshot,$doc->fresh()->snapshot['draft_preset']);
    }

    public function test_rich_template_can_render_landscape_appendix_and_disable_photo_appendix(): void
    {
        $content = BastRichPreset::validate(BastRichPreset::example('return','multiple','appendix'),'multiple',true,false);
        $preset = new BastPreset(['type'=>'return','asset_scope'=>'multiple','name'=>'Rich BAP','revision'=>1,'content'=>$content]);
        $sample = BastPresetPreview::sample('return','multiple',$preset);
        $pdf = BastPdf::make($sample)->output();
        $reader = new Fpdi;
        $count = $reader->setSourceFile(StreamReader::createByString($pdf));
        $this->assertGreaterThanOrEqual(2,$count);
        $size = $reader->getTemplateSize($reader->importPage($count));
        $this->assertSame('L',$size['orientation']);
    }

    public function test_master_preset_table_includes_defaults_and_custom_presets_in_same_filtered_list(): void
    {
        extract($this->fixture());
        $single = BastPreset::standard('handover', 'single');
        $multi = BastPreset::standard('handover', 'multiple');
        $custom = BastPreset::factory()->multiple()->create(['name' => 'Draft perangkat khusus']);
        $return = BastPreset::factory()->forReturn()->create(['name' => 'Draft pengembalian khusus']);
        $url = route('admin.bast-presets.index', 'handover');
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$single->id, $multi->id, $custom->id])
            ->assertSee('asetra-preset-table-wrap', false)
            ->assertSee('asetra-preset-actions', false)
            ->assertSee('Bawaan')->assertDontSee('Standar Asetra (bawaan)')
            ->assertSee(route('admin.bast-presets.preview', ['handover', $single]))
            ->assertSee(route('admin.bast-presets.edit', ['handover', $multi]))
            ->assertDontSee($return->name);
        $this->get($url.'?asset_scope=multiple')->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$multi->id, $custom->id]);
        $this->get($url.'?q='.urlencode($single->name))->assertOk()
            ->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$single->id]);
        $this->get(route('admin.bast-presets.index', 'return'))->assertOk()
            ->assertViewHas('records', fn ($records) => $records->total() === 3 && $records->contains('id', $return->id))
            ->assertDontSee($custom->name);
    }

    public function test_selection_is_type_scoped_and_preset_snapshot_remains_unchanged_after_edit(): void
    {
        extract($this->fixture());
        $content = array_replace(BastPresetText::defaults('handover'), [
            'title' => 'DRAFT UJI {unit_pemilik}',
            'opening' => 'Pembuka {tanggal} dengan {jumlah_aset} item.',
            'terms' => 'Ketentuan khusus untuk {pengguna}. <script>alert(1)</script>',
        ]);
        $preset = BastPreset::factory()->multiple()->create(['name' => 'Draft Serah Terima', 'content' => $content]);
        $returnPreset = BastPreset::factory()->forReturn()->multiple()->create(['name' => 'Draft Pengembalian']);
        $inactive = BastPreset::factory()->multiple()->create(['name' => 'Draft Nonaktif', 'active' => false]);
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
            'name' => 'Draft Revisi', 'asset_scope' => 'multiple', 'active' => false,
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
        $this->assertStringContainsString('LAMPIRAN BERITA ACARA PENGEMBALIAN BARANG', $appendix);
        $this->assertStringContainsString('PRESET-B', $appendix);
    }

    public function test_transaction_list_blade_compiles_to_valid_php(): void
    {
        $compiled = app('blade.compiler')->compileString(
            file_get_contents(resource_path('views/basts/index.blade.php'))
        );

        $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE));
    }

    public function test_transaction_lists_summarize_multi_asset_rows_and_keep_details_complete(): void
    {
        extract($this->fixture());
        $c = $a->replicate();
        $c->uuid = (string) Str::uuid();
        $c->inventory_id = 'PRESET-C';
        $c->name = 'Barang PRESET-C';
        $c->save();
        $payload['asset_ids'] = [$b->id, $c->id];

        $this->actingAs($manager)->post(route('basts.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $handover = Bast::sole();
        $this->get(route('basts.index'))->assertOk()
            ->assertSee('Barang PRESET-A')->assertSee('+2 aset lainnya')->assertSee('Unit Preset')
            ->assertSee('class="bast-asset-more" href="'.route('basts.show', $handover).'"', false)
            ->assertSee('PRESET-A · PRESET-B · …')->assertDontSee('Barang PRESET-B')->assertDontSee('PRESET-C');
        $this->get(route('basts.show', $handover))->assertOk()
            ->assertSee('Barang PRESET-A')->assertSee('Barang PRESET-B')->assertSee('Barang PRESET-C');
        $this->post(route('basts.approve', $handover), ['confirmation' => 1])->assertRedirect();
        $this->post(route('basts.store'), [...$payload, 'type' => 'return', 'number' => 'BAP/RINGKAS', 'occurred_at' => '2025-02-02'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $return = Bast::where('number', 'BAP/RINGKAS')->sole();
        $this->get(route('basts.returns'))->assertOk()
            ->assertSee('Barang PRESET-A')->assertSee('+2 aset lainnya')->assertSee('Unit Preset')
            ->assertSee('class="bast-asset-more" href="'.route('basts.show', $return).'"', false)
            ->assertSee('PRESET-A · PRESET-B · …')->assertDontSee('Barang PRESET-B')->assertDontSee('PRESET-C');
        $this->get(route('basts.show', $return))->assertOk()->assertSee('Barang PRESET-C');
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
        $this->assertStringContainsString('LAMPIRAN BERITA ACARA SERAH TERIMA BARANG', $appendix);
        $this->assertStringContainsString('Nomor: PRESET/001', $appendix);
        $this->assertStringContainsString('Tanggal: 01-02-2025', $appendix);
        $this->assertMatchesRegularExpression('/data-layout="appendix-meta"[^>]*>.*?<td>Nomor: PRESET\/001<\/td>.*?<td class="appendix-right">Tanggal: 01-02-2025<\/td>/s', $appendix);
        $this->assertStringContainsString('class="appendix-asset-name"', $appendix);
        $this->assertStringNotContainsString('Unit kerja pemilik:', $appendix);
        $this->assertStringNotContainsString('Unit kerja pengguna:', $appendix);
        $this->assertStringNotContainsString('Total:', $appendix);
        $this->assertStringNotContainsString('BARANG INVENTARIS UNIT PRESET', $appendix);
        $this->assertStringContainsString('PRESET-A', $appendix);
        $this->assertStringContainsString('PRESET-B', $appendix);
        $this->assertStringContainsString('2025', $appendix);
        $this->assertStringContainsString('Nomor Seri (SN)', $appendix);
        $this->assertStringContainsString('Kondisi / Keterangan', $appendix);
        $this->assertStringContainsString('Catatan pemeriksaan dan tindak lanjut yang disepakati:', $appendix);
        $this->assertStringContainsString('appendix-note-line', $appendix);
        $this->assertArrayNotHasKey('appendix_notes', $doc->snapshot);
        $this->assertStringContainsString('data-layout="appendix-signatures"', $appendix);

        $pdf = BastPdf::make($doc);
        $bytes = $pdf->output();
        $this->assertStringStartsWith('%PDF', $bytes);
        $sizes = $this->pdfPageSizes($bytes);
        $this->assertGreaterThanOrEqual(2, count($sizes));
        $this->assertEqualsWithDelta(595.28, $sizes[0]['width'], 1);
        $this->assertEqualsWithDelta(841.89, $sizes[0]['height'], 1);
        $this->assertEqualsWithDelta(841.89, end($sizes)['width'], 1);
        $this->assertEqualsWithDelta(595.28, end($sizes)['height'], 1);
        if (getenv('ASETRA_PDF_QA_DIR')) {
            file_put_contents(getenv('ASETRA_PDF_QA_DIR').'/multi.pdf', $bytes);
        }

        $this->post(route('basts.cancel', $doc), ['reason' => 'Uji transaksi satu aset'])->assertRedirect();
        $this->post(route('basts.store'), array_replace($payload, ['number' => 'PRESET/003', 'asset_ids' => []]))->assertRedirect();
        $single = Bast::where('number', 'PRESET/003')->firstOrFail();
        $singleHtml = view('basts.pdf', ['bast' => $single])->render();
        $this->assertStringContainsString('data-layout="goods-row-1"', $singleHtml);
        $this->assertStringNotContainsString('data-layout="asset-appendix"', $singleHtml);
    }

    public function test_optional_appendix_notes_are_saved_for_handover_and_return_and_rendered_as_text(): void
    {
        extract($this->fixture());
        $this->actingAs($manager)->get(route('basts.create', $a))->assertOk()
            ->assertSee('Catatan lampiran (opsional)')->assertSee('name="appendix_notes"', false);
        $notes = "Perangkat diperiksa & diterima.\nAksesoris <lengkap>.";
        $this->post(route('basts.store'), [...$payload, 'appendix_notes' => $notes])->assertSessionHasNoErrors()->assertRedirect();
        $handover = Bast::sole();
        $this->assertSame($notes, $handover->snapshot['appendix_notes']);
        $this->get(route('basts.show', $handover))->assertOk()->assertSee('Perangkat diperiksa & diterima.');
        $html = view('basts.pdf-appendix-document', ['bast' => $handover, 'items' => $handover->assetsSnapshot()])->render();
        $this->assertStringContainsString("Perangkat diperiksa &amp; diterima.\nAksesoris &lt;lengkap&gt;.", $html);
        $this->assertStringNotContainsString('<div class="appendix-note-line">', $html);
        $pdf = BastPdf::make($handover)->output();
        $this->assertStringStartsWith('%PDF', $pdf);
        if (getenv('ASETRA_PDF_QA_DIR')) {
            file_put_contents(getenv('ASETRA_PDF_QA_DIR').'/notes.pdf', $pdf);
        }
        $this->post(route('basts.approve', $handover), ['confirmation' => 1])->assertRedirect();
        $this->post(route('basts.store'), [...$payload, 'type' => 'return', 'number' => 'BAP/CATATAN', 'occurred_at' => '2025-02-02', 'appendix_notes' => 'Dikembalikan lengkap.'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $return = Bast::where('number', 'BAP/CATATAN')->sole();
        $this->assertSame('Dikembalikan lengkap.', $return->snapshot['appendix_notes']);
        $this->assertStringContainsString('Dikembalikan lengkap.', view('basts.pdf-appendix-document', ['bast' => $return, 'items' => $return->assetsSnapshot()])->render());
    }

    public function test_appendix_notes_reject_unsupported_document_scope_or_size(): void
    {
        extract($this->fixture());
        $this->actingAs($manager);
        foreach ([
            [...$payload, 'asset_ids' => [], 'appendix_notes' => 'Catatan'],
            [...$payload, 'appendix_notes' => str_repeat('x', 1001)],
            [...$payload, 'appendix_notes' => str_repeat("Baris\n", 12).'Terakhir'],
        ] as $data) {
            $this->post(route('basts.store'), $data)->assertSessionHasErrors('appendix_notes');
        }
        $pdf = new \FPDF;
        $pdf->AddPage();
        $file = UploadedFile::fake()->createWithContent('draft.pdf', $pdf->Output('S'));
        $this->post(route('basts.store'), [...$payload, 'draft_source' => 'upload', 'draft_pdf' => $file, 'appendix_notes' => 'Catatan'])
            ->assertSessionHasErrors('appendix_notes');
        $this->assertDatabaseCount('basts', 0);
        $this->assertDatabaseCount('bast_evidence', 0);
        $this->assertFalse($a->fresh()->ever_bast);
    }

    public function test_manager_can_select_draft_on_pending_document_but_holder_and_completed_documents_cannot(): void
    {
        extract($this->fixture());
        $preset = BastPreset::factory()->multiple()->create();
        $returnPreset = BastPreset::factory()->forReturn()->multiple()->create();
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
        $bytes = $pdf->output();
        $this->assertStringStartsWith('%PDF', $bytes);
        $sizes = $this->pdfPageSizes($bytes);
        $this->assertGreaterThan(3, count($sizes));
        $this->assertGreaterThanOrEqual(2, count(array_filter($sizes, fn ($page) => $page['width'] > $page['height'])));
        if (getenv('ASETRA_PDF_QA_DIR')) {
            file_put_contents(getenv('ASETRA_PDF_QA_DIR').'/multi-large.pdf', $bytes);
        }
    }

    public function test_preview_pdf_uses_dummy_data_for_each_scope_without_creating_transactions(): void
    {
        extract($this->fixture());
        $single = BastPreset::factory()->create(['active' => false]);
        $multiple = BastPreset::factory()->forReturn()->multiple()->create();
        $url = route('admin.bast-presets.preview', ['handover', $single]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($manager)->get($url)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.bast-presets.preview', ['return', $single]))->assertNotFound();
        foreach ([$single, $multiple] as $preset) {
            $response = $this->get(route('admin.bast-presets.preview', [$preset->type, $preset]))
                ->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
            $sample = BastPresetPreview::sample($preset->type, $preset->asset_scope, $preset);
            $html = view('basts.pdf', ['bast' => $sample])->render();
            $this->assertStringContainsString('PREVIEW — BUKAN DOKUMEN RESMI', $html);
            if ($preset->asset_scope === 'multiple') {
                $this->assertStringContainsString('DEMO-002', $html);
                $this->assertStringContainsString('data-layout="asset-appendix"', $html);
            } else {
                $this->assertStringNotContainsString('data-layout="asset-appendix"', $html);
                $this->assertStringContainsString('DEMO-001', $html);
            }
        }

        $data = ['name' => 'Belum disimpan', 'asset_scope' => 'multiple', 'active' => true, 'content' => BastPresetText::defaults('handover')];
        $this->post(route('admin.bast-presets.preview-form', 'handover'), $data)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->put(route('admin.bast-presets.preview-form', 'handover'), $data)->assertOk();
        $this->get(route('admin.bast-presets.preview-standard', ['return', 'single']))->assertOk();
        $this->assertDatabaseCount('bast_presets', 6);
        $this->assertDatabaseCount('basts', 0);
        $this->assertFalse($a->fresh()->ever_bast);
    }

    public function test_scope_is_validated_for_creation_review_and_sample_preview(): void
    {
        extract($this->fixture());
        $single = BastPreset::factory()->create(['name' => 'Satu aset saja']);
        $multi = BastPreset::factory()->multiple()->create(['name' => 'Banyak aset saja']);
        $this->actingAs($admin)->get(route('admin.bast-presets.index', ['type' => 'handover', 'asset_scope' => 'single']))
            ->assertOk()->assertSee('Satu aset saja')->assertDontSee('Banyak aset saja');
        $this->post(route('admin.bast-presets.store', 'handover'), [
            'name' => 'Invalid', 'asset_scope' => 'all', 'active' => true, 'content' => BastPresetText::defaults('handover'),
        ])->assertSessionHasErrors('asset_scope');

        $this->actingAs($manager)->get(route('basts.create', $a))->assertOk()
            ->assertSee('data-asset-scope="single"', false)->assertSee('data-asset-scope="multiple"', false);
        $this->get(route('basts.preset.sample', [$a, 'asset_scope' => 'single', 'preset_id' => $single->id]))->assertOk();
        $this->get(route('basts.preset.sample', [$a, 'asset_scope' => 'multiple', 'preset_id' => $single->id]))->assertNotFound();
        $this->post(route('basts.store'), [...$payload, 'preset_id' => $single->id])->assertSessionHasErrors('preset_id');
        $this->post(route('basts.store'), [...$payload, 'asset_ids' => [], 'preset_id' => $multi->id])->assertSessionHasErrors('preset_id');
        $this->assertDatabaseCount('basts', 0);

        $this->post(route('basts.store'), [...$payload, 'preset_id' => $multi->id])->assertRedirect();
        $doc = Bast::sole();
        $this->assertSame('multiple', $doc->snapshot['draft_preset']['asset_scope']);
        $this->get(route('basts.show', $doc))->assertOk()->assertDontSee('Satu aset saja')->assertSee('Banyak aset saja');
        $this->put(route('basts.preset.update', $doc), ['preset_id' => $single->id])->assertSessionHasErrors('preset_id');
        $this->assertSame($multi->id, $doc->fresh()->snapshot['draft_preset']['id']);
    }

    public function test_migration_preserves_old_presets_in_both_categories(): void
    {
        $migration = require database_path('migrations/2026_12_11_094556_add_asset_scope_to_bast_presets.php');
        BastPreset::whereNotNull('default_key')->delete();
        $migration->down();
        $content = BastPresetText::defaults('return');
        $id = DB::table('bast_presets')->insertGetId([
            'type' => 'return', 'name' => 'Preset lama', 'active' => false, 'revision' => 4,
            'content' => json_encode($content), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();

        $original = BastPreset::findOrFail($id);
        $copy = BastPreset::where('asset_scope', 'multiple')->sole();
        $this->assertSame('single', $original->asset_scope);
        $this->assertSame($original->name, $copy->name);
        $this->assertSame($content, $original->content);
        $this->assertSame($content, $copy->content);
        $this->assertSame(4, $copy->revision);
        $this->assertFalse($copy->active);
    }

    public function test_four_system_presets_are_editable_and_snapshotted_by_type_and_count(): void
    {
        extract($this->fixture());
        $this->assertSame(4, BastPreset::whereNotNull('default_key')->count());
        $single = BastPreset::standard('handover', 'single');
        $multi = BastPreset::standard('handover', 'multiple');
        $data = [
            'name' => 'BAST bawaan revisi', 'asset_scope' => 'multiple', 'active' => true,
            'content' => array_replace($multi->content, ['title' => 'JUDUL DEFAULT BARU']),
        ];
        $url = route('admin.bast-presets.update', ['handover', $multi]);
        $this->actingAs($manager)->put($url, $data)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.bast-presets.index', 'handover'))->assertOk()->assertSee('Edit preset bawaan');
        $this->put($url, [...$data, 'active' => false])->assertSessionHasErrors('asset_scope');
        $this->put($url, [...$data, 'asset_scope' => 'single'])->assertSessionHasErrors('asset_scope');
        $this->put($url, $data)->assertRedirect();
        $this->assertSame(2, $multi->fresh()->revision);
        $this->assertSame(1, $single->fresh()->revision);
        $this->assertSame(1, BastPreset::standard('return', 'multiple')->revision);
        $this->actingAs($manager)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $this->assertSame('JUDUL DEFAULT BARU', $doc->snapshot['draft_preset']['content']['title']);
        $this->actingAs($admin)->put($url, [...$data, 'content' => array_replace($data['content'], ['title' => 'JUDUL REVISI KEDUA'])])->assertRedirect();
        $this->assertStringContainsString('JUDUL DEFAULT BARU', view('basts.pdf', ['bast' => $doc->fresh()])->render());
        $this->actingAs($manager)->put(route('basts.preset.update', $doc), ['preset_id' => ''])->assertRedirect();
        $this->assertSame('JUDUL REVISI KEDUA', $doc->fresh()->snapshot['draft_preset']['content']['title']);
    }

    private function wordFile(string $paragraphs, string $relationships = ''): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'asetra-word-');
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="r1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$paragraphs.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="907" w:right="1134" w:bottom="907" w:left="1134"/></w:sectPr></w:body></w:document>');
        if ($relationships) {
            $zip->addFromString('word/_rels/document.xml.rels', $relationships);
        }
        $zip->close();
        $bytes = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent('draft.docx', $bytes);
    }

    private function fakeWordConverter(): BastWordPdfConverter
    {
        return new class extends BastWordPdfConverter
        {
            public string $xml = '';

            protected function render(string $path, string $directory): string
            {
                $zip = new \ZipArchive;
                $zip->open($path);
                $this->xml = $zip->getFromName('word/document.xml');
                $zip->close();
                $pdf = new \FPDF;
                $pdf->AddPage();
                $pdf->SetFont('Arial', '', 12);
                $pdf->Cell(0, 10, 'Word generated draft');

                return $pdf->Output('S');
            }
        };
    }

    public function test_word_template_fills_split_runs_preserves_text_and_archives_pdf_with_appendix(): void
    {
        extract($this->fixture());
        $converter = $this->fakeWordConverter();
        $this->app->instance(BastWordPdfConverter::class, $converter);
        $template = $this->wordFile('<w:p><w:r><w:t>No. {no</w:t></w:r><w:r><w:t>mor} / {tanggal}</w:t></w:r></w:p><w:p><w:r><w:t>{pihak_penyerah} &amp; {pihak_penerima}</w:t></w:r></w:p><w:p><w:r><w:t>{daftar_aset}</w:t></w:r></w:p>');
        $sourceHash = hash_file('sha256', $template->getRealPath());

        $this->actingAs($manager)->post(route('basts.store'), [...$payload, 'draft_source' => 'upload', 'draft_pdf' => $template, 'appendix_notes' => "Cek & terima.\nSN <sesuai>."])
            ->assertSessionHasNoErrors()->assertRedirect();
        $doc = Bast::sole();
        $this->assertSame($sourceHash, $doc->snapshot['word_source_sha256']);
        $this->assertStringContainsString('No. PRESET/001', $converter->xml);
        $this->assertStringContainsString('Responsible &amp; Holder', $converter->xml);
        $this->assertStringContainsString('LAMPIRAN BERITA ACARA SERAH TERIMA BARANG', $converter->xml);
        $this->assertStringContainsString('Nomor: PRESET/001', $converter->xml);
        $this->assertStringContainsString('Tanggal: 01-02-2025', $converter->xml);
        $this->assertStringNotContainsString('    |    Tanggal:', $converter->xml);
        $this->assertStringContainsString('w:val="right"', $converter->xml);
        $this->assertStringNotContainsString('Unit kerja pemilik:', $converter->xml);
        $this->assertStringNotContainsString('Unit kerja pengguna:', $converter->xml);
        $this->assertStringNotContainsString('Total:', $converter->xml);
        $this->assertStringNotContainsString('BARANG INVENTARIS UNIT PRESET', $converter->xml);
        $this->assertStringContainsString('w:orient="landscape"', $converter->xml);
        $this->assertStringContainsString('w:val="nextPage"', $converter->xml);
        $this->assertStringContainsString('Nomor Seri (SN)', $converter->xml);
        $this->assertStringContainsString('PIHAK PENYERAH', $converter->xml);
        $this->assertStringContainsString('Catatan pemeriksaan', $converter->xml);
        $this->assertStringContainsString('Cek &amp; terima.', $converter->xml);
        $this->assertStringContainsString('SN &lt;sesuai&gt;.', $converter->xml);
        $this->assertStringContainsString('PRESET-A', $converter->xml);
        $this->assertStringContainsString('PRESET-B', $converter->xml);
        $this->assertStringNotContainsString('{daftar_aset}', $converter->xml);
        $this->assertStringNotContainsString('{tanggal}', $converter->xml);
        $this->assertSame('application/pdf', $doc->draftDocument()->firstOrFail()->mime);
        $this->get(route('basts.pdf', $doc))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_word_validation_rejects_missing_unknown_external_and_wrong_asset_placeholders_without_mutating_assets(): void
    {
        extract($this->fixture());
        $paragraph = fn ($text) => '<w:p><w:r><w:t>'.$text.'</w:t></w:r></w:p>';
        $core = $paragraph('{nomor} {tanggal}');
        $files = [
            $this->wordFile($core),
            $this->wordFile($core.$paragraph('{id_aset}')),
            $this->wordFile($core.$paragraph('{salah}').$paragraph('{daftar_aset}')),
            $this->wordFile($core.$paragraph('{daftar_aset}').$paragraph('Tanda tangan')),
            $this->wordFile($core.$paragraph('{daftar_aset}'), '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="r2" TargetMode="External" Target="https://example.test" Type="link"/></Relationships>'),
        ];
        $this->actingAs($manager);
        foreach ($files as $file) {
            $this->post(route('basts.store'), [...$payload, 'draft_source' => 'upload', 'draft_pdf' => $file])
                ->assertSessionHasErrors('draft_pdf');
        }
        $this->assertDatabaseCount('basts', 0);
        $this->assertDatabaseCount('bast_evidence', 0);
        $this->assertFalse($a->fresh()->ever_bast);
        $this->assertFalse($b->fresh()->ever_bast);
    }

    public function test_oversized_word_xml_is_rejected_before_conversion(): void
    {
        extract($this->fixture());
        $converter = $this->fakeWordConverter();
        $this->app->instance(BastWordPdfConverter::class, $converter);
        $file = $this->wordFile('<w:p><w:r><w:t>{nomor} {tanggal}'.str_repeat('x', 2 * 1024 * 1024).'</w:t></w:r></w:p><w:p><w:r><w:t>{daftar_aset}</w:t></w:r></w:p>');
        $this->actingAs($manager)->post(route('basts.store'), [...$payload, 'draft_source' => 'upload', 'draft_pdf' => $file])
            ->assertSessionHasErrors(['draft_pdf' => 'Isi Word terlalu besar atau kompleks. Coba sederhanakan dokumen, lalu unggah lagi.']);
        $this->assertSame('', $converter->xml);
        $this->assertDatabaseCount('basts', 0);
        $this->assertDatabaseCount('bast_evidence', 0);
        $this->assertFalse($a->fresh()->ever_bast);
        $this->assertFalse($b->fresh()->ever_bast);
    }

    public function test_valid_single_word_template_fails_safely_when_converter_unavailable(): void
    {
        extract($this->fixture());
        config(['asetra.soffice' => '/nonexistent/asetra-soffice']);
        $file = $this->wordFile('<w:p><w:r><w:t>{nomor} {tanggal} {id_aset}</w:t></w:r></w:p>');
        $this->actingAs($manager)->post(route('basts.store'), [...$payload, 'asset_ids' => [], 'draft_source' => 'upload', 'draft_pdf' => $file])
            ->assertSessionHasErrors('draft_pdf');
        $this->assertDatabaseCount('basts', 0);
        $this->assertFalse($a->fresh()->ever_bast);
    }

    public function test_single_bap_word_uses_return_parties_and_single_asset_fields(): void
    {
        extract($this->fixture());
        $this->actingAs($manager)->post(route('basts.store'), [...$payload, 'asset_ids' => []])->assertRedirect();
        $handover = Bast::sole();
        $this->post(route('basts.approve', $handover), ['confirmation' => 1])->assertRedirect();
        $converter = $this->fakeWordConverter();
        $this->app->instance(BastWordPdfConverter::class, $converter);
        $file = $this->wordFile('<w:p><w:r><w:t>{jenis_dokumen} | {nomor} | {tanggal}</w:t></w:r></w:p><w:p><w:r><w:t>{pihak_penyerah} kepada {pihak_penerima}</w:t></w:r></w:p><w:p><w:r><w:t>{id_aset} | {nama_aset} | {tahun_perolehan}</w:t></w:r></w:p>');
        $this->post(route('basts.store'), [...$payload, 'type' => 'return', 'number' => 'BAP/001', 'asset_ids' => [], 'occurred_at' => '2025-02-02', 'draft_source' => 'upload', 'draft_pdf' => $file])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertStringContainsString('BERITA ACARA PENGEMBALIAN (BAP)', $converter->xml);
        $this->assertStringContainsString('Holder kepada Responsible', $converter->xml);
        $this->assertStringContainsString('PRESET-A | Barang PRESET-A | 2025', $converter->xml);
        $this->assertStringNotContainsString('LAMPIRAN BERITA ACARA', $converter->xml);
        $this->assertDatabaseCount('bast_evidence', 1);
    }

    private function pdfPageSizes(string $bytes): array
    {
        $pdf = new Fpdi('P', 'pt');
        $count = $pdf->setSourceFile(StreamReader::createByString($bytes));
        $sizes = [];
        for ($i = 1; $i <= $count; $i++) {
            $sizes[] = $pdf->getTemplateSize($pdf->importPage($i));
        }

        return $sizes;
    }

    public function test_numbered_preset_clauses_and_subclauses_are_indented_but_prose_is_not(): void
    {
        extract($this->fixture());
        $preset = BastPreset::factory()->multiple()->create([
            'content' => array_replace(BastPresetText::defaults('handover'), [
                'terms' => '1. Poin utama
a. Subpoin
1.1. Subpoin numerik
• Bullet
Paragraf biasa',
            ]),
        ]);
        $this->actingAs($manager)->post(route('basts.store'), [...$payload, 'preset_id' => $preset->id])->assertRedirect();
        $html = view('basts.pdf', ['bast' => Bast::sole()])->render();
        $this->assertStringContainsString('<p class="loan-clause">1. Poin utama</p>', $html);
        $this->assertStringContainsString('<p class="loan-subclause">a. Subpoin</p>', $html);
        $this->assertStringContainsString('<p class="loan-subclause">1.1. Subpoin numerik</p>', $html);
        $this->assertStringContainsString('<p class="loan-clause">• Bullet</p>', $html);
        $this->assertStringContainsString('<p class="">Paragraf biasa</p>', $html);
    }

    public function test_asset_picker_renders_scrollable_rows_and_search_without_limiting_selection(): void
    {
        extract($this->fixture());
        for ($i = 1; $i <= 7; $i++) {
            $item = $a->replicate();
            $item->uuid = (string) Str::uuid();
            $item->inventory_id = 'SCROLL-'.$i;
            $item->name = 'Perangkat jaringan dengan nama panjang untuk menguji responsivitas daftar aset '.$i;
            $item->save();
        }
        $html = $this->actingAs($manager)->get(route('basts.create', $a))->assertOk()
            ->assertSee('Maksimal 5 pilihan terlihat sekaligus')->assertSee('SCROLL-7')->getContent();
        $this->assertSame(8, substr_count($html, 'data-bast-asset-row'));
        if (getenv('ASETRA_PDF_QA_DIR')) {
            file_put_contents(getenv('ASETRA_PDF_QA_DIR').'/asset-picker.html', $html);
        }
    }

    public function test_actual_word_conversion_preserves_portrait_and_landscape_when_configured(): void
    {
        $configured = getenv('ASETRA_TEST_SOFFICE');
        if (! $configured) {
            $this->markTestSkipped('Konversi LibreOffice adalah pengujian opsional; atur ASETRA_TEST_SOFFICE untuk menjalankannya.');
        }
        $binary = is_file($configured) && is_executable($configured)
            ? realpath($configured)
            : (new ExecutableFinder)->find($configured);
        if (! $binary) {
            $this->fail('ASETRA_TEST_SOFFICE tidak ditemukan. Periksa executable LibreOffice.');
        }
        config(['asetra.soffice' => $binary]);
        extract($this->fixture());
        $file = $this->wordFile('<w:p><w:r><w:t>{nomor} {tanggal}</w:t></w:r></w:p><w:p><w:r><w:t>{pihak_penyerah} kepada {pihak_penerima}</w:t></w:r></w:p><w:p><w:r><w:t>{daftar_aset}</w:t></w:r></w:p>');
        $this->actingAs($manager)->post(route('basts.store'), [...$payload, 'draft_source' => 'upload', 'draft_pdf' => $file, 'appendix_notes' => "Catatan Word aktual.\nBaris kedua catatan."])
            ->assertSessionHasNoErrors()->assertRedirect();
        $bytes = BastDocuments::verifiedContent(Bast::sole()->draftDocument()->firstOrFail());
        $sizes = $this->pdfPageSizes($bytes);
        $this->assertGreaterThanOrEqual(2, count($sizes));
        $this->assertGreaterThan($sizes[0]['width'], $sizes[0]['height']);
        $this->assertGreaterThan(end($sizes)['height'], end($sizes)['width']);
        if (getenv('ASETRA_PDF_QA_DIR')) {
            file_put_contents(getenv('ASETRA_PDF_QA_DIR').'/word-multi.pdf', $bytes);
        }
    }
    public function test_multi_asset_photo_appendix_uses_immutable_snapshot_for_bast_and_bap(): void
    {
        extract($this->fixture());
        $jpeg = file_get_contents(resource_path('demo/asset-photo-laptop.jpg'));
        \Illuminate\Support\Facades\DB::transaction(fn () => \App\Services\AssetPhotos::replace($a, [], [$jpeg]));
        $id = $a->fresh()->photo_ids[0];
        $this->actingAs($manager)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $this->assertSame([$id], $doc->assetsSnapshot()[0]['photo_ids']);
        $this->get(route('basts.show', $doc))->assertOk()
            ->assertSee('1 foto lampiran')->assertSee('0 foto lampiran');
        $this->assertTrue(\App\Services\BastPhotoAppendix::hasPhotos($doc));
        $without = clone $doc;
        $snapshot = $without->snapshot;
        $snapshot['assets'][0]['photo_ids'] = [];
        $without->snapshot = $snapshot;
        $base = $this->pdfPageSizes(BastPdf::make($without)->output());
        $with = $this->pdfPageSizes(BastPdf::make($doc)->output());
        $this->assertCount(count($base) + 1, $with);
        $last = end($with);
        $this->assertGreaterThan($last['height'], $last['width']);
        $this->post(route('basts.approve', $doc), ['confirmation' => 1])->assertRedirect();
        $fresh = $a->fresh();
        DB::transaction(fn () => \App\Services\AssetPhotos::replace($fresh, [$id], [file_get_contents(resource_path('demo/asset-photo-router.jpg'))]));
        $this->assertSame([$id], $doc->fresh()->assetsSnapshot()[0]['photo_ids']);
        $this->assertSame($jpeg, \App\Services\AssetPhotos::bytes($a->uuid, $id));
        $this->post(route('basts.store'), array_replace($payload, [
            'number' => 'PRESET/PHOTO-RETURN', 'type' => 'return', 'occurred_at' => '2025-02-02',
        ]))->assertRedirect();
        $ret = Bast::where('type', 'return')->sole();
        $this->assertSame($a->fresh()->photo_ids, $ret->assetsSnapshot()[0]['photo_ids']);
        $this->assertTrue(\App\Services\BastPhotoAppendix::hasPhotos($ret));
        $this->get(route('basts.pdf', $ret))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $original = new Fpdi;
        $original->AddPage();
        $original->SetFont('Arial', '', 12);
        $original->Cell(0, 10, 'Draf contoh');
        $bytes = $original->Output('S');
        $derived = \App\Services\BastUploadedFooter::render($ret, $bytes);
        $this->assertCount(2, $this->pdfPageSizes($derived));
        $this->assertSame(25600, BastDocuments::signedMaxKb($ret));
    }

    public function test_photo_appendix_selects_only_primary_photo_and_normalizes_proportion(): void
    {
        extract($this->fixture());
        $ids = ['primary', 'second', 'third'];
        $this->assertSame('primary', \App\Services\BastPhotoAppendix::primaryPhotoId(['photo_ids' => $ids]));
        $this->assertNull(\App\Services\BastPhotoAppendix::primaryPhotoId([]));
        foreach ([[600, 1000], [1000, 600], [600, 600]] as [$w, $h]) {
            $source = imagecreatetruecolor($w, $h);
            imagefill($source, 0, 0, imagecolorallocate($source, 30, 100, 150));
            ob_start();
            imagejpeg($source);
            $bytes = ob_get_clean();
            $normalized = \App\Services\BastPhotoAppendix::fitPhoto($bytes);
            $size = getimagesizefromstring($normalized);
            $this->assertSame(810, $size[0]);
            $this->assertSame(540, $size[1]);
            $decoded = imagecreatefromstring($normalized);
            $center = imagecolorat($decoded, 405, 270);
            $this->assertLessThan(200, ($center >> 16) & 255);
            // Letterboxing keeps the unused margin white, not stretched.
            $corner = imagecolorat($decoded, 0, 0);
            $this->assertGreaterThan(245, ($corner >> 16) & 255);
        }
        $jpeg = file_get_contents(resource_path('demo/asset-photo-laptop.jpg'));
        DB::transaction(fn () => \App\Services\AssetPhotos::replace($a, [], [$jpeg, $jpeg, $jpeg]));
        $this->actingAs($manager)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $this->assertCount(3, $doc->assetsSnapshot()[0]['photo_ids']);
        $this->get(route('basts.show', $doc))->assertOk()->assertSee('1 foto lampiran')->assertDontSee('3 foto lampiran');
        // Render only the photo appendix and count its JPEG image objects.
        $pdf = new Fpdi('L', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        \App\Services\BastPhotoAppendix::appendTo($pdf, $doc);
        $bytes = $pdf->Output('S');
        $this->assertSame(1, preg_match_all('~/Subtype\s*/Image\b~', $bytes));
        $this->assertCount(1, $this->pdfPageSizes($bytes));
    }

    public function test_single_asset_bast_and_bap_append_only_primary_photo(): void
    {
        extract($this->fixture());
        $payload['asset_ids'] = [];
        $jpeg = file_get_contents(resource_path('demo/asset-photo-laptop.jpg'));
        DB::transaction(fn () => \App\Services\AssetPhotos::replace($a, [], [$jpeg, $jpeg, $jpeg]));
        $this->actingAs($manager)->post(route('basts.store'), $payload)->assertRedirect();
        $doc = Bast::sole();
        $this->assertCount(1, $doc->assetsSnapshot());
        $this->assertCount(3, $doc->assetsSnapshot()[0]['photo_ids']);
        $this->get(route('basts.show', $doc))->assertOk()->assertSee('1 foto lampiran');
        $this->post(route('basts.approve', $doc), ['confirmation' => 1])->assertRedirect();
        $this->post(route('basts.store'), array_replace($payload, [
            'number' => 'PRESET/SINGLE-RETURN', 'type' => 'return', 'occurred_at' => '2025-02-02',
        ]))->assertRedirect();
        $ret = Bast::where('type', 'return')->sole();
        foreach ([$doc->fresh(), $ret] as $bast) {
            $this->assertTrue(\App\Services\BastPhotoAppendix::hasPhotos($bast));
            $without = clone $bast;
            $snapshot = $without->snapshot;
            $snapshot['asset']['photo_ids'] = [];
            if (isset($snapshot['assets'])) {
                $snapshot['assets'][0]['photo_ids'] = [];
            }
            $without->snapshot = $snapshot;
            $this->assertFalse(\App\Services\BastPhotoAppendix::hasPhotos($without));
            $base = $this->pdfPageSizes(BastPdf::make($without)->output());
            $pages = $this->pdfPageSizes(BastPdf::make($bast)->output());
            $this->assertCount(count($base) + 1, $pages);
            $last = end($pages);
            $this->assertGreaterThan($last['height'], $last['width']);
            $this->assertStringNotContainsString('data-layout="asset-appendix"', view('basts.pdf', ['bast' => $bast])->render());
            $gallery = new Fpdi('L', 'mm', 'A4');
            $gallery->SetAutoPageBreak(false);
            \App\Services\BastPhotoAppendix::appendTo($gallery, $bast);
            $this->assertSame(1, preg_match_all('~/Subtype\s*/Image\b~', $gallery->Output('S')));
            $original = new Fpdi;
            $original->AddPage();
            $original->SetFont('Arial', '', 12);
            $original->Cell(0, 10, 'Draf contoh');
            $this->assertCount(2, $this->pdfPageSizes(\App\Services\BastUploadedFooter::render($bast, $original->Output('S'))));
            $this->assertSame(25600, BastDocuments::signedMaxKb($bast));
        }
        foreach (['handover', 'return'] as $type) {
            $this->assertTrue(\App\Services\BastPhotoAppendix::hasPhotos(BastPresetPreview::sample($type, 'single')));
        }
    }

}
