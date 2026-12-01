@extends('layout') @section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Setiap aset, tercatat dengan baik.</h1>
            <p class="text-slate-400">Inventaris, pengguna, dan pengadaan dalam satu tempat.</p>
        </div>
        @if (auth()->user()->admin() || auth()->user()->hasFunction('manager'))
            <div class="flex flex-wrap gap-2 items-center"><a class="btn h-fit"
                    href="{{ route('imports.form', 'assets') }}"><x-icon name="download" />Impor Excel</a><a
                    class="btn primary h-fit" href="{{ route('assets.create') }}"><x-icon name="plus" />Tambah aset</a>
            </div>
        @endif
    </div>
    <div class="grid md:grid-cols-3 gap-4 mb-6">
        <div class="panel">
            <p class="stat-label"><x-icon name="box" />Aset aktif</p><strong
                class="text-3xl">{{ $total }}</strong>
        </div>
        <div class="panel">
            <p class="stat-label"><x-icon name="building" />Nilai perolehan aktif</p><strong class="text-2xl">Rp
                {{ number_format($value, 0, ',', '.') }}</strong>
        </div>
        <div class="panel">
            <p class="stat-label"><x-icon name="history" />Aset nonaktif</p><strong class="text-3xl">{{ $inactiveTotal }}</strong>
            <p class="text-xs text-slate-500 mt-2">Arsip, koreksi, usulan dan BMD nonaktif</p>
        </div>
    </div>
    <div class="panel !p-0 overflow-hidden">
        <form class="p-5 flex flex-wrap items-end gap-3"><label class="flex-1 min-w-48">Pencarian<input name="q"
                    placeholder="Nama, ID, serial, pengguna" value="{{ request('q') }}"></label><label>Status<select
                    name="status">
                    <option value="">Semua</option>
                    <option value="available" @selected(request('status') === 'available')>Tersedia</option>
                    <option value="used" @selected(request('status') === 'used')>Digunakan</option>
                </select></label><label>Lifecycle<select name="lifecycle">
                    <option value="all" @selected(request('lifecycle') === 'all')>Semua lifecycle</option>
                    @foreach(App\Services\AssetLifecycle::STATES as $state => $label)
                        <option value="{{ $state }}" @selected(request('lifecycle', 'active') === $state)>{{ $label }}</option>
                    @endforeach
                </select></label><label>Kondisi<select name="condition">
                    <option value="">Semua</option>
                    @foreach (['Baik', 'Rusak ringan', 'Rusak berat'] as $c)
                        <option @selected(request('condition') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </label><label>Per halaman<select name="per_page">
                    @foreach ([10, 25, 50, 100] as $n)
                        <option @selected(request('per_page', 10) == $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </label><button class="btn primary">Terapkan</button><a class="btn"
                href="{{ route('assets.index') }}">Reset</a><a class="btn"
                href="{{ route('assets.export', request()->query()) }}"><x-icon name="download" />CSV</a></form>
        <form id="asset-label-form" method="post" action="{{ route('assets.labels') }}" target="_blank">@csrf<div
                class="overflow-auto">
                <table class="w-full asset-compact">
                    <thead>
                        <tr>
                            <th><label class="flex items-center gap-2"><input id="select-all-assets" class="!w-auto"
                                        type="checkbox" aria-label="Pilih semua aset pada halaman ini"
                                        @disabled($assets->isEmpty())></label></th>
                            @foreach ($fields as $field)
                                <th><a
                                        href="{{ request()->fullUrlWithQuery(['sort' => $field, 'dir' => request('sort') === $field && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => 1]) }}">{{ $field === 'holder_id' ? 'Pengguna / Status' : config('asset_fields.' . $field) }}
                                        {{ request('sort') === $field ? (request('dir') === 'asc' ? '↑' : '↓') : '↕' }}</a>
                                </th>
                            @endforeach
                            <th>
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $a)
                            <tr>
                                <td><input class="!w-auto" type="checkbox" name="ids[]" value="{{ $a->id }}"
                                        aria-label="Pilih {{ $a->inventory_id }}"></td>
                                <td>{{ $a->inventory_id }}<div class="text-xs text-slate-500">{{ $a->serial ?: '' }}</div></td>
                                <td><span class="asset-name"><x-asset-icon :asset="$a" /><span>{{ $a->name }}<small class="block text-slate-500">{{ $a->brand }} {{ $a->model }}</small></span></span></td>
                                <td>{{ $a->opd->name }}</td>
                                <td>@include('assets.status', ['asset' => $a])
                                    @if($a->holder)<div class="mt-1 text-xs">{{ $a->holder->name }}</div>@endif
                                </td>
                                <td>{{ $a->condition }}</td>
                                <td><a class="btn" data-asset-detail href="{{ route('assets.show', $a) }}">Detail</a></td>
                            </tr>@empty<tr>
                                <td colspan="7" class="text-center">Tidak ada aset sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 flex flex-wrap items-center gap-3"><button class="btn" type="submit"
                    id="print-selected-assets"><x-icon name="qr" />Cetak stiker terpilih · 5 × 3 cm</button><span
                    id="selected-asset-count" class="text-sm text-slate-500" aria-live="polite">0 aset dipilih</span><span
                    class="text-xs text-slate-500">Pilihan berlaku pada halaman ini (maks. 100 aset).</span></div>
        </form>
        <div class="border-t p-5">{{ $assets->links() }}</div>
    </div>
    <dialog id="asset-detail-dialog" class="asset-detail-dialog" aria-labelledby="asset-detail-heading">
        <div class="asset-dialog-header"><strong id="asset-detail-heading">Detail aset</strong><button type="button" class="btn" data-close-detail aria-label="Tutup detail aset">Tutup</button></div>
        <iframe id="asset-detail-frame" title="Detail aset dan riwayat pengguna"></iframe>
    </dialog>
    <link rel="stylesheet" href="{{ asset('css/asset-inventory.css') }}?v={{ config('asetra.version') }}">
    <script src="{{ asset('js/asset-detail.js') }}?v={{ config('asetra.version') }}" defer></script>
    <script src="{{ asset('js/asset-selection.js') }}?v={{ config('asetra.version') }}" defer></script>
@endsection
