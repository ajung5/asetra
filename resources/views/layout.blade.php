<!DOCTYPE html>
<html lang="id" data-asetra-user="{{ auth()->id() }}" class="asetra-workspace-root">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Asetra • Manajemen Aset</title>
    <script src="{{ asset('js/asetra-theme-init.js') }}?v={{ config('asetra.version') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('asetra.version') }}">
    <link rel="stylesheet" href="{{ asset('css/asetra-dark.css') }}?v={{ config('asetra.version') }}-asset-kpi3-detail2">
    <link rel="stylesheet" href="{{ asset('css/asetra-ui-responsive.css') }}?v={{ config('asetra.version') }}-workspace3-olive2-groups1-detail2">
    <link rel="stylesheet" href="{{ asset('css/asetra-forms.css') }}?v={{ config('asetra.version') }}-forms1">
    <script src="{{ asset('js/asetra-forms.js') }}?v={{ config('asetra.version') }}-forms1" defer></script>
    <link rel="stylesheet" href="{{ asset('css/admin-opd-search.css') }}?v={{ config('asetra.version') }}-opd3">
    <link rel="stylesheet" href="{{ asset('css/asetra-filters.css') }}?v={{ config('asetra.version') }}-filter1">
    <script src="{{ asset('js/admin-opd-search.js') }}?v={{ config('asetra.version') }}-opd3" defer></script>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    {{-- Leaflet hanya dimuat pada formulir Unit Kerja, bukan halaman publik QR. --}}
    @if (request()->routeIs('admin.opds.create', 'admin.opds.edit'))
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
        <link rel="stylesheet" href="{{ asset('css/asetra-coordinate-map.css') }}?v={{ config('asetra.version') }}">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous" defer></script>
    @endif
</head>
@php
    $actor = auth()->user();
    $transactionType = $type ?? ($bast->type ?? ($asset->holder_id ?? null ? 'return' : 'handover'));
    $isTransaction = request()->routeIs('basts.*');
    if (request()->routeIs('basts.returns')) {
        $transactionType = 'return';
    }
    if (request()->routeIs('basts.index')) {
        $transactionType = 'handover';
    }
    $menu = $isTransaction ? ($transactionType === 'return' ? 'returns' : 'handover') : 'inventory';
    if (
        request()->routeIs('admin.users.*') ||
        (request()->routeIs('imports.*') && request()->route('kind') === 'users')
    ) {
        $menu = 'users';
    }
    if (
        request()->routeIs('admin.opds.*') ||
        (request()->routeIs('imports.*') && request()->route('kind') === 'opds')
    ) {
        $menu = 'opds';
    }
    if (request()->routeIs('dashboard')) {
        $menu = 'dashboard';
    }
    if (request()->routeIs('assets.disposals.*', 'assets.lifecycle', 'assets.lifecycle.*')) {
        $menu = 'disposals';
    }
    if (request()->routeIs('admin.bast-presets.*')) {
        $menu = request()->route('type') === 'return' ? 'bap-presets' : 'bast-presets';
    }
    if (request()->routeIs('admin.categories.*')) {
        $menu = 'categories';
    }
    if (request()->routeIs('admin')) {
        $menu = 'audit';
    }
    if (request()->routeIs('profile')) {
        $menu = 'profile';
    }
    $menuLabels = [
        'dashboard' => 'Dashboard',
        'inventory' => 'Daftar Aset',
        'handover' => 'Serah Terima',
        'returns' => 'Pengembalian',
        'disposals' => 'Pemusnahan & Penghapusan',
        'users' => 'Pengguna',
        'opds' => 'Unit Kerja',
        'categories' => 'Kategori Aset',
        'bast-presets' => 'Preset BAST',
        'bap-presets' => 'Preset BAP',
        'audit' => 'Audit log',
        'profile' => 'Profil & kata sandi',
    ];
    $initials = collect(preg_split('/\s+/u', trim($actor->name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)
        ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<body class="asetra-dark asetra-workspace" data-theme="light">
    <a class="dark-skip" href="#workspace-main">Lewati ke konten</a>
    <div class="dark-shell">
        <aside class="dark-sidebar" id="asetra-sidebar">
            <div class="dark-brand-row">
                <a href="{{ route('dashboard') }}" class="brand dark-brand"><span class="brand-mark"><x-icon
                            name="box" /></span><span><strong>asetra.</strong><small>MANAJEMEN ASET
                            UNIT KERJA</small></span></a>
                <button type="button" id="asetra-sidebar-collapse" class="asetra-collapse-toggle"
                    title="Perkecil sidebar" aria-label="Perkecil sidebar" aria-expanded="true">
                    <span class="asetra-collapse-symbol" aria-hidden="true">«</span>
                </button>
                <button type="button" id="asetra-nav-toggle" class="btn dark-nav-toggle"
                    aria-controls="asetra-nav-content" aria-expanded="true" hidden>Menu <span
                        aria-hidden="true">☰</span></button>
            </div>
            <div class="dark-nav-content" id="asetra-nav-content">
                <nav aria-label="Navigasi utama" class="dark-nav">
                    <a class="nav {{ $menu === 'dashboard' ? 'active' : '' }}"
                        @if ($menu === 'dashboard') aria-current="page" @endif
                        href="{{ route('dashboard') }}"><x-icon name="grid" /><span>Dashboard</span></a>
                    <div class="asetra-nav-group" data-nav-group="workspace">
                        <button type="button" class="dark-nav-title asetra-nav-group-toggle" aria-expanded="true" aria-controls="asetra-nav-workspace"><span>Workspace</span><span class="asetra-nav-chevron" aria-hidden="true"></span></button>
                        <div class="asetra-nav-group-items" id="asetra-nav-workspace">
                            <a class="nav {{ $menu === 'inventory' ? 'active' : '' }}"
                                @if ($menu === 'inventory') aria-current="page" @endif
                                href="{{ route('assets.index') }}"><x-icon name="box" /><span>Daftar Aset</span></a>
                            <a class="nav {{ $menu === 'handover' ? 'active' : '' }}"
                                @if ($menu === 'handover') aria-current="page" @endif
                                href="{{ route('basts.index') }}"><x-icon name="external" /><span>Serah Terima</span></a>
                            <a class="nav {{ $menu === 'returns' ? 'active' : '' }}"
                                @if ($menu === 'returns') aria-current="page" @endif
                                href="{{ route('basts.returns') }}"><x-icon name="arrow-left" /><span>Pengembalian</span></a>
                            @if (App\Services\AssetLifecycle::canList($actor))
                                <a class="nav {{ $menu === 'disposals' ? 'active' : '' }}"
                                    @if ($menu === 'disposals') aria-current="page" @endif
                                    href="{{ route('assets.disposals.index') }}"><x-icon name="history" /><span>Pemusnahan &amp; Penghapusan</span></a>
                            @endif
                        </div>
                    </div>
                    @if ($actor->admin())
                        <div class="asetra-nav-group" data-nav-group="master">
                            <button type="button" class="dark-nav-title asetra-nav-group-toggle" aria-expanded="true" aria-controls="asetra-nav-master"><span>Master data</span><span class="asetra-nav-chevron" aria-hidden="true"></span></button>
                            <div class="asetra-nav-group-items" id="asetra-nav-master">
                                <a class="nav {{ $menu === 'users' ? 'active' : '' }}"
                                    @if ($menu === 'users') aria-current="page" @endif
                                    href="{{ route('admin.users.index') }}"><x-icon name="users" /><span>Pengguna</span></a>
                                <a class="nav {{ $menu === 'opds' ? 'active' : '' }}"
                                    @if ($menu === 'opds') aria-current="page" @endif
                                    href="{{ route('admin.opds.index') }}"><x-icon name="building" /><span>Unit Kerja</span></a>
                                <a class="nav {{ $menu === 'categories' ? 'active' : '' }}"
                                    @if ($menu === 'categories') aria-current="page" @endif
                                    href="{{ route('admin.categories.index') }}"><x-icon name="grid" /><span>Kategori Aset</span></a>
                                <a class="nav {{ $menu === 'bast-presets' ? 'active' : '' }}" @if ($menu === 'bast-presets') aria-current="page" @endif
                                    href="{{ route('admin.bast-presets.index', 'handover') }}"><x-icon name="file" /><span>Preset BAST</span></a>
                                <a class="nav {{ $menu === 'bap-presets' ? 'active' : '' }}" @if ($menu === 'bap-presets') aria-current="page" @endif
                                    href="{{ route('admin.bast-presets.index', 'return') }}"><x-icon name="file" /><span>Preset BAP</span></a>
                                <a class="nav {{ $menu === 'audit' ? 'active' : '' }}"
                                    @if ($menu === 'audit') aria-current="page" @endif
                                    href="{{ route('admin') }}"><x-icon name="history" /><span>Audit log</span></a>
                            </div>
                        </div>
                    @endif
                    <div class="asetra-nav-group" data-nav-group="account">
                        <button type="button" class="dark-nav-title asetra-nav-group-toggle" aria-expanded="true" aria-controls="asetra-nav-account"><span>Akun</span><span class="asetra-nav-chevron" aria-hidden="true"></span></button>
                        <div class="asetra-nav-group-items" id="asetra-nav-account">
                            <a class="nav {{ $menu === 'profile' ? 'active' : '' }}"
                                @if ($menu === 'profile') aria-current="page" @endif
                                href="{{ route('profile') }}"><x-icon name="shield" /><span>Profil & kata sandi</span></a>
                        </div>
                    </div>
                </nav>
                <div class="asetra-sidebar-tools">
                    <button type="button" id="asetra-theme-toggle" class="asetra-sidebar-tool"
                        aria-pressed="false" aria-label="Aktifkan mode gelap" title="Ganti tema">
                        <span class="asetra-theme-symbol" aria-hidden="true">☾</span>
                        <span class="asetra-sidebar-tool-label">Mode gelap</span>
                    </button>
                </div>
                <div class="dark-workspace">
                    <strong>{{ $actor->opd?->name ?? 'Seluruh Unit Kerja' }}</strong>
                    <span>Pemerintah Kabupaten Subang</span>
                    <small>Asetra v{{ config('asetra.version') }}</small>
                    <form method="post" action="{{ route('logout') }}" class="mt-3">@csrf<button
                            class="btn w-full"><x-icon name="logout" />Keluar</button></form>
                </div>
            </div>
        </aside>
        <div class="dark-main">
            <header class="dark-header">
                <div class="dark-crumb"><span>Workspace</span><span
                        aria-hidden="true">/</span><strong>{{ $menuLabels[$menu] }}</strong></div>
                <a class="dark-profile" href="{{ route('profile') }}" aria-label="Profil akun {{ $actor->name }}">
                    <span class="dark-avatar" aria-hidden="true">{{ $initials ?: 'A' }}</span>
                    <span
                        class="dark-profile-text"><strong>{{ $actor->name }}</strong><small>{{ $actor->admin() ? 'Admin aplikasi' : ($actor->functions ? implode(', ', $actor->functions) : 'Pengguna') }}</small></span>
                </a>
            </header>
            <main class="dark-content" id="workspace-main">
                @if (session('success'))
                    <div role="status" class="dark-alert dark-alert-success mb-5">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="dark-alert dark-alert-error mb-5">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
            <footer class="dark-footer"><span>© {{ date('Y') }} Asetra • Manajemen Aset
                    Unit Kerja</span><span>Pemerintah Kabupaten Subang · v{{ config('asetra.version') }}</span></footer>
        </div>
    </div>
    <script src="{{ asset('js/asetra-dark.js') }}?v={{ config('asetra.version') }}-groups2" defer></script>
</body>

</html>
