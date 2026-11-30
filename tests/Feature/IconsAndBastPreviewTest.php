<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\User;
use Database\Seeders\DemoInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IconsAndBastPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_icons_render_as_local_svg_in_layout_login_and_assets(): void
    {
        $this->seed(DemoInventorySeeder::class);
        $this->get('/login')->assertOk()->assertSee('data-icon="box"', false)->assertSee('favicon.svg');
        $manager = User::where('email', 'pengelola01.diskominfo@asetra.example.test')->firstOrFail();
        $this->actingAs($manager)->get(route('assets.index'))->assertOk()
            ->assertSee('data-icon="grid"', false)
            ->assertSee('data-icon="laptop"', false)
            ->assertSee('data-icon="printer"', false)
            ->assertSee('data-icon="logout"', false);
        $asset = Asset::where('inventory_id', 'DEMO-DISKOMINFO-001')->firstOrFail();
        $this->get(route('assets.show', $asset))->assertOk()->assertSee('data-icon="laptop"', false);
    }

    public function test_preview_is_html_and_pdf_is_inline_until_explicit_download(): void
    {
        $this->seed(DemoInventorySeeder::class);
        $bast = Bast::firstOrFail();
        $manager = User::findOrFail($bast->manager_id);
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

    public function test_preview_inline_and_download_keep_authentication_and_opd_scope(): void
    {
        $this->seed(DemoInventorySeeder::class);
        $bast = Bast::whereHas('asset', fn ($q) => $q->where('inventory_id', 'DEMO-DISKOMINFO-001'))->firstOrFail();
        $urls = [route('basts.preview', $bast), route('basts.pdf', $bast), route('basts.pdf', ['bast' => $bast, 'download' => 1])];
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $outsider = User::where('email', 'pengelola01.bapenda@asetra.example.test')->firstOrFail();
        $this->actingAs($outsider);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
    }
}
