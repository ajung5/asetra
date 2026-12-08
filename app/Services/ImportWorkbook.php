<?php

namespace App\Services;

use App\Models\User;
use App\Models\AssetCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

class ImportWorkbook {
    public function template(User $actor, string $kind): Spreadsheet {
        ImportSchema::authorize($actor, $kind);
        $book = new Spreadsheet();
        $columns = ImportSchema::columns($kind);
        $headers = array_keys($columns);
        $limit = ImportSchema::limit($kind);
        $data = $book->getActiveSheet()->setTitle('Data');
        foreach ($headers as $i => $header) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $data->setCellValueExplicit($col . '1', $header, DataType::TYPE_STRING);
            $data
                ->getColumnDimension($col)
                ->setWidth(
                    in_array($header, ['nama_aset', 'nama', 'email', 'kelengkapan', 'catatan', 'nama_opd', 'alamat'])
                        ? 32
                        : 24
                );
            $format = match ($header) {
                'harga' => '#,##0.00',
                'latitude', 'longitude' => '0.000000',
                'opd_id' => $kind === 'users' ? '@' : '0',
                'aktif' => '0',
                'tanggal_perolehan' => 'yyyy-mm-dd',
                default => '@'
            };
            $data
                ->getStyle($col . '2:' . $col . ($limit + 1))
                ->getNumberFormat()
                ->setFormatCode($format);
            if (in_array($header, ['latitude', 'longitude', 'tampilkan_peta_qr'], true)) {
                $this->coordinateValidation($data, $col . '2:' . $col . ($limit + 1), $header);
            }
        }
        $last = Coordinate::stringFromColumnIndex(count($headers));
        $this->header($data, 'A1:' . $last . '1');
        $data->freezePane('C2');
        $data->setAutoFilter('A1:' . $last . ($limit + 1));
        $guide = $book->createSheet()->setTitle('Panduan');
        $intro = [
            ['ASETRA — IMPOR ' . mb_strtoupper(ImportSchema::label($kind))],
            [
                'Isi sheet Data mulai baris 2. Jangan ubah nama sheet atau header. Contoh hanya ada di Panduan; tidak ikut diimpor.'
            ],
            ['Maksimal ' . $limit . ' baris dan 5 MB per file .xlsx. Semua baris harus valid sebelum data disimpan.'],
            ['Impor hanya menambah data. Duplikat dalam file atau database ditolak; tidak menimpa data lama.'],
            [
                match ($kind) {
                    'users' => 'Role selalu user. Password disimpan sebagai hash; jaga kerahasiaan file Excel.',
                    'opds' => 'Nama Unit Kerja harus unik. Telepon TEXT; koordinat opsional dan berpasangan.',
                    default => 'Aset masuk sebagai tersedia. Lokasi peta mengikuti Unit Kerja pemilik atau penerima BAST.'
                }
            ],
            ['Gunakan nilai biasa, bukan formula. NIP, kode, serial, IMEI, dan ID inventaris harus berupa TEXT.']
        ];
        foreach ($intro as $i => $line) {
            $row = $i + 1;
            $guide->mergeCells('A' . $row . ':D' . $row);
            $guide->setCellValueExplicit('A' . $row, $line[0], DataType::TYPE_STRING);
            $guide->getRowDimension($row)->setRowHeight($row === 1 ? 30 : 38);
        }
        $guide->fromArray([['Kolom', 'Wajib', 'Petunjuk', 'Contoh (jangan disalin tanpa disesuaikan)']], null, 'A8');
        $r = 9;
        foreach ($columns as $header => [, $required, $description, $example]) {
            foreach ([$header, $required ? 'Ya' : 'Tidak', $description, $example] as $i => $value) {
                if ($i === 3 && in_array($header, ['latitude', 'longitude'], true)) {
                    $guide->setCellValue([$i + 1, $r], (float) $example);
                    $guide->getStyle([$i + 1, $r])->getNumberFormat()->setFormatCode('0.000000');
                } else {
                    $guide->setCellValueExplicit([$i + 1, $r], $value, DataType::TYPE_STRING);
                }
            }
            $guide->getRowDimension($r++)->setRowHeight(48);
        }
        foreach (['A' => 24, 'B' => 12, 'C' => 70, 'D' => 42] as $col => $width) {
            $guide->getColumnDimension($col)->setWidth($width);
        }
        $guide
            ->getStyle('A1:D' . $r)
            ->getAlignment()
            ->setWrapText(true)
            ->setVertical('center');
        $this->header($guide, 'A1:D1');
        $this->header($guide, 'A8:D8');
        $guide->freezePane('A9');
        $opds = $book->createSheet()->setTitle('Referensi Unit Kerja');
        $opds->fromArray([['opd_id', 'Nama Unit Kerja']], null, 'A1');
        foreach (ImportSchema::opds($actor) as $i => $opd) {
            $opds->setCellValue('A' . ($i + 2), $opd->id);
            $opds->setCellValueExplicit('B' . ($i + 2), $opd->name, DataType::TYPE_STRING);
        }
        $opds->getColumnDimension('A')->setWidth(14);
        $opds->getColumnDimension('B')->setWidth(80);
        $opds->freezePane('A2');
        $this->header($opds, 'A1:B1');
        if ($kind === 'assets') {
            $categories = $book->createSheet()->setTitle('Referensi Kategori');
            $categories->setCellValue('A1', 'kategori');
            foreach (AssetCategory::names() as $i => $name) {
                $categories->setCellValueExplicit('A'.($i + 2), $name, DataType::TYPE_STRING);
            }
            $categories->getColumnDimension('A')->setWidth(60);
            $categories->freezePane('A2');
            $this->header($categories, 'A1:A1');
        }
        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function coordinateValidation(Worksheet $sheet, string $range, string $header): void {
        $validation = new DataValidation();
        $validation->setAllowBlank(true);
        $validation->setShowErrorMessage(true);
        $validation->setErrorStyle(DataValidation::STYLE_STOP);
        $validation->setError('Periksa rentang koordinat atau pilih Ya/Tidak.');
        if ($header === 'tampilkan_peta_qr') {
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setFormula1('"Ya,Tidak"');
            $validation->setShowDropDown(true);
        } else {
            $bound = $header === 'latitude' ? '90' : '180';
            $validation->setType(DataValidation::TYPE_DECIMAL);
            $validation->setOperator(DataValidation::OPERATOR_BETWEEN);
            $validation->setFormula1('-' . $bound);
            $validation->setFormula2($bound);
        }
        $sheet->setDataValidation($range, $validation);
    }

    private function header($sheet, string $range): void {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '065F46']],
            'alignment' => ['vertical' => 'center', 'wrapText' => true]
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);
    }

    /** Read values without evaluating formulas or trusting cached formula results. */
    public function read(UploadedFile $file, string $kind): array {
        $this->checkArchive($file->getPathname());
        $book = null;
        try {
            $reader = new Xlsx();
            $reader->setReadDataOnly(true)->setReadEmptyCells(false)->setLoadSheetsOnly('Data');
            $limit = ImportSchema::limit($kind);
            $headers = array_keys(ImportSchema::columns($kind));
            $info = collect($reader->listWorksheetInfo($file->getPathname()))->firstWhere('worksheetName', 'Data');
            if (!$info || $info['totalRows'] > $limit + 1 || $info['totalColumns'] > count($headers)) {
                throw ValidationException::withMessages([
                    'file' =>
                        'Gunakan sheet Data sesuai template, maksimal ' .
                        $limit .
                        ' baris data dan ' .
                        count($headers) .
                        ' kolom. Hapus baris/kolom berlebih lalu unggah kembali.'
                ]);
            }
            $reader->setReadFilter(
                new class ($limit + 1, count($headers)) implements IReadFilter {
                    public function __construct(private int $rows, private int $columns) {}

                    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool {
                        return $row <= $this->rows &&
                            Coordinate::columnIndexFromString($columnAddress) <= $this->columns;
                    }
                }
            );
            $book = $reader->load($file->getPathname());
            $sheet = $book->getSheetByName('Data');
            if (!$sheet) {
                throw new \RuntimeException('Missing Data sheet');
            }
            $actual = [];
            for ($i = 1; $i <= $info['totalColumns']; $i++) {
                $cell = $sheet->getCell([$i, 1]);
                $actual[] = $cell->getDataType() === DataType::TYPE_FORMULA ? '' : trim((string) $cell->getValue());
            }
            $expected = $headers;
            if ($kind === 'assets' && count($actual) !== count($headers)) {
                $expected = array_values(array_diff($headers, ['tampilkan_peta_qr']));
            } elseif ($kind === 'opds' && count($actual) !== count($headers)) {
                $expected = array_values(array_diff($headers, ['latitude', 'longitude']));
            }
            $sortedActual = $actual;
            sort($sortedActual);
            sort($expected);
            if ($sortedActual !== $expected) {
                throw ValidationException::withMessages([
                    'file' =>
                        'Header tidak sesuai template ' .
                        ImportSchema::label($kind) .
                        '. Unduh template yang sesuai dan jangan menghapus atau menambahkan kolom.'
                ]);
            }
            $rows = [];
            for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
                $values = [];
                $types = [];
                foreach ($actual as $i => $header) {
                    $cell = $sheet->getCell([$i + 1, $row]);
                    $types[$header] = $cell->getDataType();
                    $value = $cell->getValue();
                    $values[$header] = is_string($value) && $header !== 'password' ? trim($value) : $value;
                }
                if (count(array_filter($values, fn($v) => $v !== null && $v !== '')) > 0) {
                    $rows[] = ['row' => $row, 'values' => $values, 'types' => $types];
                }
            }
            if (!$rows) {
                throw ValidationException::withMessages(['file' => 'Sheet Data masih kosong. Isi data mulai baris 2.']);
            }

            return ['rows' => $rows, 'calendar' => $book->getExcelCalendar()];
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' =>
                    'File Excel tidak dapat dibaca. Simpan ulang sebagai .xlsx tanpa password atau formula, menggunakan template Asetra.'
            ]);
        } finally {
            $book?->disconnectWorksheets();
        }
    }

    private function checkArchive(string $path): void {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'File bukan dokumen .xlsx yang valid.']);
        }
        try {
            $total = 0;
            if ($zip->numFiles > 500) {
                throw new \RuntimeException();
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if (!$entry) {
                    throw new \RuntimeException();
                }
                $total += $entry['size'];
                if (
                    $entry['size'] > 8 * 1024 * 1024 ||
                    $total > 32 * 1024 * 1024 ||
                    preg_match('~vbaProject|externalLinks/|embeddings/~i', $entry['name'])
                ) {
                    throw new \RuntimeException();
                }
            }
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'file' =>
                    'Isi file terlalu besar atau memiliki makro/tautan eksternal. Gunakan template .xlsx dengan nilai biasa.'
            ]);
        } finally {
            $zip->close();
        }
    }
}
