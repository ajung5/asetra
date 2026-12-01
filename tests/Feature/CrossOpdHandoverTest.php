<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CrossOpdHandoverTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = Opd::create(['name'=>'Pemilik','address'=>'Alamat']);
        $target = Opd::create(['name'=>'Penerima','address'=>'Alamat']);
        $other = Opd::create(['name'=>'Lain','address'=>'Alamat']);
        $person = fn ($opd, $name, $functions, $role = 'user') => User::create(['name'=>$name,'email'=>$name.'@example.test','password'=>'TestingPassword123','role'=>$role,'opd_id'=>$opd->id,'functions'=>$functions,'position'=>'Jabatan','active'=>true]);
        $manager = $person($owner,'Manager',['manager']);
        $responsible = $person($owner,'Responsible',['responsible']);
        $recipient = $person($other,'Recipient',['manager']);
        $recipient->additionalAssignments()->create(['opd_id'=>$target->id,'position'=>'Plt. Camat','functions'=>['holder']]);
        $outsider = $person($target,'Outsider',['manager']);
        $admin = $person($owner,'Admin',[],'admin');
        $make = fn ($n) => Asset::create(['uuid'=>(string) Str::uuid(),'inventory_id'=>$n,'code'=>'K','name'=>'Laptop','category'=>'Komputer','brand'=>'Test','acquired_at'=>'2025-01-01','condition'=>'Baik','location'=>'Ruang','opd_id'=>$owner->id]);
        $asset = $make('INV-X'); $unrelated = $make('INV-Y');
        return compact('owner','target','other','manager','responsible','recipient','outsider','admin','asset','unrelated');
    }

    private function payload(array $f, string $type='handover', string $number='CROSS/001'): array
    {
        return ['asset_id'=>$f['asset']->id,'manager_id'=>$f['manager']->id,'user_id'=>$f['recipient']->id,'responsible_id'=>$f['responsible']->id,'holder_opd_id'=>$f['target']->id,'type'=>$type,'number'=>$number,'occurred_at'=>'2025-02-01'];
    }

    public function test_cross_opd_handover_return_and_ownership(): void
    {
        $f=$this->fixture(); extract($f);
        $this->actingAs($manager)->get(route('basts.create',$asset))->assertOk()->assertSee('Penerima')->assertSee('Plt. Camat');
        $workflow=app(BastWorkflow::class);
        $b=$workflow->create($manager,$this->payload($f));
        $this->assertSame($target->id,$b->holderOpdId());
        $this->assertSame('Plt. Camat',$b->snapshot['user']['position']);
        $this->assertSame($owner->id,$b->snapshot['opd']['id']);
        $workflow->approve($manager,$b); $workflow->approve($recipient,$b);
        $this->assertNull($asset->fresh()->holder_id);
        $workflow->approve($responsible,$b);
        $this->assertSame($owner->id,$asset->fresh()->opd_id);
        $this->assertSame($recipient->id,$asset->fresh()->holder_id);
        $this->assertSame($target->id,$asset->fresh()->holderOpdId());
        $this->actingAs($recipient)->get(route('assets.show',$asset))->assertOk()->assertSee('Penerima');
        $this->get(route('assets.edit',$asset))->assertForbidden();
        $this->get(route('assets.show',$unrelated))->assertForbidden();
        $this->get(route('basts.show',$b))->assertOk()->assertSee('OPD pengguna');
        $this->get(route('basts.pdf',$b))->assertOk();
        $this->actingAs($outsider)->get(route('assets.show',$asset))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.user'),['id'=>$recipient->id,'name'=>$recipient->name,'email'=>$recipient->email,'role'=>'user','active'=>1,'opd_id'=>$other->id,'position'=>'Jabatan','functions'=>['manager'],'assignments_present'=>1])->assertStatus(422);
        $this->actingAs($manager)->post(route('basts.store'),array_replace($this->payload($f,'return','CROSS/002'),['holder_opd_id'=>$other->id]))->assertStatus(422);
        $return=$workflow->create($manager,$this->payload($f,'return','CROSS/003'));
        foreach ([$manager,$recipient,$responsible] as $signer) $workflow->approve($signer,$return);
        $this->assertNull($asset->fresh()->holder_id);
        $this->assertNull($asset->fresh()->holderOpdId());
        $this->assertSame($owner->id,$asset->fresh()->opd_id);
        $this->actingAs($recipient)->get(route('assets.show',$asset))->assertForbidden();
        $this->get(route('basts.show',$b))->assertOk();
    }

    public function test_forged_recipient_opd_and_foreign_manager_are_rejected(): void
    {
        $f=$this->fixture(); extract($f);
        $this->actingAs($manager)->post(route('basts.store'),array_replace($this->payload($f),['holder_opd_id'=>$other->id]))->assertStatus(422);
        $this->actingAs($outsider)->post(route('basts.store'),array_replace($this->payload($f),['manager_id'=>$outsider->id]))->assertForbidden();
        $this->assertDatabaseCount('basts',0);
    }

    public function test_label_selection_markup_and_server_scope(): void
    {
        $f=$this->fixture(); extract($f);
        $this->actingAs($manager)->get(route('assets.index'))->assertOk()->assertSee('id="select-all-assets"',false)->assertSee('id="selected-asset-count"',false)->assertSee('js/asset-selection.js')->assertSeeInOrder(['Impor Excel','Tambah aset']);
        $this->post(route('assets.labels'),['ids'=>[$asset->id,$unrelated->id]])->assertOk();
        $this->actingAs($outsider)->post(route('assets.labels'),['ids'=>[$asset->id]])->assertForbidden();
        $this->actingAs($manager)->post(route('assets.labels'),['ids'=>range(1,101)])->assertSessionHasErrors('ids');
    }
}
