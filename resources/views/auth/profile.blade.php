@extends('layout') @section('content')
    <h1>Profil & kata sandi</h1>
    <form method="post" action="{{ route('profile.password') }}" class="panel max-w-xl space-y-4">@csrf
        @method('PUT')<label>Kata sandi saat ini<input type="password" name="current_password" required
                autocomplete="current-password"></label><label>Kata sandi baru<input type="password" name="password"
                minlength="12" required autocomplete="new-password"></label><label>Konfirmasi kata sandi baru<input
                type="password" name="password_confirmation" required autocomplete="new-password"></label><button
            class="btn primary">Simpan</button></form>
@endsection
