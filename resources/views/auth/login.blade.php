<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk Asetra</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('asetra.version') }}">
    @if (config('asetra.captcha') === 'turnstile')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>

<body class="bg-emerald-950 min-h-screen flex items-center justify-center p-5">
    <main class="bg-white rounded-2xl p-8 w-full max-w-md">
        <h1 class="brand text-4xl font-bold text-emerald-900"><span class="brand-mark"><x-icon
                    name="box" /></span>asetra.</h1>
        <p class="my-5 text-slate-500">Masuk untuk mengelola inventaris OPD.</p>
        @foreach ($errors->all() as $error)
            <p class="text-red-700 mb-3">{{ $error }}</p>
        @endforeach
        <form method="post" action="/login" class="space-y-4">
            @csrf<label>Email<input name="email" type="email" required autocomplete="username"
                    value="{{ old('email') }}"></label><label>Kata sandi<input name="password" type="password" required
                    autocomplete="current-password"></label>
            @if (config('asetra.captcha') === 'turnstile')
                <div class="cf-turnstile" data-sitekey="{{ config('asetra.turnstile_site') }}"></div>
            @else<label>Verifikasi: {{ $a }} + {{ $b }} =<input name="captcha"
                        inputmode="numeric" required autocomplete="off"></label>
            @endif
            <button class="btn primary w-full">Masuk</button>
        </form>
        <p class="text-xs text-slate-400 mt-6">Asetra v{{ config('asetra.version') }}</p>
    </main>
</body>

</html>
