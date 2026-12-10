<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\AssetLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AssetDetailStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_and_modal_preserve_status_and_actions_with_separate_badge(): void
    {
        $opd = Opd::create(['name' => 'Unit Uji Detail', 'address' => 'Alamat']);
        $manager = User::create(['name' => 'Pengelola Uji', 'email' => 'detail-manager@example.test',
            'password' => 'TestingPassword123!', 'role' => 'user', 'functions' => ['manager'],
            'opd_id' => $opd->id, 'active' => true]);
        $holder = User::create(['name' => 'Pengguna Uji', 'email' => 'detail-holder@example.test',
            'password' => 'TestingPassword123!', 'role' => 'user', 'functions' => ['holder'],
            'opd_id' => $opd->id, 'active' => true]);
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'DETAIL-1102',
            'name' => 'HT POC Hytera <Uji> '.str_repeat('X', 100), 'code' => '1.3.2.06.02.01.022',
            'category' => 'Komunikasi', 'brand' => 'Hytera', 'model' => 'PNC 380 Pro',
            'acquired_at' => '2025-01-12', 'price' => 5000000, 'condition' => 'Baik',
            'location' => 'Ruang Uji', 'opd_id' => $opd->id, 'unit' => 'Unit']);
        $this->actingAs($manager);

        // Verify the shared partial for all lifecycle states, active free/used,
        // and the legacy archived-with-holder warning. Fixtures are test-only.
        $cases = [
            ['active', null, false, 'Tersedia', 'asset-state-free'],
            ['active', $holder->id, false, 'Digunakan', 'asset-state-used'],
            ['active', $holder->id, true, 'Diarsipkan', 'grey'],
        ];
        foreach (AssetLifecycle::STATES as $state => $label) {
            if ($state !== 'active') {
                $cases[] = [$state, null, true, $label, match ($state) {
                    'disposal_pending', 'disposal_verified' => 'amber',
                    'deleted', 'destroyed', 'disposed' => 'red',
                    default => 'grey',
                }];
            }
        }
        foreach ($cases as [$state, $holderId, $archived, $label, $colorClass]) {
            $asset->update(['lifecycle_state' => $state, 'holder_id' => $holderId, 'archived' => $archived]);
            foreach ([[0, 0], [1, 0], [1, 1]] as [$modal, $fragment]) {
                $response = $this->get(route('assets.show', ['asset' => $asset, 'modal' => $modal, 'fragment' => $fragment]))->assertOk();
                if ($fragment) {
                    $response->assertSee('data-asset-detail-fragment', false)
                        ->assertDontSee('<!DOCTYPE html>', false)
                        ->assertDontSee('asset-inventory.css', false);
                    $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
                }
                $dom = new \DOMDocument();
                $this->assertTrue($dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
                $xpath = new \DOMXPath($dom);
                $head = $xpath->query('//div[@class="asset-detail-head"]');
                $this->assertSame(1, $head->length);
                $title = $xpath->query('.//h1[@class="asset-name"]/span[@class="asset-title-text"]', $head->item(0));
                $this->assertSame(1, $title->length);
                $this->assertSame($asset->name, trim($title->item(0)->textContent));
                $status = $xpath->query('.//div[@class="asset-detail-title-row"]/div[@class="asset-detail-status"]/span[contains(concat(" ", normalize-space(@class), " "), " asset-state ")]', $head->item(0));
                $this->assertSame(1, $status->length);
                $this->assertSame($label, trim($status->item(0)->textContent));
                $this->assertContains($colorClass, preg_split('/\s+/', $status->item(0)->getAttribute('class')));
                $this->assertSame(0, $xpath->query('.//h1//span[contains(concat(" ", normalize-space(@class), " "), " asset-state ")]', $head->item(0))->length);
                $statusGroup = $status->item(0)->parentNode;
                $this->assertSame($archived && $holderId !== null, str_contains($statusGroup->textContent, 'Masih dipegang pengguna'));
                $actions = $xpath->query('.//div[@class="asset-detail-actions"]/a', $head->item(0));
                $this->assertSame(($asset->isOperational() ? 3 : 1) + ($modal ? 0 : 1), $actions->length);
                $back = $xpath->query('.//a[@data-back-to-inventory]', $head->item(0));
                $this->assertSame($modal ? 0 : 1, $back->length);
                if (!$modal) {
                    $this->assertSame(route('assets.index'), $back->item(0)->getAttribute('href'));
                }
                $this->assertStringContainsString('Manajemen lifecycle', $head->item(0)->textContent);
                if ($asset->isOperational()) {
                    $this->assertStringContainsString($holderId ? 'Buat pengembalian' : 'Buat BAST', $head->item(0)->textContent);
                }
            }
        }
        $asset->update(['lifecycle_state' => 'active', 'archived' => false, 'holder_id' => null]);
        $this->get(route('assets.index'))->assertOk()->assertSee('asset-state-free', false)
            ->assertSee('id="asset-detail-content"', false)
            ->assertDontSee('id="asset-detail-frame"', false)
            ->assertDontSee('class="asset-detail-head"', false);
    }
}
