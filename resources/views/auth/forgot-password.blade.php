@extends('auth.password-shell')
@section('title', 'Lupa kata sandi?')
@section('form')
    <p class="text-slate-400">Masukkan email akun Asetra. Kami akan mengirim link untuk mengatur kata sandi baru jika akun aktif dan terdaftar.</p>
    <form method="post" action="{{ route('password.email', [], false) }}" class="login-fields">
        @csrf
        <label for="reset-email">Email terdaftar<input id="reset-email" name="email" type="email" maxlength="255" autocomplete="email" required value="{{ old('email') }}"></label>
        <button class="btn primary login-submit w-full" type="submit">Kirim link reset <x-icon name="external" /></button>
    </form>
@endsection
