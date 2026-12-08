<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\User;
use App\Services\ImportWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MasterDataManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Opd $opd;

    protected function setUp(): void
    {
        parent::setUp();
        $this->opd = Opd::create(['name' => 'OPD Utama', 'address' => 'Alamat']);
        $this->admin = User::create(['name' => 'Administrator', 'email' => 'admin@example.test', 'password' => 'Password12345', 'role' => 'admin', 'active' => true, 'opd_id' => $this->opd->id]);
        $this->actingAs($this->admin);
    }

    private function upload(array $rows, bool $numericPhone = false)
    {
        $book = app(ImportWorkbook::class)->template($this->admin, 'opds');
        $sheet = $book->getSheetByName('Data');
        foreach ($rows as $i => $row) {
            foreach ($row as $j => $value) {
                $sheet->setCellValueExplicit([$j + 1, $i + 2], $value, $numericPhone && $j === 2 ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'asetra-opd-');
        try {
            (new Xlsx($book))->save($path);
            $file = new UploadedFile($path, 'opds.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            return $this->post(route('imports.store', 'opds'), ['file' => $file]);
        } finally {
            $book->disconnectWorksheets();
            unlink($path);
        }
    }

    public function test_separate_lists_forms_and_pagination_sorting(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $opd = Opd::create(['name' => sprintf('Unit %02d', $i), 'address' => 'Alamat']);
            User::create(['name' => sprintf('User %02d', $i), 'email' => "user{$i}@example.test", 'password' => 'Password12345', 'role' => 'user', 'opd_id' => $opd->id]);
        }
        $this->get(route('admin.users.index', ['sort' => 'name', 'dir' => 'desc', 'per_page' => 10]))->assertOk()
            ->assertSee('1–10 dari 13')->assertSee('Next')->assertSeeInOrder(['User 12', 'User 11']);
        $this->get(route('admin.users.index', ['sort' => 'name', 'dir' => 'desc', 'page' => 2]))->assertOk()->assertSee('11–13 dari 13');
        $this->get(route('admin.opds.index', ['sort' => 'name', 'dir' => 'desc', 'per_page' => 25]))->assertOk()->assertSeeInOrder(['Unit 12', 'Unit 11'])->assertSee('1–13 dari 13');
        $this->get(route('admin.users.index', ['sort' => 'opd', 'q' => 'Unit 12']))->assertOk()->assertSee('User 12')->assertSee('1–1 dari 1');
        $this->get(route('admin.opds.index', ['sort' => 'users_count', 'dir' => 'desc']))->assertOk();
        $this->get(route('admin.users.index', ['sort' => 'bad;sql', 'dir' => 'invalid', 'per_page' => 1000]))->assertOk()->assertSee('1–10 dari 13');
        $this->get(route('admin.users.create'))->assertOk();
        $this->get(route('admin.users.edit', $this->admin))->assertOk();
        $this->get(route('admin.opds.create'))->assertOk()->assertSee('Tambah Unit Kerja')->assertSee('Nama Unit Kerja');
        $this->get(route('admin.opds.edit', $this->opd))->assertOk();
        $this->get(route('admin'))->assertOk()->assertSee('Audit log');
    }

    public function test_opd_template_import_and_duplicate_rejection(): void
    {
        $this->get(route('imports.form', 'opds'))->assertOk()->assertSee('Unduh template Excel')->assertSee('Impor Unit Kerja dari Excel')->assertSee('Referensi Unit Kerja');
        $this->get(route('imports.template', 'opds'))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $book = app(ImportWorkbook::class)->template($this->admin, 'opds');
        $this->assertSame(['nama_opd', 'alamat', 'telepon', 'latitude', 'longitude'], $book->getSheetByName('Data')->rangeToArray('A1:E1')[0]);
        $this->assertNull($book->getSheetByName('Data')->getCell('A2')->getValue());
        $this->assertSame('@', $book->getSheetByName('Data')->getStyle('C2')->getNumberFormat()->getFormatCode());
        $book->disconnectWorksheets();
        $this->upload([['Unit Baru', 'Alamat baru', '0260411318']])->assertSessionHas('import_report.imported', 1);
        $this->assertDatabaseHas('opds', ['name' => 'Unit Baru', 'phone' => '0260411318']);
        $this->assertDatabaseHas('audits', ['action' => 'opd.imported']);
        $this->upload([['Unit Lain', 'Alamat', ''], ['unit baru', 'Tidak ditimpa', '']])->assertSessionHas('import_report.imported', 0);
        $this->upload([['Duplikat', 'Alamat', ''], ['DUPLIKAT', 'Alamat', '']])->assertSessionHas('import_report.imported', 0);
        $this->upload([['Tanpa alamat', '', '']])->assertSessionHas('import_report.imported', 0);
        $this->upload([['Telepon angka', 'Alamat', 260411318]], true)->assertSessionHas('import_report.imported', 0);
        $this->assertDatabaseCount('opds', 2);
    }

    public function test_admin_only_routes_and_manual_duplicate(): void
    {
        $this->from(route('admin.opds.create'))->post(route('admin.opd'), ['name' => 'opd utama', 'address' => 'Alamat'])->assertSessionHasErrors('name');
        $manager = User::create(['name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'Password12345', 'role' => 'user', 'functions' => ['manager'], 'opd_id' => $this->opd->id, 'active' => true]);
        $this->actingAs($manager);
        foreach (['admin', 'admin.users.index', 'admin.opds.index', 'admin.users.create', 'admin.opds.create'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('admin.users.edit', $this->admin))->assertForbidden();
        $this->get(route('admin.opds.edit', $this->opd))->assertForbidden();
        $this->get(route('imports.form', 'opds'))->assertForbidden();
        $this->get(route('imports.template', 'opds'))->assertForbidden();
        $this->post(route('imports.store', 'opds'))->assertForbidden();
    }
}
