@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Manajemen Kategori Aset</h1>
            <p class="text-slate-500">Kelola kategori yang digunakan pada inventaris dan impor aset.</p>
        </div>
        <a class="btn primary h-fit" href="{{ route('admin.categories.create') }}"><x-icon name="plus" />Tambah kategori</a>
    </div>
    <div class="panel !p-0 overflow-hidden">
        @include('admin.table-filter', ['listRoute' => 'admin.categories.index', 'placeholder' => 'Nama kategori aset'])
        <div class="asetra-table-wrap">
            <table class="w-full asetra-fit-table">
                <thead><tr>
                    <th><a href="{{ route('admin.categories.index', ['q'=>$q,'per_page'=>$perPage,'dir'=>$dir === 'asc' ? 'desc' : 'asc']) }}">Nama kategori {{ $dir === 'asc' ? '↑' : '↓' }}</a></th>
                    <th>Jumlah aset</th><th>Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse($records as $category)
                        <tr>
                            <td data-label="Nama kategori"><strong>{{ $category->name }}</strong></td>
                            <td data-label="Jumlah aset">{{ $category->assets_count }} aset</td>
                            <td data-label="Aksi"><a class="btn" href="{{ route('admin.categories.edit', $category) }}"><x-icon name="edit" />Edit</a></td>
                        </tr>
                    @empty
                        <tr class="asetra-empty-row"><td colspan="3" class="text-center">Tidak ada kategori sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination')
    </div>
@endsection
