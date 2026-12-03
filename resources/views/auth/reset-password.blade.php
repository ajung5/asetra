@extends('auth.password-shell')
@section('title', 'Atur kata sandi baru')
@section('form')
    <p class="text-slate-400">{{ App\Services\PasswordPolicy::HELP }}</p>
    <form method="post" action="{{ route('password.update', ['token' => $token], false) }}" class="login-fields">
        @csrf
        <label for="reset-email">Email terdaftar<input id="reset-email" name="email" type="email" maxlength="255" autocomplete="email" required value="{{ old('email', $email) }}"></label>
        <label for="reset-new">Kata sandi baru<input id="reset-new" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
        <label for="reset-confirmation">Konfirmasi kata sandi<input id="reset-confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
        <button class="btn primary login-submit w-full" type="submit">Simpan kata sandi <x-icon name="shield" /></button>
    </form>
    <p class="login-help"><a href="{{ route('password.request', [], false) }}" class="text-indigo-300 underline">Minta link reset baru</a></p>
@endsection
