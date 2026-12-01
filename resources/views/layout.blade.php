<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Asetra • Manajemen Aset</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('asetra.version') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>

<body class="bg-slate-50 text-slate-700">
    <div class="lg:flex min-h-screen">
        <aside class="bg-white border-r p-6 lg:w-60 lg:fixed lg:inset-y-0"><a href="/"
                class="brand text-3xl font-bold text-emerald-900"><span class="brand-mark"><x-icon
                        name="box" /></span>asetra.</a>
            <p class="text-xs text-slate-400 mt-1 mb-8">MANAJEMEN ASET OPD</p>
            <nav class="flex flex-wrap lg:flex-col gap-2"><a class="nav" href="{{ route('assets.index') }}"><x-icon
                        name="grid" /><span>Inventaris & dashboard</span></a><a class="nav"
                    href="{{ route('basts.index') }}"><x-icon name="file" /><span>Serah Terima</span></a>
                <a class="nav" href="{{ route('basts.returns') }}"><x-icon name="file" /><span>Pengembalian</span></a>
                @if (auth()->user()->admin())
                    <span class="text-xs text-slate-400 mt-4">MASTER DATA</span><a
                        class="nav {{ request()->routeIs('admin.users.*') || (request()->routeIs('imports.*') && request()->route('kind') === 'users') ? 'bg-emerald-50 text-emerald-800' : '' }}"
                        href="{{ route('admin.users.index') }}"><x-icon name="users" /><span>Pengguna</span></a><a
                        class="nav {{ request()->routeIs('admin.opds.*') || (request()->routeIs('imports.*') && request()->route('kind') === 'opds') ? 'bg-emerald-50 text-emerald-800' : '' }}"
                        href="{{ route('admin.opds.index') }}"><x-icon name="building" /><span>OPD</span></a><a
                        class="nav {{ request()->routeIs('admin') ? 'bg-emerald-50 text-emerald-800' : '' }}"
                        href="{{ route('admin') }}"><x-icon name="history" /><span>Audit log</span></a>
                @endif
                <a class="nav" href="{{ route('profile') }}">
                    <x-icon name="shield" /><span>Profil & kata sandi</span></a>
            </nav>
            <div class="mt-8 text-xs">{{ auth()->user()->name }}<p class="text-slate-400 mt-2">
                    {{ auth()->user()->role }} · {{ implode(', ', auth()->user()->functions ?? []) }}</p>
                <form method="post" action="{{ route('logout') }}" class="mt-4">@csrf<button class="btn"><x-icon
                            name="logout" />Keluar</button></form>
            </div>
        </aside>
        <div class="flex-1 lg:ml-60 min-w-0">
            <header class="bg-white border-b px-8 py-5 text-sm">{{ auth()->user()->opd?->name ?? 'Seluruh OPD' }} <span
                    class="float-right text-slate-400">Inventaris yang terhubung</span></header>
            <main class="p-5 md:p-8 max-w-screen-2xl mx-auto">
                @if (session('success'))
                    <div role="status" class="bg-emerald-100 p-4 rounded-xl mb-5">{{ session('success') }}</div>
                    @endif @if ($errors->any())
                        <div role="alert" class="bg-red-50 text-red-700 p-4 rounded-xl mb-5">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif @yield('content')<footer
                        class="border-t mt-10 pt-5 text-xs text-slate-400 flex justify-between"><span>©
                            {{ date('Y') }} Asetra • Manajemen Aset
                            OPD</span><span>v{{ config('asetra.version') }}</span></footer>
            </main>
        </div>
    </div>
</body>

</html>
