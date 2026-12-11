<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Opd;
use App\Models\User;
use App\Services\AssetCoordinates;
use App\Services\ExcelImport;
use App\Services\ImportSchema;
use App\Services\ImportWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private Opd $opd;

    private Opd $otherOpd;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->opd = Opd::create(['name' => 'OPD A', 'address' => 'Subang']);
        $this->otherOpd = Opd::create(['name' => 'OPD B', 'address' => 'Subang']);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'Password12345', 'role' => 'admin', 'active' => true, 'opd_id' => $this->opd->id]);
        $this->manager = User::create(['name' => 'Pengelola', 'email' => 'manager@example.test', 'password' => 'Password12345', 'role' => 'user', 'functions' => ['manager'], 'active' => true, 'opd_id' => $this->opd->id]);
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $path) {
            @unlink($path);
        }
        parent::tearDown();
    }

    private function assetRow(array $overrides = []): array
    {
        return array_replace([
            'id_inventaris' => '0001', 'kode_barang' => '01.03.02', 'nama_aset' => 'Laptop',
            'kategori' => 'Komputer', 'merek' => 'Lenovo', 'serial' => '000000001234567890',
            'tanggal_perolehan' => '2026-01-15', 'harga' => '12500000.50', 'kondisi' => 'Baik',
            'lokasi' => 'Ruang administrasi', 'satuan' => 'Unit', 'opd_id' => (string) $this->opd->id,
        ], $overrides);
    }

    private function userRow(array $overrides = []): array
    {
        return array_replace([
            'nama' => 'Siti Rahma', 'email' => 'SITI@example.test', 'nip' => '00198501012010012001',
            'jabatan' => 'Pengelola Barang', 'fungsi' => 'pengelola,pengguna', 'opd_id' => (string) $this->opd->id,
            'password' => 'UnikPassword12345!', 'aktif' => '1',
        ], $overrides);
    }

    private function workbook(string $kind, array $rows, ?callable $modify = null): UploadedFile
    {
        $book = app(ImportWorkbook::class)->template($this->admin, $kind);
        $headers = array_keys(ImportSchema::columns($kind));
        foreach ($rows as $r => $row) {
            foreach ($headers as $c => $header) {
                if (array_key_exists($header, $row)) {
                    $book->getSheetByName('Data')->setCellValueExplicit([$c + 1, $r + 2], $row[$header], DataType::TYPE_STRING);
                }
            }
        }
        if ($modify) {
            $modify($book);
        }
        $path = tempnam(sys_get_temp_dir(), 'asetra-xlsx-');
        $this->files[] = $path;
        try {
            (new Xlsx($book))->setPreCalculateFormulas(false)->save($path);
        } finally {
            $book->disconnectWorksheets();
        }

        return new UploadedFile($path, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function upload(string $kind, UploadedFile $file)
    {
        return $this->from(route('imports.form', $kind))->post(route('imports.store', $kind), ['file' => $file])->assertStatus(302);
    }

    public function test_asset_import_preserves_identifiers_price_and_registered_history(): void
    {
        $file = $this->workbook('assets', [$this->assetRow(), $this->assetRow(['id_inventaris' => '0002', 'serial' => '', 'opd_id' => (string) $this->otherOpd->id])]);
        $this->upload('assets', $file)->assertRedirect(route('imports.form', 'assets'))->assertSessionHasNoErrors()
            ->assertSessionHas('import_report.imported', 2);
        $asset = Asset::where('inventory_id', '0001')->sole();
        $this->assertSame('000000001234567890', $asset->serial);
        $this->assertSame('12500000.50', $asset->price);
        $this->assertNull($asset->holder_id);
        $this->assertFalse($asset->archived);
        $this->assertDatabaseCount('asset_histories', 2);
        $this->assertSame('registered', AssetHistory::first()->event);
        $this->assertSame(2, Audit::where('action', 'asset.imported')->count());
        $this->assertDatabaseCount('basts', 0);
    }

    public function test_import_requires_master_category_and_normalizes_case(): void
    {
        $invalid = $this->workbook('assets', [$this->assetRow(['kategori' => 'Belum terdaftar'])]);
        $this->upload('assets', $invalid)->assertSessionHas('import_report.imported', 0)
            ->assertSessionHas('import_report.errors.0.column', 'kategori');
        $this->assertDatabaseCount('assets', 0);
        $valid = $this->workbook('assets', [$this->assetRow(['kategori' => ' komputer '])]);
        $this->upload('assets', $valid)->assertSessionHas('import_report.imported', 1);
        $this->assertDatabaseHas('assets', ['category' => 'Komputer']);
    }

    public function test_asset_import_accepts_previous_19_column_template_and_reads_opd_map(): void
    {
        $this->opd->update(['latitude' => '-6.571800', 'longitude' => '107.764400']);
        $legacy = $this->workbook('assets', [$this->assetRow()], function ($book) {
            $sheet = $book->getSheetByName('Data');
            $sheet->setDataValidation('Q2:Q501');
            $sheet->removeColumn('Q', 1);
            $sheet->setAutoFilter('A1:S501');
        });
        $this->upload('assets', $legacy)->assertSessionHas('import_report.imported', 1);
        $headers = array_keys(ImportSchema::columns('assets'));
        $this->assertCount(20, $headers);
        $this->assertNotContains('latitude', $headers);
        $this->assertNotContains('longitude', $headers);
        $row = $this->assetRow(['id_inventaris' => '0002', 'serial' => '', 'tampilkan_peta_qr' => 'Ya']);
        $this->upload('assets', $this->workbook('assets', [$row]))->assertSessionHas('import_report.imported', 1);
        $oldAsset = Asset::where('inventory_id', '0001')->sole();
        $newAsset = Asset::where('inventory_id', '0002')->sole();
        $this->assertFalse($oldAsset->show_map_on_qr);
        $this->assertNull($newAsset->latitude);
        $this->assertNull($newAsset->longitude);
        $this->assertTrue($newAsset->show_map_on_qr);
        $this->assertSame('-6.571800,107.764400', AssetCoordinates::maps($newAsset)['point']);
    }

    public function test_asset_import_rejects_old_coordinate_headers_and_invalid_public_map_choice(): void
    {
        $legacy = $this->workbook('assets', [$this->assetRow()], function ($book) {
            $sheet = $book->getSheetByName('Data');
            $sheet->setCellValue('U1', 'latitude');
            $sheet->setCellValue('V1', 'longitude');
        });
        $this->upload('assets', $legacy)->assertSessionHasErrors('file');
        $this->upload('assets', $this->workbook('assets', [$this->assetRow(['tampilkan_peta_qr' => 'invalid'])]))
            ->assertSessionHas('import_report.invalid_rows', 1)
            ->assertSessionHas('import_report.imported', 0);
        $this->assertDatabaseCount('assets', 0);
    }

    public function test_user_import_hashes_password_and_maps_functions_without_leaking_password(): void
    {
        $this->upload('users', $this->workbook('users', [$this->userRow()]))
            ->assertSessionHasNoErrors()->assertSessionHas('import_report.imported', 1);
        $user = User::where('email', 'siti@example.test')->sole();
        $this->assertSame('00198501012010012001', $user->nip);
        $this->assertSame('user', $user->role);
        $this->assertSame(['manager', 'holder'], $user->functions);
        $this->assertTrue(Hash::check('UnikPassword12345!', $user->password));
        $this->assertStringNotContainsString('UnikPassword12345!', json_encode(session()->all()));
        $this->assertStringNotContainsString('UnikPassword12345!', Audit::all()->toJson());
    }

    public function test_single_invalid_row_prevents_all_writes_and_report_identifies_excel_row(): void
    {
        $this->upload('assets', $this->workbook('assets', [
            $this->assetRow(), $this->assetRow(['id_inventaris' => '0002', 'serial' => '', 'harga' => 'Rp 1.000']),
        ]))->assertSessionHas('import_report.imported', 0)->assertSessionHas('import_report.invalid_rows', 1);
        $error = session('import_report.errors')[0];
        $this->assertSame(3, $error['row']);
        $this->assertSame('harga', $error['column']);
        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('asset_histories', 0);
        $this->assertDatabaseCount('audits', 0);
        $this->withCookie(config('session.cookie'), session()->getId())->get(route('imports.form', 'assets'))
            ->assertOk()->assertSee('Impor dibatalkan')->assertSee('harga');
    }

    public function test_duplicate_file_rows_and_existing_records_are_rejected_without_overwrite(): void
    {
        $this->upload('assets', $this->workbook('assets', [$this->assetRow(), $this->assetRow()]))
            ->assertSessionHas('import_report.imported', 0);
        $this->assertDatabaseCount('assets', 0);
        $this->upload('assets', $this->workbook('assets', [$this->assetRow()]))->assertSessionHas('import_report.imported', 1);
        $this->upload('assets', $this->workbook('assets', [$this->assetRow(['nama_aset' => 'Changed'])]))
            ->assertSessionHas('import_report.imported', 0);
        $this->assertSame('Laptop', Asset::sole()->name);
        $this->upload('users', $this->workbook('users', [$this->userRow(['email' => 'ADMIN@EXAMPLE.TEST'])]))
            ->assertSessionHas('import_report.imported', 0);
        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_manager_is_limited_to_own_opd_and_cannot_import_users(): void
    {
        $file = $this->workbook('assets', [$this->assetRow(['opd_id' => (string) $this->otherOpd->id])]);
        $this->actingAs($this->manager);
        $this->upload('assets', $file)->assertSessionHas('import_report.imported', 0);
        $this->assertDatabaseCount('assets', 0);
        $this->upload('assets', $this->workbook('assets', [$this->assetRow()]))->assertSessionHas('import_report.imported', 1);
        $this->get(route('imports.form', 'users'))->assertForbidden();
        $this->get(route('imports.template', 'users'))->assertForbidden();
        $this->post(route('imports.store', 'users'))->assertForbidden();
    }

    public function test_holder_responsible_and_guest_cannot_import(): void
    {
        foreach (['holder', 'responsible'] as $function) {
            $this->manager->update(['functions' => [$function]]);
            $this->actingAs($this->manager);
            foreach (['assets', 'users'] as $kind) {
                $this->get(route('imports.form', $kind))->assertForbidden();
                $this->get(route('imports.template', $kind))->assertForbidden();
                $this->post(route('imports.store', $kind))->assertForbidden();
            }
        }
        $this->post(route('logout'));
        $this->get(route('imports.form', 'assets'))->assertRedirect(route('login'));
    }

    public function test_template_download_contains_scoped_opds_and_text_format_with_blank_data(): void
    {
        foreach (['assets', 'users'] as $kind) {
            $this->get(route('imports.form', $kind))->assertOk()->assertSee('Unduh template Excel');
            $response = $this->get(route('imports.template', $kind))->assertOk();
            $bytes = $response->streamedContent();
            $this->assertStringStartsWith('PK', $bytes);
            $path = tempnam(sys_get_temp_dir(), 'asetra-template-');
            $this->files[] = $path;
            file_put_contents($path, $bytes);
            $book = (new XlsxReader)->load($path);
            $this->assertSame($kind === 'assets' ? ['Data', 'Panduan', 'Referensi Unit Kerja', 'Referensi Kategori'] : ['Data', 'Panduan', 'Referensi Unit Kerja'], $book->getSheetNames());
            $sheet = $book->getSheetByName('Data');
            $this->assertNull($sheet->getCell('A2')->getValue());
            $this->assertSame('@', $sheet->getStyle($kind === 'users' ? 'C2' : 'A2')->getNumberFormat()->getFormatCode());
            $book->disconnectWorksheets();
        }
        $book = app(ImportWorkbook::class)->template($this->manager, 'assets');
        $this->assertSame($this->opd->name, $book->getSheetByName('Referensi Unit Kerja')->getCell('B2')->getValue());
        $this->assertNull($book->getSheetByName('Referensi Unit Kerja')->getCell('B3')->getValue());
        $book->disconnectWorksheets();
    }

    public function test_formulas_and_numeric_nip_are_rejected_without_secret_values_in_report(): void
    {
        $file = $this->workbook('users', [$this->userRow()], function ($book) {
            $sheet = $book->getSheetByName('Data');
            $sheet->setCellValueExplicit('C2', 198501012010012001, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit('G2', '=1+1', DataType::TYPE_FORMULA);
        });
        $this->upload('users', $file)->assertSessionHas('import_report.imported', 0);
        $this->assertContains('nip', array_column(session('import_report.errors'), 'column'));
        $this->assertContains('password', array_column(session('import_report.errors'), 'column'));
        $this->assertDatabaseCount('users', 2);
    }

    public function test_invalid_function_password_and_opd_are_reported_per_column(): void
    {
        $this->upload('users', $this->workbook('users', [$this->userRow(['fungsi' => 'admin', 'password' => 'short', 'opd_id' => '99999'])]))
            ->assertSessionHas('import_report.imported', 0);
        $columns = array_column(session('import_report.errors'), 'column');
        foreach (['fungsi', 'password', 'opd_id'] as $column) {
            $this->assertContains($column, $columns);
        }
        $this->assertStringNotContainsString('short', json_encode(session('import_report')));
    }

    public function test_excel_dates_support_1900_and_1904_calendars(): void
    {
        foreach ([Date::CALENDAR_WINDOWS_1900, Date::CALENDAR_MAC_1904] as $calendar) {
            $previous = Date::getExcelCalendar();
            Date::setExcelCalendar($calendar);
            $serial = Date::formattedPHPToExcel(2026, 1, 15);
            Date::setExcelCalendar($previous);
            $file = $this->workbook('assets', [$this->assetRow(['id_inventaris' => (string) $calendar, 'serial' => ''])], function ($book) use ($calendar, $serial) {
                $book->setExcelCalendar($calendar);
                $book->getSheetByName('Data')->setCellValueExplicit('I2', $serial, DataType::TYPE_NUMERIC);
            });
            $this->upload('assets', $file)->assertSessionHas('import_report.imported', 1);
            $this->assertSame('2026-01-15', Asset::where('inventory_id', (string) $calendar)->sole()->acquired_at->toDateString());
        }
    }

    public function test_wrong_template_extra_privileged_column_empty_and_oversized_rows_are_rejected(): void
    {
        $this->upload('assets', $this->workbook('users', [$this->userRow()]))->assertSessionHasErrors('file');
        $this->upload('assets', $this->workbook('assets', []))->assertSessionHasErrors('file');
        $file = $this->workbook('users', [$this->userRow()], fn ($book) => $book->getSheetByName('Data')->setCellValue('I1', 'role'));
        $this->upload('users', $file)->assertSessionHasErrors('file');
        $file = $this->workbook('assets', [$this->assetRow()], fn ($book) => $book->getSheetByName('Data')->setCellValue('A502', 'too-many'));
        $this->upload('assets', $file)->assertSessionHasErrors('file');
        $this->upload('assets', UploadedFile::fake()->createWithContent('wrong.xlsx', '<html>not an xlsx</html>'))->assertSessionHasErrors('file');
        $this->upload('assets', UploadedFile::fake()->create('large.xlsx', 5121, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))->assertSessionHasErrors('file');
        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_blank_rows_are_skipped_and_headers_can_be_reordered(): void
    {
        $file = $this->workbook('assets', [[], $this->assetRow()], function ($book) {
            $sheet = $book->getSheetByName('Data');
            foreach ([1, 3] as $row) {
                $a = $sheet->getCell('A'.$row)->getValue();
                $b = $sheet->getCell('B'.$row)->getValue();
                $sheet->setCellValueExplicit('A'.$row, $b, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('B'.$row, $a, DataType::TYPE_STRING);
            }
        });
        $this->upload('assets', $file)->assertSessionHas('import_report.total', 1)->assertSessionHas('import_report.imported', 1);
        $this->assertSame('0001', Asset::sole()->inventory_id);
        $this->assertSame('01.03.02', Asset::sole()->code);
    }

    public function test_unsafe_archive_and_user_row_limit_are_rejected(): void
    {
        $file = $this->workbook('assets', [$this->assetRow()]);
        $zip = new \ZipArchive;
        $zip->open($file->getPathname());
        $zip->addFromString('xl/externalLinks/externalLink1.xml', '<externalLink/>');
        $zip->close();
        $this->upload('assets', $file)->assertSessionHasErrors('file');
        $file = $this->workbook('users', [$this->userRow()], fn ($book) => $book->getSheetByName('Data')->setCellValue('A102', 'too-many'));
        $this->upload('users', $file)->assertSessionHasErrors('file');
        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_write_failure_rolls_back_assets_history_and_audit(): void
    {
        $file = $this->workbook('assets', [$this->assetRow(), $this->assetRow(['id_inventaris' => '0002', 'serial' => ''])]);
        Asset::creating(function ($asset) {
            if ($asset->inventory_id === '0002') {
                throw new \RuntimeException('Simulated persistence failure');
            }
        });
        try {
            app(ExcelImport::class)->run($this->admin, 'assets', $file);
            $this->fail('Expected write failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated persistence failure', $e->getMessage());
        }
        $this->assertDatabaseCount('assets', 0);
        $this->assertDatabaseCount('asset_histories', 0);
        $this->assertDatabaseCount('audits', 0);
    }
}
