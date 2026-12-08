<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use App\Services\AssetCoordinates;
use App\Services\ImportWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OpdCoordinatesTest extends TestCase
{
    use RefreshDatabase;

    private function actor(Opd $opd, string $name, array $functions = [], string $role = 'user'): User
    {
        return User::create(['name' => $name, 'email' => strtolower($name).'@example.test', 'password' => 'Password12345!',
            'role' => $role, 'functions' => $functions, 'position' => 'Jabatan', 'active' => true, 'opd_id' => $opd->id]);
    }

    public function test_opd_coordinates_are_read_live_even_with_legacy_asset_coordinates(): void
    {
        $opd = Opd::create(['name' => 'Unit A', 'address' => 'Alamat', 'latitude' => -6.57, 'longitude' => 107.76]);
        $admin = $this->actor($opd, 'Admin', [], 'admin');
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'A01', 'code' => 'C', 'name' => 'Laptop',
            'category' => 'Komputer', 'brand' => 'Brand', 'condition' => 'Baik', 'location' => 'Ruang', 'unit' => 'Unit',
            'acquired_at' => '2025-01-01', 'price' => 1, 'opd_id' => $opd->id, 'coordinate_source' => 'opd',
            'latitude' => -6.57, 'longitude' => 107.76]);
        $this->actingAs($admin)->post(route('admin.opd'), ['id' => $opd->id, 'name' => 'Unit A', 'address' => 'Alamat',
            'phone' => '', 'latitude' => '-6,600000', 'longitude' => '107,800000'])->assertRedirect();
        $this->assertSame('-6.600000,107.800000', AssetCoordinates::maps($asset->fresh())['point']);
        $this->actingAs($admin)->put(route('assets.update', $asset), [
            'inventory_id' => 'A01', 'code' => 'C', 'name' => 'Laptop', 'category' => 'Komputer', 'brand' => 'Brand',
            'condition' => 'Baik', 'location' => 'Ruang', 'unit' => 'Unit', 'acquired_at' => '2025-01-01',
            'price' => '1', 'opd_id' => $opd->id, 'coordinate_source' => 'manual',
            'latitude' => '-6.7', 'longitude' => '107.9', 'show_map_on_qr' => '1',
        ])->assertRedirect();
        $this->assertSame('opd', $asset->fresh()->coordinate_source);
        $this->actingAs($admin)->post(route('admin.opd'), ['id' => $opd->id, 'name' => 'Unit A', 'address' => 'Alamat',
            'latitude' => '-6.8', 'longitude' => '107.8'])->assertRedirect();
        $this->assertSame('-6.800000,107.800000', AssetCoordinates::maps($asset->fresh())['point']);
        $this->assertSame('-6.570000', $asset->fresh()->latitude);
        $this->assertSame('opd', $asset->fresh()->coordinate_source);
    }

    public function test_unit_coordinates_create_edit_reload_and_preserve_on_partial_update(): void
    {
        $opd = Opd::create(['name' => 'Induk', 'address' => 'Alamat']);
        $admin = $this->actor($opd, 'Admin', [], 'admin');
        $this->actingAs($admin);
        $payload = ['name' => 'Unit Baru', 'address' => 'Alamat'];
        $this->post(route('admin.opd'), [...$payload, 'latitude' => '−6,2750000', 'longitude' => '107.6720000'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.opds.index'));
        $unit = Opd::where('name', 'Unit Baru')->firstOrFail();
        $this->assertSame('-6.275000', $unit->latitude);
        $this->assertSame('107.672000', $unit->longitude);
        $payload['id'] = $unit->id;
        $this->post(route('admin.opd'), [...$payload, 'latitude' => '-6.414000', 'longitude' => '107.791000'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.opds.index'));
        $this->assertSame('-6.414000', $unit->fresh()->latitude);
        $this->assertSame('107.791000', $unit->fresh()->longitude);
        $this->get(route('admin.opds.edit', $unit))->assertOk()->assertSee('value="-6.414000"', false)
            ->assertSee('value="107.791000"', false);
        $this->post(route('admin.opd'), $payload)->assertSessionHasNoErrors();
        $this->assertSame('-6.414000', $unit->fresh()->latitude);
        $this->post(route('admin.opd'), [...$payload, 'latitude' => '91', 'longitude' => '107'])
            ->assertSessionHasErrors('latitude');
        $this->assertSame('-6.414000', $unit->fresh()->latitude);
        $this->post(route('admin.opd'), [...$payload, 'latitude' => '', 'longitude' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($unit->fresh()->latitude);
        $this->assertNull($unit->fresh()->longitude);
    }

    public function test_google_maps_short_link_is_resolved_to_validated_coordinates(): void
    {
        $opd = Opd::create(['name' => 'Unit A', 'address' => 'Alamat']);
        $admin = $this->actor($opd, 'Admin', [], 'admin');
        Http::fakeSequence()
            ->push('', 302, ['Location' => 'https://www.google.com/maps/@-6.570000,107.760000,17z'])
            ->push('Google Maps', 200);

        $resolved = $this->actingAs($admin)->postJson(route('admin.opds.coordinates.resolve'), [
            'url' => 'https://maps.app.goo.gl/A3AeEES8u2zsNR8T6',
        ])->assertOk()->assertExactJson(['latitude' => -6.57, 'longitude' => 107.76]);

        $this->post(route('admin.opd'), [
            'id' => $opd->id,
            'name' => 'Unit A',
            'address' => 'Alamat',
            'latitude' => (string) $resolved->json('latitude'),
            'longitude' => (string) $resolved->json('longitude'),
        ])->assertRedirect(route('admin.opds.index'));
        $this->assertSame('-6.570000', $opd->fresh()->latitude);
        $this->assertSame('107.760000', $opd->fresh()->longitude);

        Http::assertSentCount(2);
    }

    public function test_google_maps_short_link_cannot_redirect_outside_google_domains(): void
    {
        $opd = Opd::create(['name' => 'Unit A', 'address' => 'Alamat']);
        $admin = $this->actor($opd, 'Admin', [], 'admin');
        Http::fakeSequence()->push('', 302, ['Location' => 'http://127.0.0.1/admin']);

        $this->actingAs($admin)->postJson(route('admin.opds.coordinates.resolve'), [
            'url' => 'https://maps.app.goo.gl/short-link',
        ])->assertUnprocessable()->assertJsonPath('message', 'Tautan berbagi mengarah ke domain yang tidak diizinkan.');

        Http::assertSentCount(1);
    }

    public function test_new_assets_ignore_manual_coordinates_and_read_opd(): void
    {
        $opd = Opd::create(['name' => 'Unit A', 'address' => 'Alamat', 'latitude' => -6.57, 'longitude' => 107.76]);
        $admin = $this->actor($opd, 'Admin', [], 'admin');
        $payload = [
            'inventory_id' => 'A01', 'code' => 'C', 'name' => 'Laptop', 'category' => 'Komputer',
            'brand' => 'Brand', 'condition' => 'Baik', 'location' => 'Ruang', 'unit' => 'Unit',
            'acquired_at' => '2025-01-01', 'price' => '1', 'opd_id' => $opd->id,
        ];
        $this->actingAs($admin)->post(route('assets.store'), [
            ...$payload, 'coordinate_source' => 'manual', 'latitude' => '−6,2750000', 'longitude' => '107.6720000',
        ])->assertSessionHasNoErrors();
        $manual = Asset::where('inventory_id', 'A01')->firstOrFail();
        $this->assertNull($manual->latitude);
        $this->assertNull($manual->longitude);
        $this->assertSame('-6.570000,107.760000', AssetCoordinates::maps($manual)['point']);
        $this->post(route('assets.store'), [
            ...$payload, 'inventory_id' => 'A02', 'coordinate_source' => 'opd',
        ])->assertSessionHasNoErrors();
        $inherited = Asset::where('inventory_id', 'A02')->firstOrFail();
        $this->assertNull($inherited->latitude);
        $this->assertNull($inherited->longitude);
        $this->assertSame('-6.570000,107.760000', AssetCoordinates::maps($inherited)['point']);
    }

    public function test_handover_and_return_follow_target_opd_coordinates(): void
    {
        $owner = Opd::create(['name' => 'Pemilik', 'address' => 'Alamat', 'latitude' => -6.57, 'longitude' => 107.76]);
        $target = Opd::create(['name' => 'Penerima', 'address' => 'Alamat', 'latitude' => -6.72, 'longitude' => 107.92]);
        $manager = $this->actor($owner, 'Manager', ['manager']);
        $responsible = $this->actor($owner, 'Responsible', ['responsible']);
        $holder = $this->actor($target, 'Holder', ['holder']);
        $asset = Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => 'X01', 'code' => 'C', 'name' => 'Printer',
            'category' => 'Elektronik', 'brand' => 'B', 'condition' => 'Baik', 'location' => 'Ruang', 'unit' => 'Unit',
            'acquired_at' => '2025-01-01', 'price' => 1, 'opd_id' => $owner->id, 'coordinate_source' => 'manual',
            'latitude' => -6.5, 'longitude' => 107.5, 'show_map_on_qr' => true]);
        $work = app(BastWorkflow::class);
        $payload = ['asset_id' => $asset->id, 'manager_id' => $manager->id, 'user_id' => $holder->id,
            'responsible_id' => $responsible->id, 'holder_opd_id' => $target->id, 'type' => 'handover',
            'number' => 'BAST/01', 'occurred_at' => '2025-02-01'];
        $track = route('track', $asset->uuid);
        $b = $work->create($manager, $payload);
        $this->get($track)->assertOk()->assertSee('-6.570000,107.760000')->assertDontSee('-6.500000');
        $work->approve($manager, $b);
        $this->get($track)->assertOk()->assertSee('-6.720000,107.920000')->assertSeeInOrder(['Unit Kerja pemilik', 'Pemilik', 'Lokasi aset saat ini', 'Penerima', 'Peta lokasi aset']);
        $target->update(['latitude' => -6.73, 'longitude' => 107.93]);
        $this->get($track)->assertOk()->assertSee('-6.730000,107.930000')->assertDontSee('-6.720000');
        $target->update(['latitude' => null, 'longitude' => null]);
        $this->get($track)->assertOk()->assertSeeInOrder(['Lokasi aset saat ini', 'Penerima'])->assertDontSee('maps.google.com');
        $target->update(['latitude' => -6.73, 'longitude' => 107.93]);
        $payload['type'] = 'return';
        $payload['number'] = 'BAST/02';
        $return = $work->create($manager, $payload);
        $this->get($track)->assertOk()->assertSee('-6.730000,107.930000');
        $work->approve($manager, $return);
        $this->get($track)->assertOk()->assertSee('-6.570000,107.760000')->assertDontSee('-6.730000');
        $this->assertSame('-6.500000', $asset->fresh()->latitude);
        $this->assertNull($asset->fresh()->holder_id);
    }

    public function test_new_opd_template_has_coordinates_and_invalid_pair_is_rejected(): void
    {
        $opd = Opd::create(['name' => 'Induk', 'address' => 'Alamat']);
        $admin = $this->actor($opd, 'Admin', [], 'admin');
        $this->actingAs($admin);
        $workbook = app(ImportWorkbook::class)->template($admin, 'opds');
        $this->assertSame(['nama_opd', 'alamat', 'telepon', 'latitude', 'longitude'],
            $workbook->getSheetByName('Data')->rangeToArray('A1:E1')[0]);
        $sheet = $workbook->getSheetByName('Data');
        foreach (['Unit Baru', 'Alamat', '0260411318', '-6.57', ''] as $i => $value) {
            $sheet->setCellValueExplicit([$i + 1, 2], $value, DataType::TYPE_STRING);
        }
        $tmp = tempnam(sys_get_temp_dir(), 'asetra-opd-test-');
        try {
            (new Xlsx($workbook))->save($tmp);
            $response = $this->post(route('imports.store', 'opds'), ['file' => new UploadedFile($tmp, 'opds.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true)]);
            $response->assertSessionHas('import_report.imported', 0);
            $this->assertDatabaseMissing('opds', ['name' => 'Unit Baru']);
        } finally {
            $workbook->disconnectWorksheets();
            @unlink($tmp);
        }
    }
}
