<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\Access;
use App\Services\BastWorkflow;
use App\Services\ExcelImport;
use App\Services\ImportWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MultiOpdAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function user(Opd $opd, string $name, array $functions, string $role = 'user'): User
    {
        return User::create(['name' => $name, 'email' => $name.'@example.test', 'password' => 'TestingPassword123', 'role' => $role, 'active' => true, 'functions' => $functions, 'opd_id' => $opd->id, 'position' => 'Jabatan', 'nip' => null]);
    }

    private function asset(Opd $opd): Asset
    {
        return Asset::create(['uuid' => (string) Str::uuid(), 'inventory_id' => (string) Str::uuid(), 'code' => 'K', 'name' => 'Laptop', 'category' => 'Elektronik', 'brand' => 'Merek', 'acquired_at' => '2025-01-01', 'condition' => 'Baik', 'location' => 'Ruang', 'opd_id' => $opd->id]);
    }

    public function test_multi_opd_scope_and_bast_without_nip_use_assignment_position(): void
    {
        $a = Opd::create(['name'=>'A','address'=>'Alamat']);
        $b = Opd::create(['name'=>'B','address'=>'Alamat']);
        $c = Opd::create(['name'=>'C','address'=>'Alamat']);
        $admin = $this->user($a, 'admin', [], 'admin');
        $person = $this->user($a, 'person', ['manager']);
        $manager = $this->user($b, 'manager', ['manager']);
        $responsible = $this->user($b, 'responsible', ['responsible']);
        $assetA = $this->asset($a); $assetB = $this->asset($b); $assetC = $this->asset($c);
        $this->actingAs($admin)->post(route('admin.user'), ['id'=>$person->id,'name'=>$person->name,'email'=>$person->email,'role'=>'user','active'=>1,'opd_id'=>$a->id,'position'=>'Camat','functions'=>['manager'],'assignments_present'=>1,'assignments'=>[['opd_id'=>$b->id,'position'=>'Plt. Camat','functions'=>['holder']]]])->assertRedirect(route('admin.users.index'));
        $person->refresh();
        $this->assertTrue($person->hasFunctionInOpd('holder', $b->id));
        $this->assertFalse($person->hasFunctionInOpd('manager', $b->id));
        $this->assertTrue(Access::assets($person)->whereKey($assetA->id)->exists());
        $this->assertFalse(Access::assets($person)->whereKey($assetC->id)->exists());
        $this->actingAs($person)->get(route('assets.edit', $assetB))->assertForbidden();
        $workflow = app(BastWorkflow::class);
        $bast = $workflow->create($manager, ['number'=>'TEST/001','type'=>'handover','occurred_at'=>'2025-02-01','asset_id'=>$assetB->id,'manager_id'=>$manager->id,'user_id'=>$person->id,'responsible_id'=>$responsible->id]);
        $this->assertSame('Plt. Camat', $bast->snapshot['user']['position']);
        $this->assertNull($bast->snapshot['user']['nip']);
        foreach ([$manager,$person,$responsible] as $signer) $workflow->approve($signer,$bast);
        $this->assertSame($person->id,$assetB->fresh()->holder_id);
        $this->get(route('basts.pdf',$bast))->assertOk();
        $this->actingAs($admin)->post(route('admin.user'), ['id'=>$person->id,'name'=>$person->name,'email'=>$person->email,'role'=>'user','active'=>1,'opd_id'=>$a->id,'position'=>'Camat','functions'=>['manager'],'assignments_present'=>1])->assertStatus(422);
        $this->assertDatabaseCount('user_opd_assignments',1);
        $this->actingAs($person)->get(route('assets.show', $assetB))->assertOk();
        $this->get(route('assets.show', $assetC))->assertForbidden();
    }

    public function test_import_blank_nip_and_multiple_opd_ids(): void
    {
        $a = Opd::create(['name'=>'A','address'=>'Alamat']);
        $b = Opd::create(['name'=>'B','address'=>'Alamat']);
        $admin = $this->user($a,'admin',[],'admin');
        $book = app(ImportWorkbook::class)->template($admin,'users');
        foreach (['Nama','new@example.test','','Camat','pengguna',$a->id.','.$b->id,'TestingPassword123','1'] as $i=>$value) {
            $book->getSheetByName('Data')->setCellValueExplicit([$i+1,2],$value,DataType::TYPE_STRING);
        }
        $path = tempnam(sys_get_temp_dir(),'asetra-multi-');
        try {
            (new Xlsx($book))->save($path);
            $report = app(ExcelImport::class)->run($admin,'users',new UploadedFile($path,'users.xlsx',null,null,true));
            $this->assertSame(1,$report['imported']);
            $person=User::where('email','new@example.test')->sole();
            $this->assertNull($person->nip);
            $this->assertSame($a->id,$person->opd_id);
            $this->assertTrue($person->hasFunctionInOpd('holder',$b->id));
            $this->assertDatabaseCount('users',2);
        } finally {
            $book->disconnectWorksheets(); @unlink($path);
        }
    }
}
