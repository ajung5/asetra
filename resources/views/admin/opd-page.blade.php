@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>{{ $opd->exists ? 'Edit Unit Kerja' : 'Tambah Unit Kerja' }}</h1>
            <p class="text-slate-500">Informasi ini digunakan pada kop BAST baru.</p>
        </div><a class="btn h-fit" href="{{ route('admin.opds.index') }}">Kembali</a>
    </div>
    <section class="panel">@include('admin.opd-form')</section>
@endsection
