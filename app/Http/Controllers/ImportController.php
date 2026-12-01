<?php

namespace App\Http\Controllers;

use App\Services\ExcelImport;
use App\Services\ImportSchema;
use App\Services\ImportWorkbook;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportController extends Controller {
    public function form(Request $request, string $kind) {
        ImportSchema::authorize($request->user(), $kind);

        return view('imports.form', [
            'kind' => $kind,
            'label' => ImportSchema::label($kind),
            'columns' => ImportSchema::columns($kind),
            'limit' => ImportSchema::limit($kind),
            'opds' => ImportSchema::opds($request->user())
        ]);
    }

    public function template(Request $request, string $kind, ImportWorkbook $workbook) {
        ImportSchema::authorize($request->user(), $kind);
        $book = $workbook->template($request->user(), $kind);

        return response()->streamDownload(
            function () use ($book): void {
                try {
                    new Xlsx($book)->save('php://output');
                } finally {
                    $book->disconnectWorksheets();
                }
            },
            'Template_Asetra_' . ucfirst(ImportSchema::label($kind)) . '.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store'
            ]
        );
    }

    public function store(Request $request, string $kind, ExcelImport $import) {
        ImportSchema::authorize($request->user(), $kind);
        $request->validate(
            ['file' => 'required|file|extensions:xlsx|mimes:xlsx|max:5120'],
            [
                'file.required' => 'Pilih file Excel terlebih dahulu.',
                'file.extensions' => 'Gunakan file Excel .xlsx.',
                'file.mimes' => 'File harus berupa dokumen Excel .xlsx yang valid.',
                'file.max' => 'Ukuran file maksimal 5 MB.'
            ]
        );
        $report = $import->run($request->user(), $kind, $request->file('file'));

        return redirect()->route('imports.form', $kind)->with('import_report', $report);
    }
}
