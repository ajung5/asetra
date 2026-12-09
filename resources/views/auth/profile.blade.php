@extends('layout') @section('content')
    <div class="flex flex-wrap justify-between items-start gap-3 mb-5">
        <h1>Profil & kata sandi</h1>
        <a class="btn h-fit" href="{{ route('assets.index') }}"><x-icon name="arrow-left" />Kembali</a>
    </div>
    <form method="post" action="{{ route('profile.password') }}" class="panel max-w-xl space-y-4">@csrf
        @method('PUT')<label>Kata sandi saat ini<input type="password" name="current_password" required
                autocomplete="current-password"></label><label>Kata sandi baru<input type="password" name="password"
                minlength="12" maxlength="72" required autocomplete="new-password"><small class="text-slate-400">{{ App\Services\PasswordPolicy::HELP }}</small></label><label>Konfirmasi kata sandi baru<input
                type="password" name="password_confirmation" minlength="12" maxlength="72" required autocomplete="new-password"></label><button
            class="btn primary">Simpan</button></form>
@endsection
