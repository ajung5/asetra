<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IconsAndBastPreviewTest extends TestCase
{
    use RefreshDatabase;

    /** Create only the records needed by these tests, in SQLite :memory:. */
    private function previewFixture(): array
    {
        $opd = Opd::create(['name' => 'OPD Pengujian', 'address' => 'Alamat pengujian']);
        $otherOpd = Opd::create(['name' => 'OPD Pengujian Lain', 'address' => 'Alamat pengujian lain']);
        $person = function (Opd $department, string $function, string $email, string $nip): User {
            return User::create([
                'name' => 'Fixture '.$function,
                'email' => $email,
                'password' => 'TestingPassword123',
                'role' => 'user',
                'functions' => [$function],
                'opd_id' => $department->id,
                'nip' => $nip,
                'position' => match ($function) {
                    'manager' => 'Pengelola Aset',
                    'holder' => 'Pengguna Aset',
                    'responsible' => 'Penanggung Jawab Aset',
                },
                'active' => true,
            ]);
        };
        $manager = $person($opd, 'manager', 'preview-manager@example.test', 'TEST-001');
        $holder = $person($opd, 'holder', 'preview-holder@example.test', 'TEST-002');
        $responsible = $person($opd, 'responsible', 'preview-responsible@example.test', 'TEST-003');
        $outsider = $person($otherOpd, 'manager', 'preview-outsider@example.test', 'TEST-004');

        $asset = Asset::create([
            'uuid' => (string) Str::uuid(),
            'inventory_id' => 'TEST-PREVIEW-001',
            'code' => 'TEST-CODE-001',
            'name' => 'Laptop Pengujian',
            'category' => 'Elektronik',
            'brand' => 'Fixture',
            'serial' => 'TEST-PREVIEW-SN-001',
            'imei' => 'TEST-IMEI-001',
            'acquired_at' => '2025-01-01',
            'price' => 1000000,
            'condition' => 'Baik',
            'location' => 'Ruang Pengujian',
            'opd_id' => $opd->id,
        ]);
        Asset::create([
            'uuid' => (string) Str::uuid(),
            'inventory_id' => 'TEST-PREVIEW-002',
            'code' => 'TEST-CODE-002',
            'name' => 'Printer Pengujian',
            'category' => 'Elektronik',
            'brand' => 'Fixture',
            'serial' => 'TEST-PREVIEW-SN-002',
            'acquired_at' => '2025-01-01',
            'price' => 1000000,
            'condition' => 'Baik',
            'location' => 'Ruang Pengujian',
            'opd_id' => $opd->id,
        ]);

        $workflow = app(BastWorkflow::class);
        $bast = $workflow->create($manager, [
            'number' => 'TEST/BAST/PREVIEW/001',
            'type' => 'handover',
            'occurred_at' => '2025-02-01',
            'asset_id' => $asset->id,
            'manager_id' => $manager->id,
            'user_id' => $holder->id,
            'responsible_id' => $responsible->id,
        ]);
        foreach ([$holder, $responsible] as $signer) {
            $workflow->approve($signer, $bast);
        }

        return [$asset, $manager, $bast->fresh(), $outsider];
    }

    public function test_icons_render_as_local_svg_in_layout_login_and_assets(): void
    {
        [$asset, $manager] = $this->previewFixture();
        $this->get('/login')->assertOk()->assertSee('data-icon="box"', false)->assertSee('favicon.svg');
        $this->actingAs($manager)->get(route('assets.index'))->assertOk()
            ->assertSee('data-icon="grid"', false)
            ->assertSee('data-icon="laptop"', false)
            ->assertSee('data-icon="printer"', false)
            ->assertSee('data-icon="logout"', false);
        $this->get(route('assets.show', $asset))->assertOk()->assertSee('data-icon="laptop"', false);
    }

    public function test_preview_is_html_and_pdf_is_inline_until_explicit_download(): void
    {
        [, $manager, $bast] = $this->previewFixture();
        $this->actingAs($manager)->get(route('basts.show', $bast))->assertOk()
            ->assertSee(route('basts.preview', $bast))->assertSee('Preview BAST')->assertDontSee('Unduh PDF');
        $preview = $this->get(route('basts.preview', $bast))->assertOk()
            ->assertSee('Download PDF')->assertSee('<iframe', false)
            ->assertSee(route('basts.pdf', $bast))
            ->assertSee(route('basts.pdf', ['bast' => $bast, 'download' => 1]));
        $this->assertStringContainsString('text/html', $preview->headers->get('Content-Type'));
        $this->assertFalse($preview->headers->has('Content-Disposition'));
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));
        $inline = $this->get(route('basts.pdf', $bast))->assertOk();
        $this->assertStringStartsWith('inline;', $inline->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $inline->getContent());
        $download = $this->get(route('basts.pdf', ['bast' => $bast, 'download' => 1]))->assertOk();
        $this->assertStringStartsWith('attachment;', $download->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $download->getContent());
    }

    public function test_bast_list_and_detail_show_asset_identifiers_and_snapshot_units(): void
    {
        [$asset, $manager, $bast] = $this->previewFixture();

        $this->actingAs($manager)->get(route('basts.index'))->assertOk()
            ->assertSee('ID Aset / IMEI')
            ->assertSee('TEST-PREVIEW-001')
            ->assertSee('TEST-IMEI-001');

        $this->get(route('basts.show', $bast))->assertOk()
            ->assertSee($asset->name)
            ->assertSee('ID aset')
            ->assertSee('TEST-PREVIEW-001')
            ->assertSee('TEST-IMEI-001')
            ->assertSee('Unit Kerja pemilik')
            ->assertSee('OPD Pengujian')
            ->assertSee('Unit Kerja pengguna');
    }

    public function test_preview_inline_and_download_keep_authentication_and_opd_scope(): void
    {
        [, , $bast, $outsider] = $this->previewFixture();
        $urls = [route('basts.preview', $bast), route('basts.pdf', $bast), route('basts.pdf', ['bast' => $bast, 'download' => 1])];
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->actingAs($outsider);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
    }
}
