<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\Qr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssetLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_label_contains_official_inventory_card_identity_and_stable_public_tracking_url(): void
    {
        config(['asetra.tracking_url' => 'https://qr.example.com']);
        $opd = Opd::create(['name' => 'Dinas Komunikasi dan Informatika', 'address' => 'Alamat']);
        $manager = User::create([
            'name' => 'Label Manager Private',
            'email' => 'label-manager@example.test',
            'password' => 'TestingPassword123',
            'role' => 'user',
            'functions' => ['manager'],
            'opd_id' => $opd->id,
            'active' => true,
        ]);
        $asset = Asset::create([
            'uuid' => (string) Str::uuid(),
            'inventory_id' => 'LABEL-001',
            'name' => 'HT POC <Demo>',
            'code' => '1.3.2.06.02.01.022',
            'category' => 'Komunikasi',
            'brand' => 'Hytera',
            'model' => 'PNC 380 Pro',
            'serial' => 'SN-LABEL-001',
            'acquired_at' => '2025-01-12',
            'price' => 5000000,
            'condition' => 'Baik',
            'location' => 'Ruang',
            'opd_id' => $opd->id,
            'unit' => 'Unit',
        ]);
        $response = $this->actingAs($manager)->post(route('assets.labels'), ['ids' => [$asset->id]])->assertOk();
        $response->assertSee('70mm', false)
            ->assertSee('70 × 40 mm')
            ->assertSee('PEMERINTAH KABUPATEN SUBANG')
            ->assertSee(mb_strtoupper($opd->name, 'UTF-8'))
            ->assertSee('KARTU INVENTARIS BARANG MILIK DAERAH')
            ->assertSee('images/subang.png')
            ->assertDontSee('<span>ID '.e($asset->inventory_id).'</span>', false)
            ->assertSee('Kode')
            ->assertSee($asset->code)
            ->assertSee('Nama')
            ->assertSee($asset->name)
            ->assertSee('Type')
            ->assertSee($asset->model)
            ->assertSee('SN')
            ->assertSee($asset->serial)
            ->assertSee('Tahun')
            ->assertSee('2025')
            ->assertSee('data:image/svg+xml;base64,'.base64_encode(Qr::svg('https://qr.example.com/track/'.$asset->uuid)), false)
            ->assertSee('css/asset-labels.css')
            ->assertSee('js/asset-labels.js')
            ->assertDontSee($manager->email)
            ->assertDontSee($manager->name)
            ->assertDontSee('asetra-dark.css');

        $this->get(route('assets.index'))->assertOk()->assertSee('QR ringkas · 2,5 × 2,5 cm');
        $this->get(route('assets.show', $asset))->assertOk()->assertSee('QR ringkas · 2,5 × 2,5 cm');
        $this->post(route('assets.labels'), ['ids' => [$asset->id], 'format' => 'compact'])->assertOk()
            ->assertSee('data-print-size="25mm"', false)
            ->assertSee('BMD Kab Subang')->assertSee('25 × 25 mm')
            ->assertSee('data:image/svg+xml;base64,'.base64_encode(Qr::svg('https://qr.example.com/track/'.$asset->uuid)), false)
            ->assertSee('<span class="compact-sn">SN: '.e($asset->serial).'</span>', false)
            ->assertDontSee('class="compact-id"', false)
            ->assertDontSee('images/subang.png');
        $this->post(route('assets.labels'), ['ids' => [$asset->id], 'format' => 'invalid'])
            ->assertSessionHasErrors('format');

        // Verify actual field labels, colon nodes and values, including the year-only field.
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//div[@class="label-qr"]/span')->length);
        $this->assertSame(1, $xpath->query('//div[@class="label-qr"]/img')->length);
        $rows = $xpath->query('//div[@class="meta-row"]');
        $this->assertSame(5, $rows->length);
        foreach (['Kode' => $asset->code, 'Nama' => $asset->name, 'Type' => $asset->model, 'SN' => $asset->serial, 'Tahun' => '2025'] as $field => $value) {
            $row = $xpath->query('//div[@class="meta-row"][dt="'.$field.'"]')->item(0);
            $this->assertNotNull($row);
            $this->assertSame(':', $xpath->query('.//span[@class="meta-colon"]', $row)->item(0)->textContent);
            $this->assertSame($value, $xpath->query('.//span[@class="meta-value"]', $row)->item(0)->textContent);
        }
        $opd->update(['name' => 'Rumah Sakit Umum Daerah Subang']);
        $this->post(route('assets.labels'), ['ids' => [$asset->id]])->assertOk()->assertSee('RUMAH SAKIT UMUM DAERAH SUBANG');
        $ids = [$asset->id];
        for ($i = 2; $i <= 13; $i++) {
            $copy = $asset->replicate();
            $copy->uuid = (string) Str::uuid();
            $copy->inventory_id = 'LABEL-'.$i;
            $copy->serial = 'SN-LABEL-'.$i;
            $copy->save();
            $ids[] = $copy->id;
        }
        $batch = $this->post(route('assets.labels'), ['ids' => $ids])->assertOk()->getContent();
        $this->assertSame(2, substr_count($batch, 'class="label-page"'));
        $this->assertSame(13, substr_count($batch, 'class="asset-label"'));

        $asset->update(['serial' => null]);
        $this->post(route('assets.labels'), ['ids' => [$asset->id]])->assertOk()->assertSee('>—<', false);
        $this->post(route('assets.labels'), ['ids' => [$asset->id], 'format' => 'compact'])->assertOk()
            ->assertSee('<span class="compact-sn">SN: —</span>', false)
            ->assertSee('data:image/svg+xml;base64,'.base64_encode(Qr::svg('https://qr.example.com/track/'.$asset->uuid)), false);

        $manager->update(['opd_id' => Opd::create(['name' => 'OPD Lain', 'address' => 'Alamat'])->id]);
        $this->actingAs($manager->fresh())->post(route('assets.labels'), ['ids' => [$asset->id]])->assertForbidden();
        $this->post(route('assets.labels'), ['ids' => [$asset->id], 'format' => 'compact'])->assertForbidden();
        $this->get(route('track', $asset->uuid))->assertOk()->assertSee($asset->inventory_id)->assertDontSee($asset->serial ?? 'SN-LABEL-001');
        $this->get(route('assets.show', $asset))->assertForbidden();
    }
}
