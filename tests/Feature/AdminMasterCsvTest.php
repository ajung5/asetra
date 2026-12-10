<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMasterCsvTest extends TestCase
{
    use RefreshDatabase;

    private function person(Opd $opd, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'Password12345!',
            'role' => 'admin', 'active' => true, 'opd_id' => $opd->id,
        ], $attributes));
    }

    private function csv($response): array
    {
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $file = fopen('php://temp', 'w+');
        fwrite($file, $response->streamedContent());
        rewind($file);
        $this->assertSame("\xEF\xBB\xBF", fread($file, 3));
        $rows = [];
        while (($row = fgetcsv($file, 0, ';', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($file);

        return $rows;
    }

    public function test_admin_can_search_opds_and_download_filtered_csv_without_credentials(): void
    {
        $main = Opd::create(['name' => 'Unit Utama', 'address' => 'Alamat']);
        $extra = Opd::create(['name' => 'Unit Tambahan', 'address' => '=1+1', 'phone' => '0260411318', 'latitude' => -6.5718, 'longitude' => 107.7644]);
        $admin = $this->person($main);
        $this->actingAs($admin);

        for ($i = 1; $i <= 12; $i++) {
            $user = $this->person($main, [
                'name' => $i === 1 ? '=SUM(1,2)' : "Pegawai {$i}",
                'email' => "pegawai{$i}@example.test", 'role' => 'user',
                'nip' => str_pad((string) $i, 18, '0', STR_PAD_LEFT),
            ]);
            $user->additionalAssignments()->create(['opd_id' => $extra->id, 'position' => 'Plt. Kepala', 'functions' => ['holder']]);
        }
        $this->get(route('admin.users.create'))->assertOk()
            ->assertSee('Unit Kerja utama')->assertSee('Unit Kerja tambahan')->assertSee('data-opd-picker', false)->assertSee('admin-opd-search.js')->assertSee('admin-opd-search.css');
        $this->get(route('admin.users.edit', $admin))->assertOk()->assertSee('Unit Kerja utama')->assertSee('data-opd-select', false);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Ekspor CSV');
        $this->get(route('admin.opds.index'))->assertOk()->assertSee('Ekspor CSV');

        $rows = $this->csv($this->get(route('admin.users.export', ['q' => 'Unit Tambahan', 'per_page' => 10])));
        $header = array_shift($rows);
        $this->assertCount(12, $rows);
        $this->assertNotContains('password', $header);
        $this->assertNotContains('remember_token', $header);
        $first = collect($rows)->map(fn($row) => array_combine($header, $row))->firstWhere('email', 'pegawai1@example.test');
        $this->assertNotNull($first);
        $this->assertSame("'=SUM(1,2)", $first['nama']);
        $this->assertSame('000000000000000001', $first['nip']);
        $this->assertSame('Unit Utama', $first['unit_kerja_utama']);
        $assignments = json_decode($first['penugasan_tambahan'], true);
        $this->assertSame('Unit Tambahan', $assignments[0]['unit_kerja']);
        $this->assertSame('Plt. Kepala', $assignments[0]['jabatan']);
        $this->assertSame(['holder'], $assignments[0]['fungsi']);

        $rows = $this->csv($this->get(route('admin.opds.export', ['q' => 'Unit Tambahan'])));
        $this->assertCount(2, $rows);
        $row = array_combine($rows[0], $rows[1]);
        $this->assertSame('Unit Tambahan', $row['nama_opd']);
        $this->assertSame("'=1+1", $row['alamat']);
        $this->assertSame('0260411318', $row['telepon']);
        $this->assertSame(-6.5718, (float) $row['latitude']);
        $this->assertSame('12', $row['jumlah_pengguna']);
    }

    public function test_non_admin_cannot_export_master_data(): void
    {
        $opd = Opd::create(['name' => 'Unit Utama', 'address' => 'Alamat']);
        $this->actingAs($this->person($opd, ['role' => 'user']));
        $this->get(route('admin.users.export'))->assertForbidden();
        $this->get(route('admin.opds.export'))->assertForbidden();
    }
}
