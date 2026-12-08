<?php
namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Opd;
use App\Models\User;
use App\Services\BastWorkflow;
use App\Services\ImportWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OpdCoordinatesTest extends TestCase
{
    use RefreshDatabase;

    private function actor(Opd $opd, string $name, array $functions = [], string $role = 'user'): User
    {
        return User::create(['name'=>$name,'email'=>strtolower($name).'@example.test', 'password'=>'Password12345!',
            'role'=>$role,'functions'=>$functions,'position'=>'Jabatan','active'=>true,'opd_id'=>$opd->id]);
    }

    public function test_opd_coordinates_saved_and_assets_with_inherited_coordinates_updated(): void
    {
        $opd=Opd::create(['name'=>'Unit A','address'=>'Alamat','latitude'=>-6.57,'longitude'=>107.76]);
        $admin=$this->actor($opd,'Admin',[],'admin');
        $asset=Asset::create(['uuid'=>(string)Str::uuid(),'inventory_id'=>'A01','code'=>'C','name'=>'Laptop',
            'category'=>'Komputer','brand'=>'Brand','condition'=>'Baik','location'=>'Ruang','unit'=>'Unit',
            'acquired_at'=>'2025-01-01','price'=>1,'opd_id'=>$opd->id,'coordinate_source'=>'opd',
            'latitude'=>-6.57,'longitude'=>107.76]);
        $this->actingAs($admin)->post(route('admin.opd'), ['id'=>$opd->id,'name'=>'Unit A','address'=>'Alamat',
            'phone'=>'','latitude'=>'-6,600000','longitude'=>'107,800000'])->assertRedirect();
        $this->assertEquals(-6.6,(float)$asset->fresh()->latitude);
        $this->assertEquals(107.8,(float)$asset->fresh()->longitude);
        $this->actingAs($admin)->put(route('assets.update',$asset), [
            'inventory_id'=>'A01','code'=>'C','name'=>'Laptop','category'=>'Komputer','brand'=>'Brand',
            'condition'=>'Baik','location'=>'Ruang','unit'=>'Unit','acquired_at'=>'2025-01-01',
            'price'=>'1','opd_id'=>$opd->id,'coordinate_source'=>'manual',
            'latitude'=>'-6.7','longitude'=>'107.9','show_map_on_qr'=>'1'
        ])->assertRedirect();
        $this->assertSame('manual',$asset->fresh()->coordinate_source);
        $this->actingAs($admin)->post(route('admin.opd'), ['id'=>$opd->id,'name'=>'Unit A','address'=>'Alamat',
            'latitude'=>'-6.8','longitude'=>'107.8'])->assertRedirect();
        $this->assertEquals(-6.7,(float)$asset->fresh()->latitude);
        $this->assertSame('manual',$asset->fresh()->coordinate_source);
    }

    public function test_handover_and_return_follow_target_opd_coordinates(): void
    {
        $owner=Opd::create(['name'=>'Pemilik','address'=>'Alamat','latitude'=>-6.57,'longitude'=>107.76]);
        $target=Opd::create(['name'=>'Penerima','address'=>'Alamat','latitude'=>-6.72,'longitude'=>107.92]);
        $manager=$this->actor($owner,'Manager',['manager']);
        $responsible=$this->actor($owner,'Responsible',['responsible']);
        $holder=$this->actor($target,'Holder',['holder']);
        $asset=Asset::create(['uuid'=>(string)Str::uuid(),'inventory_id'=>'X01','code'=>'C','name'=>'Printer',
            'category'=>'Elektronik','brand'=>'B','condition'=>'Baik','location'=>'Ruang','unit'=>'Unit',
            'acquired_at'=>'2025-01-01','price'=>1,'opd_id'=>$owner->id, 'coordinate_source'=>'manual',
            'latitude'=>-6.5,'longitude'=>107.5]);
        $work=app(BastWorkflow::class);
        $payload=['asset_id'=>$asset->id,'manager_id'=>$manager->id,'user_id'=>$holder->id,
            'responsible_id'=>$responsible->id,'holder_opd_id'=>$target->id,'type'=>'handover',
            'number'=>'BAST/01','occurred_at'=>'2025-02-01'];
        $b=$work->create($manager,$payload);
        $work->approve($holder,$b); $work->approve($responsible,$b);
        $this->assertEquals(-6.72,(float)$asset->fresh()->latitude);
        $this->assertSame('opd',$asset->fresh()->coordinate_source);
        $payload['type']='return'; $payload['number']='BAST/02';
        $return=$work->create($manager,$payload);
        $work->approve($holder,$return); $work->approve($responsible,$return);
        $this->assertEquals(-6.57,(float)$asset->fresh()->latitude);
        $this->assertNull($asset->fresh()->holder_id);
    }

    public function test_new_opd_template_has_coordinates_and_invalid_pair_is_rejected(): void
    {
        $opd=Opd::create(['name'=>'Induk','address'=>'Alamat']);
        $admin=$this->actor($opd,'Admin',[],'admin');
        $this->actingAs($admin);
        $workbook=app(ImportWorkbook::class)->template($admin,'opds');
        $this->assertSame(['nama_opd','alamat','telepon','latitude','longitude'],
            $workbook->getSheetByName('Data')->rangeToArray('A1:E1')[0]);
        $sheet=$workbook->getSheetByName('Data');
        foreach (['Unit Baru','Alamat','0260411318','-6.57',''] as $i=>$value) {
            $sheet->setCellValueExplicit([$i+1,2], $value, DataType::TYPE_STRING);
        }
        $tmp=tempnam(sys_get_temp_dir(),'asetra-opd-test-');
        try {
            (new Xlsx($workbook))->save($tmp);
            $response=$this->post(route('imports.store','opds'), ['file'=>new UploadedFile($tmp,'opds.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true)]);
            $response->assertSessionHas('import_report.imported',0);
            $this->assertDatabaseMissing('opds',['name'=>'Unit Baru']);
        } finally { $workbook->disconnectWorksheets(); @unlink($tmp); }
    }
}
