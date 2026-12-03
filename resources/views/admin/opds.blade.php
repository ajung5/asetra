@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Manajemen Unit Kerja</h1>
            <p class="text-slate-500">Kelola perangkat daerah dan informasi kop dokumen BAST.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <a class="btn" href="{{ route('imports.form', 'opds') }}"><x-icon name="download" />Impor Excel</a>
            <a class="btn primary" href="{{ route('admin.opds.create') }}"><x-icon name="plus" />Tambah Unit Kerja</a>
        </div>
    </div>
    <div class="panel !p-0 overflow-hidden">
        @include('admin.table-filter', [
            'listRoute' => 'admin.opds.index',
            'placeholder' => 'Nama, alamat, telepon Unit Kerja',
        ])
        <div class="overflow-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        @include('admin.table-head', ['listRoute' => 'admin.opds.index'])<th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $opd)
                        <tr>
                            <td>{{ $opd->id }}</td>
                            <td>{{ $opd->name }}</td>
                            <td>{{ $opd->address }}</td>
                            <td>{{ $opd->phone ?: '—' }}</td>
                            <td>{{ $opd->users_count + $opd->additional_users_count }}</td>
                            <td>{{ $opd->assets_count }}</td>
                            <td><a class="btn" href="{{ route('admin.opds.edit', $opd) }}">Edit</a></td>
                        </tr>
                    @empty<tr>
                            <td colspan="7" class="text-center">Tidak ada Unit Kerja sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination')
    </div>
@endsection
