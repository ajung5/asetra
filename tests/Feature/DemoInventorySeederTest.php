<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoInventorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_expected_counts_relationships_snapshots_and_login(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::create(['name' => 'Admin asli', 'email' => 'admin@example.test', 'password' => 'OriginalPassword123', 'role' => 'admin', 'active' => true]);
        $before = $admin->fresh()->getRawOriginal();
        $this->seed(DemoInventorySeeder::class);

        $this->assertDatabaseCount('opds', 3);
        $this->assertDatabaseCount('users', 37);
        $this->assertDatabaseCount('assets', 30);
        $this->assertDatabaseCount('basts', 30);
        $this->assertDatabaseCount('asset_histories', 60);
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame($before, $admin->fresh()->getRawOriginal());
        foreach (Opd::all() as $opd) {
            $users = User::where('opd_id', $opd->id)->get();
            $this->assertCount(12, $users);
            foreach (['holder' => 6, 'manager' => 3, 'responsible' => 3] as $function => $count) {
                $this->assertCount($count, $users->filter(fn (User $user) => $user->hasFunction($function)));
            }
            $this->assertSame(10, Asset::where('opd_id', $opd->id)->count());
        }
        foreach (Bast::all() as $bast) {
            $this->assertSame('completed', $bast->status);
            $this->assertSame('handover', $bast->type);
            $this->assertNull($bast->pending_asset_id);
            $this->assertEquals($bast->user_id, $bast->asset->holder_id);
            $this->assertCount(3, array_unique([$bast->manager_id, $bast->user_id, $bast->responsible_id]));
            foreach (['manager' => 'manager_id', 'user' => 'user_id', 'responsible' => 'responsible_id'] as $slot => $field) {
                $signer = User::findOrFail($bast->$field);
                $this->assertSame($bast->asset->opd_id, $signer->opd_id);
                $this->assertSame($signer->id, $bast->snapshot[$slot]['id']);
                $this->assertSame($signer->id, $bast->approvals[$slot]['user_id']);
            }
        }
        $holder = User::where('email', 'pengguna01.diskominfo@asetra.example.test')->firstOrFail();
        $this->get('/login')->assertOk();
        $this->withSession(['captcha_answer' => '9'])->post('/login', [
            'email' => $holder->email, 'password' => DemoInventorySeeder::PASSWORD, 'captcha' => '9',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($holder);
        $this->get(route('basts.pdf', Bast::where('user_id', $holder->id)->first()))->assertOk();
    }

    public function test_rerun_preserves_passwords_edits_approvals_and_history(): void
    {
        $this->seed(DemoInventorySeeder::class);
        $user = User::where('email', 'pengguna01.diskominfo@asetra.example.test')->firstOrFail();
        $user->update(['name' => 'Nama diubah oleh operator', 'password' => 'ChangedPassword123']);
        $asset = Asset::first();
        $asset->update(['name' => 'Nama aset setelah diedit']);
        $before = [];
        foreach ([Opd::class, User::class, Asset::class, Bast::class, AssetHistory::class, Audit::class] as $model) {
            $before[$model] = $model::orderBy('id')->get()->map(fn ($row) => $row->getRawOriginal())->all();
        }
        $this->seed(DemoInventorySeeder::class);
        foreach ($before as $model => $rows) {
            $this->assertSame($rows, $model::orderBy('id')->get()->map(fn ($row) => $row->getRawOriginal())->all());
        }
        $this->assertTrue(Hash::check('ChangedPassword123', $user->fresh()->password));
    }

    public function test_admin_email_collision_rolls_back_without_changing_any_account(): void
    {
        $admin = User::create(['name' => 'Admin existing', 'email' => 'pengguna01.diskominfo@asetra.example.test', 'password' => 'OriginalPassword123', 'role' => 'admin', 'active' => true]);
        $before = $admin->fresh()->getRawOriginal();
        try {
            $this->seed(DemoInventorySeeder::class);
            $this->fail('Seeder must reject admin collision.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('akun lain/admin', $exception->getMessage());
        }
        $this->assertDatabaseCount('opds', 0);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('assets', 0);
        $this->assertSame($before, $admin->fresh()->getRawOriginal());
    }

    public function test_production_is_rejected_before_writes(): void
    {
        $this->app->instance('env', 'production');
        try {
            (new DemoInventorySeeder)->run();
            $this->fail('Production must reject dummy data.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('APP_ENV=local', $exception->getMessage());
        }
        $this->assertDatabaseCount('opds', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('basts', 0);
    }
}
