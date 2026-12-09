<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>@yield('title') | Asetra</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('asetra.version') }}">
    <link rel="stylesheet" href="{{ asset('css/asetra-dark.css') }}?v={{ config('asetra.version') }}">
    <link rel="stylesheet" href="{{ asset('css/asetra-forms.css') }}?v={{ config('asetra.version') }}-forms1">
    <script src="{{ asset('js/asetra-forms.js') }}?v={{ config('asetra.version') }}-forms1" defer></script>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>
<body class="asetra-dark dark-login" data-theme="dark">
    <main class="login-shell" style="grid-template-columns:minmax(0,1fr)">
        <section class="login-form-panel" aria-labelledby="reset-title">
            <div class="login-form-inner">
                <div class="login-government" style="margin-bottom:24px">
                    <img src="{{ asset('images/subang.png') }}" alt="Lambang Kabupaten Subang" width="68" height="77">
                    <div><span>PEMERINTAH DAERAH</span><strong>KABUPATEN SUBANG</strong></div>
                </div>
                <div class="brand dark-brand" style="padding:0;margin-bottom:24px"><span class="brand-mark"><x-icon name="box" /></span><span><strong>asetra.</strong><small>MANAJEMEN ASET UNIT KERJA</small></span></div>
                <h1 id="reset-title" class="text-2xl font-bold">@yield('title')</h1>
                @if (session('status'))
                    <div class="dark-alert dark-alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="dark-alert dark-alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                @yield('form')
                <p class="login-help"><a href="{{ route('login', [], false) }}" class="text-indigo-300 underline">Kembali ke halaman login</a></p>
                <p class="login-version">Asetra v{{ config('asetra.version') }} · Pemerintah Kabupaten Subang</p>
            </div>
        </section>
    </main>
</body>
</html>
