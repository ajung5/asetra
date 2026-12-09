<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk Asetra</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('asetra.version') }}">
    <link rel="stylesheet" href="{{ asset('css/asetra-dark.css') }}?v={{ config('asetra.version') }}">
    @if ($driver === 'turnstile')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/asetra-forms.css') }}?v={{ config('asetra.version') }}-forms1">
    <script src="{{ asset('js/asetra-forms.js') }}?v={{ config('asetra.version') }}-forms1" defer></script>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>
<body class="asetra-dark dark-login" data-theme="dark">
    <main class="login-shell">
        <section class="login-brand-panel" aria-labelledby="login-government-title">
            <div class="login-government">
                <img src="{{ asset('images/subang.png') }}" alt="Lambang Kabupaten Subang" width="68" height="77">
                <div><span>PEMERINTAH DAERAH</span><strong id="login-government-title">KABUPATEN SUBANG</strong><small>Manajemen aset perangkat daerah</small></div>
            </div>
            <div class="login-story">
                <p class="dark-eyebrow">ASETRA / INVENTARIS DIGITAL</p>
                <h1 id="login-brand-title">Setiap aset,<br> tercatat dengan baik.</h1>
                <p class="login-description">Sistem manajemen aset Pemerintah Kabupaten Subang untuk inventaris, serah terima, pengembalian, pengarsipan dokumen, dan pengelolaan siklus hidup barang.</p>
                <div class="login-feature-grid">
                    <div><span class="dark-iconbox"><x-icon name="box" /></span><span><strong>Inventaris aset</strong><small>Identitas dan QR pelacakan</small></span></div>
                    <div><span class="dark-iconbox green"><x-icon name="file" /></span><span><strong>Serah terima</strong><small>Persetujuan dan arsip BAST</small></span></div>
                    <div><span class="dark-iconbox blue"><x-icon name="history" /></span><span><strong>Lifecycle aset</strong><small>Riwayat dan status barang</small></span></div>
                </div>
            </div>
            <div class="login-brand-footer"><span>© {{ date('Y') }} Pemerintah Kabupaten Subang</span><span>ASETRA • WORKSPACE</span></div>
        </section>
        <section class="login-form-panel" aria-labelledby="login-title">
            <div class="login-form-inner">
                <a href="{{ url('/login') }}" class="brand dark-brand login-app-brand"><span class="brand-mark"><x-icon name="box" /></span><span><strong>asetra.</strong><small>MANAJEMEN ASET UNIT KERJA</small></span></a>
                <p class="dark-eyebrow">Akses sistem</p>
                <h2 id="login-title"><span class="login-desktop-welcome">Selamat datang.</span><span class="login-mobile-welcome">Selamat datang di</span></h2>
                <p class="login-form-sub">Masuk menggunakan akun Anda untuk mengelola inventaris perangkat daerah.</p>
                @if(session('status'))
                    <div class="dark-alert dark-alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="dark-alert dark-alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <form method="post" action="{{ route('login', [], false) }}" class="login-fields">
                    @csrf
                    <label for="login-email">Email<input id="login-email" name="email" type="email" required autocomplete="username" placeholder="nama@subang.go.id" value="{{ old('email') }}"></label>
                    <label for="login-password">Kata sandi<input id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></label>
                    @if ($driver === 'turnstile')
                        <div class="login-captcha"><div class="cf-turnstile" data-sitekey="{{ config('asetra.turnstile_site') }}" data-theme="dark" data-size="flexible"></div></div>
                    @elseif ($driver === 'math')
                        <input type="hidden" name="captcha_challenge" value="{{ $challenge }}">
                        <label for="login-captcha" class="login-math">Verifikasi keamanan <span class="login-equation">{{ $a }} + {{ $b }} =</span><input id="login-captcha" name="captcha" inputmode="numeric" required autocomplete="off" placeholder="Hasil penjumlahan"></label>
                    @else
                        <p role="alert">Konfigurasi verifikasi keamanan tidak valid. Hubungi pengelola aplikasi.</p>
                    @endif
                    <button @disabled(!in_array($driver, ['math', 'turnstile'], true)) class="btn primary login-submit w-full" type="submit">Masuk <x-icon name="external" /></button>
                </form>
                <p class="text-sm mt-4 text-right"><a class="text-indigo-300 underline" href="{{ route('password.request', [], false) }}">Lupa kata sandi?</a></p>
                <p class="login-help"><x-icon name="shield" /> Akses terbatas untuk akun yang terdaftar. Hubungi pengelola aplikasi apabila mengalami kendala.</p>
                <p class="login-version">Asetra v{{ config('asetra.version') }} · Pemerintah Kabupaten Subang</p>
            </div>
        </section>
    </main>
</body>
</html>
