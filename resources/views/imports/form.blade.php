@extends('layout')

@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Impor {{ $label }} dari Excel</h1>
            <p class="text-slate-500">Unduh template, isi data, lalu unggah file .xlsx.</p>
        </div>
        <a class="btn h-fit"
            href="{{ route(match ($kind) {'users' => 'admin.users.index','opds' => 'admin.opds.index',default => 'assets.index'}) }}">Kembali</a>
    </div>
    @php($report = session('import_report'))
    @if ($report && $report['kind'] === $kind)
        <section class="panel mb-6" role="status" aria-live="polite">
            <h2 class="text-xl font-semibold mb-4">
                {{ $report['imported'] ? 'Impor berhasil' : 'Impor dibatalkan — belum ada data disimpan' }}</h2>
            <p>{{ $report['total'] }} baris diperiksa · {{ $report['imported'] }} berhasil diimpor ·
                {{ $report['invalid_rows'] }} baris bermasalah.</p>
            @if ($report['errors'])
                <p class="mt-4">Perbaiki data di Excel, lalu unggah kembali seluruh file.</p>
                <div class="overflow-auto mt-4">
                    <table class="w-full">
                        <thead>
                            <tr>
                                <th>Baris Excel</th>
                                <th>Kolom</th>
                                <th>Perbaikan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['errors'] as $error)
                                <tr>
                                    <td>{{ $error['row'] }}</td>
                                    <td>{{ $error['column'] }}</td>
                                    <td>{{ $error['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($report['error_count'] > count($report['errors']))
                    <p class="mt-4">Menampilkan 100 dari {{ $report['error_count'] }} kesalahan. Perbaiki yang
                        ditampilkan, lalu unggah kembali.</p>
                @endif
            @endif
        </section>
    @endif
    <div class="grid xl:grid-cols-2 gap-6">
        <section class="panel">
            <h2 class="text-xl font-semibold mb-4">1. Siapkan file</h2>
            <p class="mb-4">Template berisi sheet Data yang siap diisi, panduan setiap kolom, dan ID Unit Kerja yang dapat Anda
                gunakan.</p>
            <a class="btn" href="{{ route('imports.template', $kind) }}"><x-icon name="download" />{{ 'Unduh template Excel' }}</a>
            <p class="mt-4 text-sm text-slate-500">Isi sheet Data mulai baris 2. Pertahankan header. Maksimal
                {{ $limit }} baris per unggahan. Gunakan nilai biasa, bukan formula.</p>
            <p class="mt-4 text-sm text-slate-500">
                {{ $kind === 'opds' ? 'Telepon/faks memakai format TEXT agar nol awal tidak hilang.' : 'NIP, ID inventaris, kode barang, serial, dan IMEI memakai format TEXT agar nol awal dan digit panjang tetap utuh.' }}
            </p>
        </section>
        <form class="panel space-y-5" method="post" action="{{ route('imports.store', $kind) }}"
            enctype="multipart/form-data">
            @csrf
            <h2 class="text-xl font-semibold">2. Unggah dan impor</h2>
            <label for="import-file">File Excel (.xlsx, maksimal 5 MB)</label>
            <input id="import-file" type="file" name="file"
                accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required
                aria-describedby="import-note">
            <p id="import-note" class="text-sm text-slate-500">Semua baris diperiksa sebelum penyimpanan. Jika satu baris
                tidak valid, seluruh impor dibatalkan. Data yang sudah ada tidak ditimpa.</p>
            @if ($kind === 'users')
                <p class="text-sm text-slate-500">Akun dibuat dengan role User. NIP boleh kosong. Isi opd_id sebagai TEXT,
                    misalnya 1,2,3 untuk beberapa Unit Kerja (ID pertama Unit Kerja utama). Jabatan dan fungsi yang berbeda dapat diatur
                    setelah impor. Isi password awal berbeda untuk setiap pengguna. Password tidak ditampilkan pada laporan
                    hasil.</p>
            @elseif($kind === 'opds')
                <p class="text-sm text-slate-500">ID Unit Kerja dibuat otomatis. Nama Unit Kerja yang sudah terdaftar tidak ditimpa. Impor
                    Unit Kerja terlebih dahulu sebelum pengguna atau aset.</p>
            @else
                <p class="text-sm text-slate-500">Aset masuk sebagai tersedia. Penetapan pengguna dilakukan melalui BAST
                    untuk mencatat riwayat serah terima.</p>
            @endif
            <button class="btn primary" type="submit">Validasi & impor {{ $label }}</button>
        </form>
    </div>
    <details class="panel mt-6">
        <summary class="font-semibold">Panduan kolom dan referensi Unit Kerja</summary>
        <div class="overflow-auto mt-4">
            <table class="w-full">
                <thead>
                    <tr>
                        <th>Kolom</th>
                        <th>Wajib</th>
                        <th>Petunjuk</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($columns as $header => [$field, $required, $instruction])
                        <tr>
                            <td>{{ $header }}</td>
                            <td>{{ $required ? 'Ya' : 'Tidak' }}</td>
                            <td>{{ $instruction }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <h2 class="text-xl font-semibold mt-6 mb-4">Referensi Unit Kerja</h2>
        <div class="overflow-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th>opd_id</th>
                        <th>Nama Unit Kerja</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($opds as $opd)
                        <tr>
                            <td>{{ $opd->id }}</td>
                            <td>{{ $opd->name }}</td>
                        </tr>
                    @empty<tr>
                            <td colspan="2">Belum ada Unit Kerja yang dapat digunakan. Hubungi admin untuk menyiapkan Unit Kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </details>
@endsection
