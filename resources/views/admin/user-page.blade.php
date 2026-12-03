@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>{{ $person->exists ? 'Edit pengguna' : 'Tambah pengguna' }}</h1>
            <p class="text-slate-500">
                {{ $person->exists ? 'Perbarui akun atau reset kata sandi.' : 'Siapkan akun dan fungsi pengguna.' }}</p>
        </div><a class="btn h-fit" href="{{ route('admin.users.index') }}">Kembali</a>
    </div>
    @if ($opds->isEmpty())
        <div class="panel">Daftarkan Unit Kerja terlebih dahulu. <a class="btn" href="{{ route('admin.opds.create') }}">Tambah
                Unit Kerja</a></div>
    @else<section class="panel">@include('admin.user-form')</section>
    @endif
@endsection
