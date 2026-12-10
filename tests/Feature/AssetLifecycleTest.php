<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\AssetDisposalEvidence;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssetLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner=Opd::create(['name'=>'Owner','address'=>'Alamat']);
        $other=Opd::create(['name'=>'Other','address'=>'Alamat']);
        $make=fn($name,$role,$functions,$opd)=>User::create(['name'=>$name,'email'=>$name.'@example.test','password'=>'TestingPassword123','role'=>$role,'active'=>true,'functions'=>$functions,'opd_id'=>$opd->id,'position'=>'Jabatan']);
        $admin=$make('admin','admin',[],$owner);
        $manager=$make('manager','user',['manager'],$owner);
        $reviewer=$make('reviewer','user',['responsible'],$owner);
        $holder=$make('holder','user',['holder'],$owner);
        $outsider=$make('outsider','user',['manager'],$other);
        $asset=Asset::create(['uuid'=>(string)Str::uuid(),'inventory_id'=>'LC-1','name'=>'Radio','code'=>'K','category'=>'Komunikasi','brand'=>'Test','acquired_at'=>'2025-01-01','condition'=>'Baik','location'=>'Ruang','opd_id'=>$owner->id]);
        return compact('admin','manager','reviewer','holder','outsider','asset');
    }

    private function action(User $u, Asset $a, string $action, array $data=[])
    {
        $proposal=AssetDisposal::where('asset_id',$a->id)->whereIn('status',['pending','verified'])->latest('id')->first();
        return $this->actingAs($u)->post(route('assets.lifecycle.update',[$a,$action]),array_merge(['reason'=>'Alasan pengujian lifecycle','revision'=>$a->fresh()->lifecycle_revision,'proposal_id'=>$proposal?->id],$data));
    }

    public function test_disposal_unit_filter_uses_searchable_dropdown(): void
    {
        extract($this->fixture());
        $this->actingAs($manager)->get(route('assets.disposals.index'))->assertOk()
            ->assertSee('id="disposal-opd" name="opd_id" data-opd-select', false)
            ->assertSee('Semua Unit Kerja')->assertSee('admin-opd-search.js');
    }

    public function test_archive_filters_and_restore_without_destroying_identity(): void
    {
        extract($this->fixture());
        $this->action($outsider,$asset,'archive')->assertForbidden();
        $this->action($holder,$asset,'archive')->assertForbidden();
        $this->actingAs($manager)->get(route('assets.lifecycle',$asset))->assertOk()->assertSee('Arsipkan aset');
        $this->action($manager,$asset,'archive')->assertRedirect();
        $this->assertSame('archived',$asset->fresh()->lifecycleState());
        $this->action($manager,$asset,'activate',['revision'=>0])->assertStatus(409);
        $this->assertTrue($asset->fresh()->archived);
        $this->get(route('assets.index'))->assertOk()->assertSee('LC-1');
        $this->get(route('assets.index',['lifecycle'=>'active']))->assertOk()->assertDontSee('LC-1');
        $this->get(route('assets.index',['lifecycle'=>'archived']))->assertOk()->assertSee('LC-1');
        $this->get(route('assets.edit',$asset))->assertStatus(422);
        $this->get(route('basts.create',$asset))->assertStatus(422);
        $this->get(route('track',$asset->uuid))->assertOk()->assertSee('Tidak aktif');
        $this->get(route('assets.show',$asset))->assertOk();
        $this->action($manager,$asset,'activate')->assertRedirect();
        $this->assertSame('active',$asset->fresh()->lifecycleState());
        $this->assertSame(2,AssetHistory::where('asset_id',$asset->id)->count());
        $this->assertDatabaseHas('audits',['action'=>'asset.lifecycle.activate','actor_id'=>$manager->id]);
    }

    public function test_correction_delete_restore_and_permanent_delete_are_separate(): void
    {
        extract($this->fixture());
        $this->action($manager,$asset,'delete')->assertRedirect();
        $this->assertSame('deleted',$asset->fresh()->lifecycleState());
        $this->action($manager,$asset,'purge',['confirmation'=>'HAPUS PERMANEN'])->assertForbidden();
        $this->action($manager,$asset,'restore')->assertRedirect();
        $this->assertSame('archived',$asset->fresh()->lifecycleState());
        $this->action($manager,$asset,'delete')->assertRedirect();
        $this->action($admin,$asset,'purge',['confirmation'=>'SALAH'])->assertSessionHasErrors('confirmation');
        $this->assertNotNull($asset->fresh());
        $this->action($admin,$asset,'purge',['confirmation'=>'HAPUS PERMANEN'])->assertRedirect(route('assets.index'));
        $this->assertNull($asset->fresh());
        $this->assertSame($asset->uuid,Audit::where('action','asset.lifecycle.purge')->sole()->data['uuid']);
        $this->assertCount(3,Audit::where('action','asset.lifecycle.purge')->sole()->data['histories']);
    }

    public function test_pending_and_completed_bast_prevent_unsafe_transitions(): void
    {
        extract($this->fixture());
        $w=app(BastWorkflow::class);
        $data=['asset_id'=>$asset->id,'user_id'=>$holder->id,'responsible_id'=>$reviewer->id,'number'=>'LC/B1','type'=>'handover','occurred_at'=>'2025-02-01'];
        $b=$w->create($manager,$data);
        $this->assertTrue($asset->fresh()->ever_bast);
        $this->action($manager,$asset,'archive')->assertStatus(422);
        $this->action($manager,$asset,'propose',['kind'=>'destruction'])->assertStatus(422);
        $w->approve($manager,$b);
        $this->action($manager,$asset,'archive')->assertStatus(422);
        $return=$w->create($manager,array_replace($data,['number'=>'LC/B2','type'=>'return','occurred_at'=>'2025-02-02']));
        $w->approve($manager,$return);
        $this->action($manager,$asset,'delete')->assertForbidden();
        $this->action($manager,$asset,'archive')->assertRedirect();
        $this->actingAs($admin)->delete(route('basts.destroy',$return),['confirmation'=>'HAPUS BAST','password'=>'TestingPassword123','reason'=>'Pengujian guard'])->assertSessionHasErrors();
        $this->assertDatabaseHas('basts',['id'=>$return->id,'status'=>'completed']);
        $this->assertNull($asset->fresh()->holder_id);
    }

    private function finalData(bool $photo = true): array
    {
        // Actual MIME signatures, not merely a user-supplied file extension.
        $data=['approval_number'=>'SK/01','minutes_number'=>'BA/01','performed_at'=>'2025-03-01','method'=>'Metode sesuai berita acara','operator'=>'Tim pelaksana','condition'=>'Rusak berat','confirmation'=>'CATAT PELAKSANAAN', 'document'=>UploadedFile::fake()->createWithContent('bukti.pdf',"%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n")];
        if ($photo) $data['photo']=UploadedFile::fake()->createWithContent('foto.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2ZkAAAAASUVORK5CYII='));
        return $data;
    }

    public function test_proposal_verification_finalization_evidence_and_administrative_disposal(): void
    {
        extract($this->fixture());
        $this->action($manager,$asset,'propose',['kind'=>'destruction'])->assertRedirect();
        $this->assertSame('disposal_pending',$asset->fresh()->lifecycleState());
        $this->action($manager,$asset,'verify')->assertForbidden();
        $this->action($outsider,$asset,'verify')->assertForbidden();
        $this->action($admin,$asset,'finalize',$this->finalData())->assertForbidden();
        $this->action($reviewer,$asset,'verify')->assertRedirect();
        $this->assertSame('disposal_verified',$asset->fresh()->lifecycleState());
        $this->action($reviewer,$asset,'finalize',$this->finalData())->assertForbidden();
        $this->action($admin,$asset,'finalize',$this->finalData(false))->assertSessionHasErrors('photo');
        $this->assertSame(0,AssetDisposalEvidence::count());
        $this->action($admin,$asset,'finalize',$this->finalData())->assertRedirect();
        $this->assertSame('destroyed',$asset->fresh()->lifecycleState());
        $this->assertSame(2,AssetDisposalEvidence::count());
        $e=AssetDisposalEvidence::where('kind','document')->sole();
        $url=route('assets.lifecycle.evidence',[$asset,$e->id]);
        $this->actingAs($outsider)->get($url)->assertForbidden();
        $this->actingAs($holder)->get($url)->assertForbidden();
        $res=$this->actingAs($manager)->get($url)->assertOk();
        $this->assertSame($e->sha256,hash('sha256',$res->getContent()));
        $this->assertStringContainsString('attachment',$res->headers->get('Content-Disposition'));
        $this->action($manager,$asset,'activate')->assertForbidden();
        $this->action($manager,$asset,'propose',['kind'=>'destruction'])->assertStatus(422);
        $this->action($manager,$asset,'propose',['kind'=>'disposal'])->assertRedirect();
        $this->action($reviewer,$asset,'verify')->assertRedirect();
        $this->action($admin,$asset,'finalize',array_replace($this->finalData(false),['performed_at'=>'2025-03-02']))->assertRedirect();
        $this->assertSame('disposed',$asset->fresh()->lifecycleState());
        $this->assertSame(2,AssetDisposal::where('status','finalized')->count());
        $this->actingAs($manager)->get(route('assets.lifecycle',$asset))->assertOk()->assertSee('BA/01');
        $this->get(route('basts.create',$asset))->assertStatus(422);
    }

    public function test_disposal_queue_scopes_rows_metrics_filters_and_actions(): void
    {
        extract($this->fixture());
        $second = $asset->replicate();
        $second->fill(['uuid'=>(string)Str::uuid(), 'inventory_id'=>'LC-OTHER',
            'name'=>'Router unit lain', 'opd_id'=>$outsider->opd_id])->save();

        $this->action($manager,$asset,'propose',['kind'=>'destruction'])->assertRedirect();
        $first = AssetDisposal::where('asset_id', $asset->id)->sole();
        $this->action($outsider,$second,'propose',['kind'=>'disposal'])->assertRedirect();
        $other = AssetDisposal::where('asset_id', $second->id)->sole();

        $url = route('assets.disposals.index');
        $this->actingAs($holder)->get($url)->assertForbidden();
        $this->get(route('assets.index'))->assertOk()->assertDontSee($url, false);
        $this->actingAs($manager)->get($url)->assertOk()->assertSee('LC-1')->assertDontSee('LC-OTHER')
            ->assertViewHas('summary', fn($summary) => $summary['pending'] === 1)
            ->assertViewHas('actions', []);
        $this->get(route('assets.disposals.index',['q'=>'LC-OTHER']))->assertOk()
            ->assertViewHas('records', fn($records) => $records->total() === 0);
        $this->get(route('assets.disposals.index',['opd_id'=>$outsider->opd_id]))->assertOk()
            ->assertViewHas('records', fn($records) => $records->total() === 0);
        $this->actingAs($reviewer)->get($url)->assertOk()->assertSee('#lifecycle-verify', false)
            ->assertViewHas('actions', fn($actions) => ($actions[$first->id] ?? null) === 'verify');
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('LC-OTHER')
            ->assertViewHas('summary', fn($summary) => $summary['pending'] === 2);
        $this->get(route('assets.disposals.index',['kind'=>'destruction']))->assertOk()
            ->assertViewHas('records', fn($records) => $records->total() === 1);
        $this->get(route('assets.lifecycle', ['asset'=>$asset,'proposal'=>$other->id]))->assertNotFound();

        $this->action($reviewer,$asset,'verify')->assertRedirect();
        $this->actingAs($admin)->get(route('assets.disposals.index',['status'=>'verified']))->assertOk()
            ->assertSee('#lifecycle-finalize', false)->assertViewHas('records', fn($records) => $records->total() === 1);
        $this->action($admin,$asset,'finalize',$this->finalData())->assertRedirect();
        $this->action($admin,$second,'reject')->assertRedirect();
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertViewHas('summary', fn($s) => $s['pending'] === 0 && $s['verified'] === 0 && $s['finalized'] === 1 && $s['rejected'] === 1)
            ->assertViewHas('finalized', ['destruction'=>1,'disposal'=>0])
            ->assertViewHas('actions', []);
        $this->get(route('assets.lifecycle', ['asset'=>$asset,'proposal'=>$first->id]))
            ->assertOk()->assertSee('id="disposal-'.$first->id.'"', false)->assertSee('BA/01');
        $reviewer->additionalAssignments()->create(['opd_id'=>$outsider->opd_id,'position'=>'Penanggung Jawab','functions'=>['responsible']]);
        $this->actingAs($reviewer)->get($url)->assertOk()->assertSee('LC-OTHER')
            ->assertViewHas('records', fn($records) => $records->total() === 2);
    }

    public function test_rejection_restores_previous_state_and_self_verification_is_blocked(): void
    {
        extract($this->fixture());
        $this->action($manager,$asset,'archive')->assertRedirect();
        $this->action($admin,$asset,'propose',['kind'=>'disposal'])->assertRedirect();
        $this->action($admin,$asset,'verify')->assertForbidden();
        $this->action($reviewer,$asset,'reject')->assertRedirect();
        $this->assertSame('archived',$asset->fresh()->lifecycleState());
        $this->assertDatabaseHas('asset_disposals',['asset_id'=>$asset->id,'status'=>'rejected']);
        $this->action($manager,$asset,'delete')->assertStatus(422);
    }
}
