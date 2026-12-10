<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurgeDemoDataTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $opd = DB::table('opds')->insertGetId(['name' => 'Dinas Komunikasi dan Informatika', 'address' => 'Alamat']);
        $demoOpd = DB::table('opds')->insertGetId(['name' => 'Badan Pendapatan Daerah (Demo)', 'address' => 'Contoh']);
        $admin = DB::table('users')->insertGetId(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'hash', 'role' => 'admin', 'opd_id' => $opd]);
        $users = [];
        foreach (['holder' => 'pengguna', 'manager' => 'pengelola', 'responsible' => 'penanggungjawab'] as $function => $label) {
            $users[$function] = DB::table('users')->insertGetId(['name' => 'Fixture', 'email' => $label.'01.bapenda@asetra.example.test', 'password' => 'hash', 'role' => 'user', 'nip' => 'DUMMY-BAPENDA-'.strtoupper($function).'-01', 'opd_id' => $demoOpd]);
        }
        $common = ['code' => 'K', 'name' => 'Aset', 'category' => 'Elektronik', 'category_id' => DB::table('asset_categories')->where('name_key', 'elektronik')->value('id'), 'brand' => 'Merek', 'acquired_at' => '2025-01-01', 'condition' => 'Baik', 'location' => 'Ruang'];
        $real = DB::table('assets')->insertGetId([...$common, 'uuid' => (string) Str::uuid(), 'inventory_id' => 'REAL-1', 'opd_id' => $opd]);
        $asset = DB::table('assets')->insertGetId([...$common, 'uuid' => (string) Str::uuid(), 'inventory_id' => 'DEMO-BAPENDA-001', 'serial' => 'DEMO-SN-BAPENDA-001', 'opd_id' => $demoOpd, 'holder_id' => $users['holder']]);
        $bast = DB::table('basts')->insertGetId(['uuid' => (string) Str::uuid(), 'number' => 'DEMO/BAST/BAPENDA-001', 'type' => 'handover', 'occurred_at' => '2025-02-01', 'asset_id' => $asset, 'manager_id' => $users['manager'], 'user_id' => $users['holder'], 'responsible_id' => $users['responsible'], 'status' => 'completed', 'snapshot' => '{}', 'approvals' => '{}']);
        DB::table('asset_histories')->insert(['asset_id' => $asset, 'bast_id' => $bast, 'event' => 'handover', 'snapshot' => '{}']);
        DB::table('audits')->insert([
            ['actor_id' => $users['manager'], 'action' => 'bast.created', 'data' => json_encode(['bast' => $bast])],
            ['actor_id' => $admin, 'action' => 'asset.saved', 'data' => json_encode(['asset' => $real])],
        ]);
        DB::table('sessions')->insert(['id' => 'demo-session', 'user_id' => $users['holder'], 'payload' => 'fixture', 'last_activity' => 1]);
        DB::table('password_reset_tokens')->insert(['email' => 'pengguna01.bapenda@asetra.example.test', 'token' => 'fixture']);
        return [$admin, $real, $asset, $users['holder']];
    }

    public function test_preview_apply_and_repeat_preserve_real_records(): void
    {
        [$admin, $real] = $this->fixture();
        $this->artisan('asetra:purge-demo')->assertSuccessful();
        $this->assertDatabaseCount('assets', 2);
        $this->assertDatabaseCount('users', 4);
        $this->artisan('asetra:purge-demo', ['--apply' => true])->assertSuccessful();
        $this->assertDatabaseCount('assets', 1);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('opds', 1);
        $this->assertDatabaseCount('basts', 0);
        $this->assertDatabaseCount('asset_histories', 0);
        $this->assertDatabaseCount('audits', 1);
        $this->assertDatabaseMissing('sessions', ['id' => 'demo-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'pengguna01.bapenda@asetra.example.test']);
        $this->assertDatabaseHas('users', ['id' => $admin, 'role' => 'admin']);
        $this->assertDatabaseHas('assets', ['id' => $real]);
        $this->artisan('asetra:purge-demo', ['--apply' => true])->assertSuccessful();
        $this->assertDatabaseCount('assets', 1);
    }

    public function test_mixed_relationship_aborts_without_deleting_data(): void
    {
        [, $real, , $holder] = $this->fixture();
        DB::table('assets')->where('id', $real)->update(['holder_id' => $holder]);
        $this->artisan('asetra:purge-demo', ['--apply' => true])->assertFailed();
        $this->assertDatabaseCount('assets', 2);
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('basts', 1);
        $this->assertDatabaseCount('audits', 2);
    }

    public function test_default_seeder_only_creates_master_opd(): void
    {
        $this->seed();
        $this->assertDatabaseCount('opds', 1);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('basts', 0);
    }
}
