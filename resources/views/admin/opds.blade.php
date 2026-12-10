@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Manajemen Unit Kerja</h1>
            <p class="text-slate-500">Kelola perangkat daerah dan informasi kop dokumen BAST.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <a class="btn" href="{{ route('imports.form', 'opds') }}"><x-icon name="download" />Impor Excel</a>
            <a class="btn" href="{{ route('admin.opds.export', ['q' => $q, 'sort' => $sort, 'dir' => $dir]) }}"><x-icon name="download" />Ekspor CSV</a>
            <a class="btn primary" href="{{ route('admin.opds.create') }}"><x-icon name="plus" />Tambah Unit Kerja</a>
        </div>
    </div>
    <div class="panel !p-0 overflow-hidden">
        @include('admin.table-filter', [
            'listRoute' => 'admin.opds.index',
            'placeholder' => 'Nama, alamat, telepon Unit Kerja',
        ])
        <div class="asetra-table-wrap">
            <table class="w-full asetra-fit-table asetra-master-table">
                <thead><tr>
                    <th><a href="{{ route('admin.opds.index', ['q'=>$q,'per_page'=>$perPage,'sort'=>'name','dir'=>$sort === 'name' && $dir === 'asc' ? 'desc' : 'asc']) }}">Unit Kerja ↕</a></th>
                    <th>Jumlah</th><th>Koordinat</th><th>Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse($records as $opd)
                        <tr>
                            <td data-label="Unit Kerja"><strong>{{ $opd->name }}</strong><small class="asetra-cell-note">ID {{ $opd->id }}</small></td>
                            <td data-label="Jumlah"><span>{{ $opd->assets_count }} aset</span><small class="asetra-cell-note">{{ $opd->users_count + $opd->additional_users_count }} pengguna</small></td>
                            <td data-label="Koordinat">@if($opd->latitude !== null && $opd->longitude !== null)
                                <a class="asetra-coordinate-link" href="{{ 'https://www.google.com/maps/search/?api=1&query='.$opd->latitude.','.$opd->longitude }}" target="_blank" rel="noopener noreferrer">Buka titik lokasi ↗</a>
                                @else<span class="text-slate-500">Belum ada</span>@endif</td>
                            <td data-label="Aksi"><a class="btn" href="{{ route('admin.opds.edit', $opd) }}">Detail / Edit</a></td>
                        </tr>
                    @empty<tr class="asetra-empty-row"><td colspan="4" class="text-center">Tidak ada Unit Kerja sesuai filter.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination')
    </div>
@endsection
