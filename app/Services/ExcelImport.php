<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Audit;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ExcelImport {
    public function run(User $actor, string $kind, UploadedFile $file): array {
        ImportSchema::authorize($actor, $kind);
        $workbook = app(ImportWorkbook::class)->read($file, $kind);
        $allowedOpds = ImportSchema::opds($actor)->modelKeys();
        $columns = ImportSchema::columns($kind);
        $errors = [];
        $errorCount = 0;
        $invalidRows = [];
        $seen = [];
        $prepared = [];
        $add = function (int $row, string $column, string $message) use (&$errors, &$errorCount, &$invalidRows): void {
            $errorCount++;
            $invalidRows[$row] = true;
            if (count($errors) < 100) {
                $errors[] = compact('row', 'column', 'message');
            }
        };
        foreach ($workbook['rows'] as $row) {
            $data = [];
            foreach ($columns as $header => [$field]) {
                $value = $row['values'][$header] ?? null;
                $type = $row['types'][$header] ?? null;
                if (in_array($type, [DataType::TYPE_FORMULA, DataType::TYPE_ERROR], true)) {
                    $add($row['row'], $header, 'Gunakan nilai biasa, bukan formula atau error Excel.');
                    $value = null;
                }
                if (
                    in_array($header, ['nip', 'id_inventaris', 'kode_barang', 'serial', 'imei', 'telepon'], true) &&
                    $value !== null &&
                    $value !== '' &&
                    $type !== DataType::TYPE_STRING &&
                    $type !== DataType::TYPE_INLINE
                ) {
                    $add(
                        $row['row'],
                        $header,
                        'Kolom identitas harus TEXT. Periksa kembali digit asli sebelum mengunggah.'
                    );
                }
                if ($header === 'tanggal_perolehan' && (is_int($value) || is_float($value))) {
                    if ($value < 1 || $value > 2958465 || floor($value) != $value) {
                        $add($row['row'], $header, 'Tanggal Excel tidak valid; gunakan tanggal tanpa jam.');
                        $value = null;
                    } else {
                        $calendar = Date::getExcelCalendar();
                        try {
                            Date::setExcelCalendar($workbook['calendar']);
                            $value = Date::excelToDateTimeObject($value)->format('Y-m-d');
                        } finally {
                            Date::setExcelCalendar($calendar);
                        }
                    }
                }
                if ($header === 'fungsi') {
                    $tokens = array_map('trim', explode(',', mb_strtolower((string) $value)));
                    $value = array_values(
                        array_unique(array_map(fn($token) => ImportSchema::FUNCTIONS[$token] ?? $token, $tokens))
                    );
                } elseif ($header === 'tampilkan_peta_qr' && is_bool($value)) {
                    $value = (int) $value;
                } elseif ($value !== null && $value !== '') {
                    $value = (string) $value;
                } else {
                    $value = null;
                }
                $data[$field] = $value;
            }
            if ($kind === 'users') {
                $data['email'] = mb_strtolower($data['email'] ?? '');
                $data['opd_id'] = array_map('trim', explode(',', (string) ($data['opd_id'] ?? '')));
            } elseif ($kind === 'assets') {
                $data = AssetCoordinates::normalize($data);
                $provided = $data['latitude'] !== null || $data['longitude'] !== null;
                $data['coordinate_source'] = $provided ? 'manual' : 'opd';
                if (!$provided && is_numeric($data['opd_id'] ?? null)) {
                    $opd = Opd::find((int) $data['opd_id']);
                    if ($opd) {
                        $data = array_replace($data, AssetCoordinates::fromOpd($opd));
                    }
                }
            } elseif ($kind === 'opds') {
                $data = array_replace($data, \Illuminate\Support\Arr::only(
                    AssetCoordinates::normalize($data), ['latitude', 'longitude']
                ));
            }
            $validator = Validator::make(
                $data,
                $this->rules($kind, $allowedOpds),
                $kind === 'users' ? $this->messages() : [...$this->messages(), ...AssetCoordinates::messages()]
            );
            foreach ($validator->errors()->messages() as $field => $messages) {
                $base = explode('.', $field)[0];
                $header = array_search($base, array_column($columns, 0), true);
                $add($row['row'], array_keys($columns)[$header === false ? 0 : $header], implode(' ', $messages));
            }
            foreach (
                match ($kind) {
                    'users' => ['email'],
                    'opds' => ['name'],
                    default => ['inventory_id', 'serial']
                }
                as $key
            ) {
                if (!filled($data[$key] ?? null)) {
                    continue;
                }
                // Match case-insensitively so imports behave consistently across SQLite/MySQL collations.
                $value = mb_strtolower($data[$key]);
                $header = array_search($key, array_column($columns, 0), true);
                $label = array_keys($columns)[$header];
                if (isset($seen[$key][$value])) {
                    $add($row['row'], $label, 'Duplikat dengan baris ' . $seen[$key][$value] . ' dalam file ini.');
                } else {
                    $seen[$key][$value] = $row['row'];
                }
            }
            if (!isset($invalidRows[$row['row']])) {
                $prepared[] = $kind === 'assets' ? AssetCoordinates::rounded($data) : $data;
            }
        }
        $report = [
            'kind' => $kind,
            'total' => count($workbook['rows']),
            'imported' => 0,
            'invalid_rows' => count($invalidRows),
            'error_count' => $errorCount,
            'errors' => $errors
        ];
        if ($errors) {
            return $report;
        }
        try {
            DB::transaction(function () use ($prepared, $kind, $actor): void {
                foreach ($prepared as $data) {
                    if ($kind === 'users') {
                        $ids = $data['opd_id'];
                        $data['opd_id'] = (int) array_shift($ids);
                        $data['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
                        $user = User::create([...$data, 'role' => 'user']);
                        PasswordResetService::revoke($user);
                        foreach ($ids as $id) {
                            $user
                                ->additionalAssignments()
                                ->create([
                                    'opd_id' => (int) $id,
                                    'position' => $data['position'],
                                    'functions' => $data['functions']
                                ]);
                        }
                        Audit::create([
                            'actor_id' => $actor->id,
                            'action' => 'user.imported',
                            'data' => ['user' => $user->id]
                        ]);
                    } elseif ($kind === 'opds') {
                        $opd = Opd::create(AssetCoordinates::rounded($data));
                        Audit::create([
                            'actor_id' => $actor->id,
                            'action' => 'opd.imported',
                            'data' => ['opd' => $opd->id]
                        ]);
                    } else {
                        $asset = Asset::create([
                            ...$data,
                            'uuid' => (string) Str::uuid(),
                            'holder_id' => null,
                            'archived' => false
                        ]);
                        AssetHistory::create([
                            'asset_id' => $asset->id,
                            'event' => 'registered',
                            'snapshot' => [
                                'before' => null,
                                'after' => $asset->toArray(),
                                'actor' => $actor->name,
                                'source' => 'excel'
                            ]
                        ]);
                        Audit::create([
                            'actor_id' => $actor->id,
                            'action' => 'asset.imported',
                            'data' => ['asset' => $asset->id]
                        ]);
                    }
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            // A concurrent upload can create a duplicate after validation. Never expose SQL or cell values.
            return [
                ...$report,
                'error_count' => 1,
                'errors' => [
                    [
                        'row' => '—',
                        'column' => 'file',
                        'message' =>
                            'Data dengan identitas yang sama baru saja tersimpan. Seluruh impor dibatalkan; periksa duplikat lalu unggah ulang.'
                    ]
                ]
            ];
        }

        return [...$report, 'imported' => count($prepared)];
    }

    private function rules(string $kind, array $opds): array {
        if ($kind === 'opds') {
            return [
                'name' => [
                    'required',
                    'string',
                    'max:150',
                    function ($attribute, $value, $fail) {
                        if (Opd::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($value)])->exists()) {
                            $fail('Nama Unit Kerja sudah terdaftar.');
                        }
                    }
                ],
                'address' => 'required|string|max:400',
                'phone' => 'nullable|string|max:100',
                ...\Illuminate\Support\Arr::only(AssetCoordinates::rules(), ['latitude', 'longitude'])
            ];
        }
        if ($kind === 'users') {
            return [
                'name' => 'required|string|max:150',
                'email' => [
                    'required',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email'),
                    function ($attribute, $value, $fail) {
                        if (User::whereRaw('LOWER(email) = ?', [mb_strtolower($value)])->exists()) {
                            $fail('Email sudah terdaftar.');
                        }
                    }
                ],
                'nip' => 'nullable|string|max:30',
                'position' => 'required|string|max:150',
                'functions' => 'required|array|min:1|max:3',
                'functions.*' => 'required|in:manager,holder,responsible',
                'opd_id' => 'required|array|min:1|max:21',
                'opd_id.*' => ['required', 'integer', 'distinct', Rule::in($opds)],
                'password' => ['required', ...PasswordPolicy::rules()],
                'active' => 'required|boolean'
            ];
        }
        $rules = [];
        foreach (['code', 'name', 'category', 'brand', 'location', 'unit'] as $field) {
            $rules[$field] = 'required|string|max:150';
        }
        foreach (['model', 'imei', 'source', 'vendor', 'document'] as $field) {
            $rules[$field] = 'nullable|string|max:150';
        }
        foreach (['accessories', 'note'] as $field) {
            $rules[$field] = 'nullable|string|max:1500';
        }
        foreach (['inventory_id' => 100, 'serial' => 150] as $field => $max) {
            $rules[$field] = [
                $field === 'serial' ? 'nullable' : 'required',
                'string',
                'max:' . $max,
                Rule::unique('assets', $field),
                function ($attribute, $value, $fail) use ($field) {
                    if (Asset::whereRaw('LOWER(' . $field . ') = ?', [mb_strtolower($value)])->exists()) {
                        $fail('Identitas sudah terdaftar.');
                    }
                }
            ];
        }
        $rules['acquired_at'] = 'required|date_format:Y-m-d|before_or_equal:today';
        $rules['price'] = ['required', 'regex:/^\d{1,16}(\.\d{1,2})?$/'];
        $rules['condition'] = 'required|in:Baik,Rusak ringan,Rusak berat';
        $rules['opd_id'] = ['required', 'integer', Rule::in($opds)];

        return [...$rules, ...AssetCoordinates::rules()];
    }

    private function messages(): array {
        return [
            'required' => 'Kolom wajib diisi.',
            'string' => 'Gunakan teks.',
            'email' => 'Format email tidak valid.',
            'unique' => 'Identitas sudah terdaftar.',
            'max' => 'Panjang atau jumlah nilai melebihi batas pada panduan.',
            'min' => 'Nilai belum memenuhi batas minimum pada panduan.',
            'in' => 'Nilai tidak termasuk pilihan yang diizinkan.',
            'integer' => 'Gunakan bilangan bulat.',
            'boolean' => 'Gunakan 1 (aktif) atau 0 (nonaktif).',
            'array' => 'Format daftar fungsi tidak valid.',
            'date_format' => 'Gunakan tanggal Excel atau YYYY-MM-DD.',
            'before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'regex' => 'Gunakan angka rupiah tanpa pemisah ribuan, maksimal 16 digit dan 2 desimal.',
            'opd_id.in' => 'Unit Kerja tidak ditemukan atau berada di luar hak akses akun ini.',
            'password.mixed' => 'Password harus berisi huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus berisi angka.',
            'password.symbols' => 'Password harus berisi simbol.'
        ];
    }
}
