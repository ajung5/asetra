@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>{{ $category->exists ? 'Edit kategori aset' : 'Tambah kategori aset' }}</h1>
            <p class="text-slate-500">Nama kategori digunakan pada pilihan aset dan filter inventaris.</p>
        </div>
        <a class="btn h-fit" href="{{ route('admin.categories.index') }}">Kembali</a>
    </div>
    <form class="panel" method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category->exists)
            @method('PUT')
        @endif
        <label>Nama kategori<input name="name" value="{{ old('name', $category->name) }}" maxlength="150" required></label>
        @if($category->exists)
            <p class="text-sm text-slate-500 mt-3">Perubahan nama akan memperbarui kategori pada aset terkait. Dokumen dan snapshot riwayat BAST lama tidak diubah.</p>
        @endif
        <button class="btn primary mt-4" type="submit">Simpan kategori</button>
    </form>
@endsection
