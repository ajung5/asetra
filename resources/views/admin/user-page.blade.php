@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>{{ $person->exists ? 'Edit pengguna' : 'Tambah pengguna' }}</h1>
            <p class="text-slate-500">
                {{ $person->exists ? 'Perbarui akun atau reset kata sandi.' : 'Siapkan akun dan fungsi pengguna.' }}</p>
        </div><a class="btn h-fit" href="{{ route('admin.users.index') }}">Kembali</a>
    </div>
    @if ($person->exists && $person->active)
        <section class="panel mb-4">
            <h2 class="font-semibold">Reset kata sandi melalui email</h2>
            <p class="text-sm text-slate-400 my-2">Link sekali pakai dikirim hanya ke email terdaftar: {{ $person->email }}. Berlaku 30 menit. Kata sandi lama tidak berubah sampai pengguna berhasil reset.</p>
            <form method="post" action="{{ route('admin.users.password-reset', $person) }}">
                @csrf<button class="btn" type="submit">Kirim link reset password</button>
            </form>
        </section>
    @endif
    @if ($opds->isEmpty())
        <div class="panel">Daftarkan Unit Kerja terlebih dahulu. <a class="btn" href="{{ route('admin.opds.create') }}">Tambah
                Unit Kerja</a></div>
    @else<section class="panel">@include('admin.user-form')</section>
    @endif
    <link rel="stylesheet" href="{{ asset('css/admin-opd-search.css') }}?v={{ config('asetra.version') }}-opd2">
    <script src="{{ asset('js/admin-opd-search.js') }}?v={{ config('asetra.version') }}-opd2" defer></script>
@endsection
