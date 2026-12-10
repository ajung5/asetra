<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DarkUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_changed_blade_templates_compile_to_valid_php(): void
    {
        $compiler = app('blade.compiler');
        foreach ([
            'layout',
            'auth.login',
            'assets.modal',
            'assets.index',
            'assets.status',
            'basts.index',
            'basts.report',
            'assets.dashboard',
            'assets.overview',
            'assets.filters',
            'assets.detail',
            'assets.form',
            'basts.show',
            'auth.profile',
            'shared.transaction-chart',
            'shared.donut',
            'admin.pagination',
        ] as $name) {
            $path = resource_path('views/'.str_replace('.', '/', $name).'.blade.php');
            $compiled = $compiler->compileString(file_get_contents($path));
            $temporary = tempnam(sys_get_temp_dir(), 'asetra-blade-');
            $this->assertNotFalse($temporary);
            try {
                $this->assertNotFalse(file_put_contents($temporary, $compiled));
                $process = new \Symfony\Component\Process\Process([PHP_BINARY, '-l', $temporary]);
                $process->run();
                $this->assertTrue($process->isSuccessful(), $name.': '.$process->getOutput().$process->getErrorOutput());
            } finally {
                unlink($temporary);
            }
        }
    }

    public function test_shared_transaction_chart_renders_single_and_double_series_with_zero_counts(): void
    {
        $rows = [['label' => '01/2026', 'count' => 0, 'handover' => 0, 'return' => 0],
            ['label' => '02/2026', 'count' => 3, 'handover' => 3, 'return' => 2]];
        $one = [['key' => 'count', 'label' => 'Serah terima', 'color' => 'purple']];
        $two = [['key' => 'handover', 'label' => 'Serah terima', 'color' => 'purple'],
            ['key' => 'return', 'label' => 'Pengembalian', 'color' => 'green']];
        foreach ([$one, $two] as $series) {
            $html = view('shared.transaction-chart', ['chartRows' => $rows, 'chartPeak' => 3, 'chartSeries' => $series])->render();
            $this->assertSame(count($rows) * count($series), substr_count($html, '<rect class='));
            $this->assertStringContainsString('01/2026 · Serah terima: 0', $html);
            $this->assertStringContainsString('02/2026 · Serah terima: 3', $html);
            $this->assertStringNotContainsString('@endforeach', $html);
            $this->assertStringNotContainsString('@php', $html);
            if (count($series) === 2) {
                $this->assertStringContainsString('02/2026 · Pengembalian: 2', $html);
            }
        }
        $empty = view('shared.transaction-chart', ['chartRows' => [], 'chartPeak' => 0, 'chartSeries' => $one])->render();
        $this->assertStringContainsString('data-dashboard-chart', $empty);
        $this->assertStringNotContainsString('<rect class=', $empty);
    }

    public function test_login_preserves_both_captcha_modes_and_credentials(): void
    {
        config(['asetra.captcha' => 'math']);
        $this->get('/login')->assertOk()
            ->assertSee('login-brand-panel', false)->assertSee('login-form-panel', false)
            ->assertSee('class="login-desktop-welcome">Selamat datang.</span>', false)
            ->assertSee('class="login-mobile-welcome">Selamat datang di</span>', false)
            ->assertSee('MANAJEMEN ASET UNIT KERJA')
            ->assertSee('PEMERINTAH DAERAH')->assertSee('KABUPATEN SUBANG')->assertSee('images/subang.png')
            ->assertSee('name="email"', false)->assertSee('name="password"', false)
            ->assertSee('name="captcha"', false)->assertSee('name="_token"', false)
            ->assertDontSee('class="cf-turnstile"', false);
        config(['asetra.captcha' => 'turnstile', 'asetra.turnstile_site' => 'test-public-site-key']);
        $this->get('/login')->assertOk()->assertSee('challenges.cloudflare.com/turnstile/v0/api.js')
            ->assertSee('data-sitekey="test-public-site-key"', false)->assertSee('data-theme="dark"', false)
            ->assertSee('class="cf-turnstile"', false)->assertDontSee('name="captcha"', false);
    }

    private function fixture(): array
    {
        $owner = Opd::create(['name' => 'OPD A', 'address' => 'Alamat A']);
        $other = Opd::create(['name' => 'OPD B', 'address' => 'Alamat B']);
        $makeUser = static fn ($opd, $name, $functions, $role = 'user') => User::create([
            'name' => $name, 'email' => strtolower($name).'@example.test', 'password' => 'TestingPassword123',
            'opd_id' => $opd->id, 'functions' => $functions, 'role' => $role, 'active' => true, 'position' => 'Jabatan',
        ]);
        $manager = $makeUser($owner, 'ManagerA', ['manager']);
        $holder = $makeUser($owner, 'HolderA', ['holder']);
        $responsible = $makeUser($owner, 'ResponsibleA', ['responsible']);
        $outsider = $makeUser($other, 'ManagerB', ['manager']);
        $holderB = $makeUser($other, 'HolderB', ['holder']);
        $responsibleB = $makeUser($other, 'ResponsibleB', ['responsible']);
        $admin = $makeUser($owner, 'Admin', [], 'admin');
        $makeAsset = static fn ($opd, $id, $name, $extra = []) => Asset::create(array_replace([
            'uuid' => (string) Str::uuid(), 'inventory_id' => $id, 'name' => $name, 'code' => 'K',
            'category' => 'Komunikasi', 'brand' => 'Test', 'acquired_at' => now()->subYears(2)->toDateString(),
            'price' => 1000, 'condition' => 'Baik', 'location' => 'Ruang', 'opd_id' => $opd->id, 'unit' => 'Unit',
        ], $extra));
        $available = $makeAsset($owner, 'DUI-A1', 'Radio A');
        $used = $makeAsset($owner, 'DUI-A2', 'Router A', ['holder_id' => $holder->id]);
        $archived = $makeAsset($owner, 'DUI-A3', 'Monitor A', ['archived' => true, 'lifecycle_state' => 'archived']);
        $foreign = $makeAsset($other, 'DUI-B1', 'Radio B');
        // Synthetic read-only report records; workflow mutations are covered by the existing suites.
        $makeBast = static fn ($asset, $opd, $m, $u, $r, $number, $type, $status) => Bast::create([
            'uuid' => (string) Str::uuid(), 'asset_id' => $asset->id, 'number' => $number, 'type' => $type,
            'status' => $status, 'occurred_at' => now()->toDateString(), 'manager_id' => $m->id,
            'user_id' => $u->id, 'responsible_id' => $r->id, 'approvals' => [],
            'snapshot' => ['approval_scheme' => 'two_party', 'asset' => $asset->toArray(), 'opd' => $opd->toArray(), 'holder_opd' => $opd->toArray()],
        ]);
        $makeBast($used, $owner, $manager, $holder, $responsible, 'DUI-A-HANDOVER', 'handover', 'completed');
        $makeBast($available, $owner, $manager, $holder, $responsible, 'DUI-A-RETURN', 'return', 'completed');
        $makeBast($available, $owner, $manager, $holder, $responsible, 'DUI-A-PENDING', 'handover', 'pending');
        $makeBast($foreign, $other, $outsider, $holderB, $responsibleB, 'DUI-B-PRIVATE', 'handover', 'completed');
        return compact('manager', 'admin', 'available', 'foreign');
    }

    public function test_dashboard_uses_scoped_real_data_and_dark_modal(): void
    {
        extract($this->fixture());
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('assets.index'))->assertRedirect(route('login'));
        $response = $this->actingAs($manager)->get(route('dashboard'))->assertOk()
            ->assertSee('asetra-dark.css')->assertSee('data-dashboard-chart', false)
            ->assertSee('class="dark-stats asset-dashboard-stats"', false)
            ->assertSee('class="asset-stat-currency">Rp.</span>', false)
            ->assertSee('class="asset-stat-amount" data-kpi-fit', false)
            ->assertSee('data-kpi-fit-text>2.000</span>', false)
            ->assertSee('asset-kpi-fit.js')
            ->assertSee('aria-controls="asetra-nav-workspace"', false)
            ->assertSee('aria-controls="asetra-nav-account"', false)
            ->assertDontSee('aria-controls="asetra-nav-master"', false)
            ->assertSee('asset-kpi-main', false)
            ->assertSee('title="Rp. 2.000"', false)
            ->assertSee('Komposisi aset aktif')->assertSee('aria-current="page"', false)
            ->assertDontSee('DUI-B1')->assertDontSee('asset-label-form', false);
        $response->assertViewHas('total', 2)->assertViewHas('inactiveTotal', 1)
            ->assertViewHas('dashboard', function ($data) {
                return $data['available'] === 1 && $data['used'] === 1 && count($data['months']) === 12
                    && array_sum(array_column($data['months'], 'handover')) === 1
                    && array_sum(array_column($data['months'], 'return')) === 1;
            });
        $list = $this->get(route('assets.index'))->assertOk()
            ->assertSee('asset-label-form', false)->assertSee('DUI-A1')
            ->assertDontSee('DUI-B1')->assertDontSee('data-dashboard-chart', false)
            ->assertDontSee('asset-dashboard-stats', false);
        $response->assertViewIs('assets.overview');
        $list->assertViewIs('assets.index');
        foreach ([$response, $list] as $i => $page) {
            $dom = new \DOMDocument();
            $this->assertTrue($dom->loadHTML('<?xml encoding="UTF-8">'.$page->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $links = (new \DOMXPath($dom))->query('//nav[@aria-label="Navigasi utama"]//a[@aria-current="page"]');
            $this->assertSame(1, $links->length);
            $this->assertSame(route($i === 0 ? 'dashboard' : 'assets.index'), $links->item(0)->getAttribute('href'));
            $xpath = new \DOMXPath($dom);
            $firstMenu = $xpath->query('//nav[@aria-label="Navigasi utama"]/*[1]');
            $this->assertSame(1, $firstMenu->length);
            $this->assertSame('a', $firstMenu->item(0)->nodeName);
            $this->assertSame(route('dashboard'), $firstMenu->item(0)->getAttribute('href'));
            $workspaceLinks = $xpath->query('//*[@id="asetra-nav-workspace"]//a');
            foreach ($workspaceLinks as $link) {
                $this->assertNotSame(route('dashboard'), $link->getAttribute('href'));
            }
        }
        $this->get(route('assets.show', ['asset' => $available, 'modal' => 1]))->assertOk()->assertSee('asetra-dark.css');
        $this->get(route('assets.show', ['asset' => $foreign, 'modal' => 1]))->assertForbidden();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('aria-controls="asetra-nav-master"', false)->assertViewHas('dashboard', fn ($data) => array_sum(array_column($data['months'], 'handover')) === 2);
    }

    public function test_user_can_edit_own_name_without_modifying_access_or_recovery_identity(): void
    {
        extract($this->fixture());
        $oldEmail = $manager->email;
        $oldRole = $manager->role;
        $oldOpd = $manager->opd_id;
        $this->get(route('profile'))->assertRedirect(route('login'));
        $this->actingAs($manager)->get(route('profile'))->assertOk()
            ->assertSee('Informasi profil')->assertSee('Simpan profil')->assertSee('asetra-forms.js');
        $this->put(route('profile.update'), ['name' => 'Nama baru', 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame($manager->name, $manager->fresh()->name);
        $this->put(route('profile.update'), [
            'name' => 'Nama baru', 'current_password' => 'TestingPassword123',
            'id' => $admin->id, 'role' => 'admin', 'opd_id' => $admin->opd_id,
            'email' => 'other@example.test', 'nip' => '999', 'functions' => ['holder'], 'active' => false,
        ])->assertRedirect(route('profile'));
        $fresh = $manager->fresh();
        $this->assertSame('Nama baru', $fresh->name);
        $this->assertSame($oldEmail, $fresh->email);
        $this->assertSame($oldRole, $fresh->role);
        $this->assertSame($oldOpd, $fresh->opd_id);
        $this->assertSame(['manager'], $fresh->functions);
        $this->assertSame($manager->nip, $fresh->nip);
        $this->assertTrue($fresh->active);
        $this->assertSame($admin->name, $admin->fresh()->name);
        $this->assertDatabaseHas('audits', ['actor_id' => $manager->id, 'action' => 'profile.updated']);
    }

    public function test_transaction_search_preserves_scope_type_and_csv(): void
    {
        extract($this->fixture());
        $this->actingAs($manager)->get(route('basts.index', ['q' => 'Router A']))->assertOk()
            ->assertSee('DUI-A-HANDOVER')->assertDontSee('DUI-A-PENDING')->assertDontSee('DUI-A-RETURN')->assertDontSee('DUI-B-PRIVATE');
        $this->get(route('basts.index', ['q' => 'OPD B']))->assertOk()->assertDontSee('DUI-B-PRIVATE');
        $this->get(route('basts.returns', ['q' => 'OPD A']))->assertOk()->assertSee('DUI-A-RETURN')->assertDontSee('DUI-A-HANDOVER');
        foreach (['handover' => 'DUI-A-HANDOVER', 'return' => 'DUI-A-RETURN'] as $type => $number) {
            $bast = Bast::where('number', $number)->firstOrFail();
            $detail = $this->get(route('basts.show', $bast))->assertOk();
            $dom = new \DOMDocument();
            $this->assertTrue($dom->loadHTML('<?xml encoding="UTF-8">'.$detail->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $links = (new \DOMXPath($dom))->query('//a[@data-back-to-transactions]');
            $this->assertSame(1, $links->length);
            $this->assertSame(route($type === 'return' ? 'basts.returns' : 'basts.index'), $links->item(0)->getAttribute('href'));
        }
        $csv = $this->get(route('basts.report', ['type' => 'handover', 'q' => 'Router A']))->assertOk()->streamedContent();
        $this->assertStringContainsString('DUI-A-HANDOVER', $csv);
        $this->assertStringNotContainsString('DUI-B-PRIVATE', $csv);
        $this->assertStringNotContainsString('DUI-A-PENDING', $csv);
    }
}
