<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class BastDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = Opd::create(['name'=>'Owner','address'=>'Alamat']);
        $target = Opd::create(['name'=>'Target','address'=>'Alamat']);
        $person = fn ($name, $opd, $role, $functions) => User::create(['name'=>$name, 'email'=>$name.'@example.test', 'password'=>'TestingPassword123', 'role'=>$role, 'opd_id'=>$opd->id, 'functions'=>$functions, 'active'=>true, 'position'=>'Jabatan']);
        $admin = $person('Admin', $owner, 'admin', []);
        $manager = $person('Manager', $owner, 'user', ['manager']);
        $responsible = $person('Responsible', $owner, 'user', ['responsible']);
        $holder = $person('Holder', $target, 'user', ['holder']);
        $asset = Asset::create(['uuid'=>(string)Str::uuid(), 'inventory_id'=>'DELETE-01', 'code'=>'K', 'name'=>'Radio', 'category'=>'Komunikasi', 'brand'=>'Test', 'acquired_at'=>'2025-01-01', 'condition'=>'Baik', 'location'=>'Ruang', 'opd_id'=>$owner->id]);
        AssetHistory::create(['asset_id'=>$asset->id, 'event'=>'registered', 'snapshot'=>[]]);
        $data = ['asset_id'=>$asset->id, 'type'=>'handover', 'number'=>'DEL/001', 'occurred_at'=>'2025-02-01', 'holder_opd_id'=>$target->id, 'user_id'=>$holder->id, 'responsible_id'=>$responsible->id];
        return compact('owner','target','admin','manager','responsible','holder','asset','data');
    }

    private function complete(array $f, array $overrides = []): Bast
    {
        $workflow = app(BastWorkflow::class);
        $bast = $workflow->create($f['admin'], array_replace($f['data'], $overrides));
        $workflow->approve($f['manager'], $bast);
        return $bast->fresh();
    }

    private function confirmation(array $extra = []): array
    {
        return array_replace(['reason'=>'Koreksi data uji', 'confirmation'=>'HAPUS BAST', 'password'=>'TestingPassword123'], $extra);
    }

    public function test_admin_only_confirmation_pending_deletion_and_audit(): void
    {
        $f = $this->fixture(); extract($f);
        $b = app(BastWorkflow::class)->create($admin, $data);
        $this->actingAs($responsible)->delete(route('basts.destroy',$b), $this->confirmation())->assertForbidden();
        $this->post(route('basts.bulk-delete'), $this->confirmation(['ids'=>[$b->id]]))->assertForbidden();
        $this->actingAs($admin)->get(route('basts.index'))->assertOk()->assertSee('id="bast-select-all"', false)->assertSee('Hapus terpilih');
        $this->get(route('basts.show',$b))->assertOk()->assertSee('id="bast-single-dialog"',false);
        $this->delete(route('basts.destroy',$b), $this->confirmation(['confirmation'=>'SALAH']))->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('basts',['id'=>$b->id]);
        $this->delete(route('basts.destroy',$b), $this->confirmation())->assertRedirect(route('basts.index'));
        $this->assertDatabaseMissing('basts',['id'=>$b->id]);
        $this->assertDatabaseHas('audits',['action'=>'bast.deleted','actor_id'=>$admin->id]);
        $this->assertNull($asset->fresh()->holder_id);
        $this->get(route('basts.pdf',$b))->assertNotFound();
    }

    public function test_latest_return_restores_cross_opd_then_handover_removal_releases_asset(): void
    {
        $f = $this->fixture(); extract($f);
        $first = $this->complete($f);
        $last = $this->complete($f, ['type'=>'return','number'=>'DEL/002','occurred_at'=>'2025-02-02']);
        $this->actingAs($admin)->delete(route('basts.destroy',$first), $this->confirmation())->assertSessionHasErrors('ids');
        $this->assertDatabaseCount('basts',2);
        $this->delete(route('basts.destroy',$last), $this->confirmation())->assertRedirect(route('basts.index'));
        $this->assertSame($holder->id,$asset->fresh()->holder_id);
        $this->assertSame($target->id,$asset->fresh()->holderOpdId());
        $this->delete(route('basts.destroy',$first), $this->confirmation())->assertRedirect(route('basts.index'));
        $this->assertNull($asset->fresh()->holder_id);
        $this->assertSame($owner->id,$asset->fresh()->opd_id);
        $this->assertDatabaseCount('basts',0);
        $this->assertDatabaseCount('asset_histories',1);
    }

    public function test_bulk_suffix_is_atomic_and_pending_dependency_is_blocked(): void
    {
        $f = $this->fixture(); extract($f);
        $first = $this->complete($f);
        $pending = app(BastWorkflow::class)->create($admin, array_replace($data,['type'=>'return','number'=>'DEL/002','occurred_at'=>'2025-02-02']));
        $this->actingAs($admin)->post(route('basts.bulk-delete'), $this->confirmation(['ids'=>[$first->id]]))->assertSessionHasErrors('ids');
        $this->assertSame($holder->id,$asset->fresh()->holder_id);
        $this->post(route('basts.bulk-delete'), $this->confirmation(['ids'=>[$pending->id,$first->id]]))->assertRedirect(route('basts.index'));
        $this->assertNull($asset->fresh()->holder_id);
        $this->assertDatabaseCount('basts',0);
    }

    public function test_bulk_completed_suffix_and_invalid_restored_assignment(): void
    {
        $f = $this->fixture(); extract($f);
        $first = $this->complete($f);
        $last = $this->complete($f,['type'=>'return','number'=>'DEL/002','occurred_at'=>'2025-02-02']);
        $holder->update(['functions'=>[]]);
        $this->actingAs($admin)->delete(route('basts.destroy',$last), $this->confirmation())->assertSessionHasErrors('ids');
        $this->assertDatabaseCount('basts',2);
        $this->post(route('basts.bulk-delete'), $this->confirmation(['ids'=>[$first->id,$last->id]]))->assertRedirect(route('basts.index'));
        $this->assertNull($asset->fresh()->holder_id);
        $this->assertDatabaseCount('basts',0);
        $this->assertDatabaseCount('asset_histories',1);
    }

    public function test_password_confirmation_is_mandatory_and_failed_attempts_are_limited(): void
    {
        $f = $this->fixture(); extract($f);
        $b = app(BastWorkflow::class)->create($admin, $data);
        $this->actingAs($admin)->delete(route('basts.destroy',$b), $this->confirmation(['password'=>null]))
            ->assertSessionHasErrors('password');
        for ($i = 0; $i < 5; $i++) {
            $this->delete(route('basts.destroy',$b), $this->confirmation(['password'=>'wrong-secret']))
                ->assertSessionHasErrors('password');
            $this->assertNull(session()->getOldInput('password'));
        }
        $this->post(route('basts.bulk-delete'), $this->confirmation(['ids'=>[$b->id]]))->assertStatus(429);
        $this->assertDatabaseHas('basts',['id'=>$b->id]);
        $this->assertDatabaseCount('bast_deletion_archives',0);
    }

    public function test_archived_completed_return_can_be_restored_with_original_identity(): void
    {
        $f = $this->fixture(); extract($f);
        $first = $this->complete($f);
        $last = $this->complete($f, ['type'=>'return','number'=>'DEL/002','occurred_at'=>'2025-02-02']);
        $this->actingAs($admin)->delete(route('basts.destroy',$last), $this->confirmation())->assertRedirect();
        $archive = \Illuminate\Support\Facades\DB::table('bast_deletion_archives')->first();
        $this->assertStringNotContainsString($last->number, $archive->payload);
        $this->assertSame($admin->id, (int) $archive->actor_user_id);
        $this->assertSame($admin->name, json_decode($archive->actor_snapshot, true)['name']);
        $this->assertSame($holder->id, $asset->fresh()->holder_id);
        $this->actingAs($responsible)->get(route('basts.archives'))->assertForbidden();
        $restore = $this->confirmation(['confirmation'=>'PULIHKAN BAST']);
        $this->post(route('basts.archives.restore',$archive->id),$restore)->assertForbidden();
        $this->actingAs($admin)->get(route('basts.archives'))->assertOk()->assertSee('Arsip penghapusan BAST/BAP');
        $this->post(route('basts.archives.restore',$archive->id),array_replace($restore,['password'=>'wrong']))
            ->assertSessionHasErrors('password');
        $this->post(route('basts.archives.restore',$archive->id),$restore)->assertRedirect(route('basts.archives'));
        $this->assertDatabaseHas('basts',['id'=>$last->id,'uuid'=>$last->uuid,'number'=>$last->number]);
        $this->assertDatabaseHas('asset_histories',['bast_id'=>$last->id]);
        $this->assertNull($asset->fresh()->holder_id);
        $this->assertDatabaseHas('audits',['action'=>'bast.restored','actor_id'=>$admin->id]);
        $this->assertDatabaseHas('bast_deletion_archives', ['id' => $archive->id, 'restored_user_id' => $admin->id]);
        $this->artisan('asetra:document-storage', ['--verify' => true])->assertSuccessful();
        $this->post(route('basts.archives.restore',$archive->id),$restore)->assertSessionHasErrors('ids');
    }

    public function test_legacy_archive_fingerprint_remains_restorable(): void
    {
        $f = $this->fixture(); extract($f);
        $b = $this->complete($f);
        $this->actingAs($admin)->delete(route('basts.destroy', $b), $this->confirmation())->assertRedirect();
        $archive = \Illuminate\Support\Facades\DB::table('bast_deletion_archives')->first();
        $crypt = \Illuminate\Support\Facades\Crypt::class;
        $payload = json_decode($crypt::decryptString($archive->payload), true, 512, JSON_THROW_ON_ERROR);
        $row = \Illuminate\Support\Facades\DB::table('assets')->where('id', $asset->id)->first();
        unset($row->category_id);
        $payload['schema'] = 1;
        $payload['assets'][0]['after'] = hash('sha256', json_encode([
            $row,
            \Illuminate\Support\Facades\DB::table('basts')->where('asset_id', $asset->id)->orderBy('id')->get()->all(),
            \Illuminate\Support\Facades\DB::table('asset_histories')->where('asset_id', $asset->id)->orderBy('id')->get()->all(),
        ], JSON_THROW_ON_ERROR));
        \Illuminate\Support\Facades\DB::table('bast_deletion_archives')->where('id', $archive->id)->update([
            'payload' => $crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)),
            'actor_user_id' => null, 'actor_snapshot' => null,
        ]);
        $this->post(route('basts.archives.restore', $archive->id), $this->confirmation(['confirmation' => 'PULIHKAN BAST']))
            ->assertRedirect(route('basts.archives'));
        $this->assertDatabaseHas('basts', ['id' => $b->id]);
        $this->assertDatabaseHas('bast_deletion_archives', ['id' => $archive->id, 'actor_user_id' => null, 'restored_user_id' => $admin->id]);
    }

    public function test_document_storage_health_detects_corrupt_evidence_without_mutating_it(): void
    {
        $f = $this->fixture(); extract($f);
        $b = app(BastWorkflow::class)->create($admin, $data);
        $bytes = '%PDF-1.4 fixture';
        $id = \Illuminate\Support\Facades\DB::table('bast_evidence')->insertGetId([
            'bast_id' => $b->id, 'kind' => 'draft', 'uploaded_by' => $admin->id,
            'mime' => 'application/pdf', 'size' => strlen($bytes), 'sha256' => hash('sha256', $bytes),
            'content' => base64_encode($bytes),
        ]);
        $this->artisan('asetra:document-storage', ['--verify' => true])->assertSuccessful();
        \Illuminate\Support\Facades\DB::table('bast_evidence')->where('id', $id)->update(['content' => 'corrupt!']);
        $this->artisan('asetra:document-storage', ['--verify' => true])->assertExitCode(1);
        $this->assertDatabaseHas('bast_evidence', ['id' => $id, 'content' => 'corrupt!']);
    }

    public function test_restore_refuses_asset_that_changed_after_deletion(): void
    {
        $f = $this->fixture(); extract($f);
        $b = $this->complete($f);
        $this->actingAs($admin)->delete(route('basts.destroy',$b), $this->confirmation())->assertRedirect();
        $archive = \Illuminate\Support\Facades\DB::table('bast_deletion_archives')->first();
        $asset->fresh()->update(['location'=>'Ruang baru']);
        $this->post(route('basts.archives.restore',$archive->id),$this->confirmation(['confirmation'=>'PULIHKAN BAST']))
            ->assertSessionHasErrors('ids');
        $this->assertDatabaseMissing('basts',['id'=>$b->id]);
        $this->assertDatabaseHas('bast_deletion_archives',['id'=>$archive->id,'restored_at'=>null]);
        $this->assertNull($asset->fresh()->holder_id);
    }

    public function test_reset_is_local_only_and_preserves_master_data_with_backup(): void
    {
        $f = $this->fixture(); extract($f);
        $this->complete($f);
        $payload = $this->confirmation(['confirmation'=>'RESET SEMUA BAST']);
        $this->actingAs($admin)->post(route('basts.reset'),$payload)->assertForbidden();
        $this->assertDatabaseCount('basts',1);
        $path = storage_path('framework/testing/bast-reset-'.Str::uuid());
        $originalStorage = storage_path();
        $originalEnv = app()->environment();
        // The TestCase guard has already verified this connection is SQLite :memory:.
        // Only change the environment label to exercise the local-only route.
        app()->instance('env','local');
        app()->useStoragePath($path);
        try {
            // Changing app()->environment() to local re-enables Laravel CSRF validation.
            // Use an explicit session token for every valid HTTP request, never bypass middleware.
            $csrf = Str::random(40);
            $this->actingAs($admin)->withSession(['_token'=>$csrf])
                ->post(route('basts.reset'),$payload)->assertStatus(419);
            $this->assertDatabaseCount('basts',1);
            $payload['_token'] = $csrf;
            $this->actingAs($responsible)->withSession(['_token'=>$csrf])
                ->post(route('basts.reset'),$payload)->assertForbidden();
            $this->assertDatabaseCount('basts',1);
            $this->actingAs($admin)->withSession(['_token'=>$csrf])
                ->post(route('basts.reset'),array_replace($payload,['confirmation'=>'SALAH']))->assertSessionHasErrors('confirmation');
            $this->assertDatabaseCount('basts',1);
            $this->withSession(['_token'=>$csrf])->post(route('basts.reset'),$payload)->assertRedirect(route('basts.index'));
            $files = glob($path.'/app/private/bast-reset-backups/*.json');
            $this->assertCount(1,$files);
            $backup = json_decode(file_get_contents($files[0]),true,512,JSON_THROW_ON_ERROR);
            $this->assertCount(1,$backup['basts']);
            $this->assertCount(1,$backup['asset_histories']);
            $this->assertSame($holder->id,$backup['asset_holders'][0]['holder_id']);
            $this->assertDatabaseCount('assets',1);
            $this->assertDatabaseCount('opds',2);
            $this->assertDatabaseCount('users',4);
            foreach ([$admin, $manager, $responsible, $holder] as $person) {
                $this->assertDatabaseHas('users', [
                    'id' => $person->id,
                    'email' => $person->email,
                    'role' => $person->role,
                    'opd_id' => $person->opd_id,
                ]);
            }
            $this->assertDatabaseCount('basts',0);
            $this->assertDatabaseCount('asset_histories',1);
            $this->assertDatabaseHas('audits',['action'=>'bast.reset']);
            $this->assertNotEmpty(Audit::where('action','bast.created')->get());
            $this->assertNull($asset->fresh()->holder_id);
        } finally {
            app()->instance('env',$originalEnv);
            app()->useStoragePath($originalStorage);
            File::deleteDirectory($path);
        }
    }
}
