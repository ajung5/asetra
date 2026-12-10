@extends('layout') @section('content')
    <div class="dark-hero">
        <div>
            <p class="dark-eyebrow">Asetra / Inventaris</p><h1>Daftar aset</h1>
            <p class="text-slate-400">Kelola inventaris, penggunaan, dan siklus hidup aset.</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <a class="btn h-fit" href="{{ route('dashboard', request()->only(['q', 'category', 'status', 'lifecycle', 'condition', 'opd_id'])) }}"><x-icon name="grid" />Dashboard sesuai filter</a>
            @if (auth()->user()->admin() || auth()->user()->hasFunction('manager'))
                <a class="btn h-fit"
                    href="{{ route('imports.form', 'assets') }}"><x-icon name="download" />Impor Excel</a><a
                    class="btn primary h-fit" href="{{ route('assets.create') }}"><x-icon name="plus" />Tambah aset</a>
            @endif
        </div>
    </div>
    <div class="panel dark-list-panel">
        <div class="dark-table-head"><div><h2>Daftar inventaris</h2><p>Telusuri aset berdasarkan kategori, status, dan lifecycle.</p></div><a class="btn" href="{{ route('assets.export', request()->query()) }}"><x-icon name="download" />CSV</a></div>
        @include('assets.filters', ['filterRoute' => 'assets.index', 'showPerPage' => true])
        <form id="asset-label-form" method="post" action="{{ route('assets.labels') }}" target="_blank">@csrf
            <div class="asetra-table-wrap">
                <table class="w-full asset-compact asetra-fit-table asetra-asset-table">
                    <thead><tr>
                        <th class="asetra-choice-col"><input id="select-all-assets" class="!w-auto" type="checkbox"
                            aria-label="Pilih semua aset pada halaman ini" @disabled($assets->isEmpty())></th>
                        <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'dir' => request('sort') === 'name' && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => 1]) }}">Nama Aset {{ request('sort') === 'name' ? (request('dir') === 'asc' ? '↑' : '↓') : '↕' }}</a></th>
                        <th scope="col"><a href="{{ request()->fullUrlWithQuery(['sort' => 'category', 'dir' => request('sort') === 'category' && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => 1]) }}">Kategori {{ request('sort') === 'category' ? (request('dir') === 'asc' ? '↑' : '↓') : '↕' }}</a></th>
                        <th scope="col"><a href="{{ request()->fullUrlWithQuery(['sort' => 'serial', 'dir' => request('sort') === 'serial' && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => 1]) }}">Serial Number {{ request('sort') === 'serial' ? (request('dir') === 'asc' ? '↑' : '↓') : '↕' }}</a></th>
                        <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'opd_id', 'dir' => request('sort') === 'opd_id' && request('dir') === 'asc' ? 'desc' : 'asc', 'page' => 1]) }}">Unit Kerja {{ request('sort') === 'opd_id' ? (request('dir') === 'asc' ? '↑' : '↓') : '↕' }}</a></th>
                        <th>Status</th>
                        <th class="asetra-action-col">Detail</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($assets as $a)
                            <tr>
                                <td class="asetra-choice-col" data-label="Pilih"><input class="!w-auto" type="checkbox" name="ids[]"
                                    value="{{ $a->id }}" aria-label="Pilih {{ $a->inventory_id }}"></td>
                                <td data-label="Nama Aset"><div class="asetra-cell-primary"><x-asset-icon :asset="$a" /><span class="asetra-cell-text"><strong>{{ $a->name }}</strong>
                                    <small>ID {{ $a->inventory_id }} · {{ $a->brand }} {{ $a->model }}</small></span></div></td>
                                <td data-label="Kategori"><span class="asset-category-badge">{{ $a->category ?: '—' }}</span></td>
                                <td data-label="Serial Number"><span class="asset-serial-number">{{ filled($a->serial) ? $a->serial : '—' }}</span></td>
                                <td data-label="Unit Kerja"><span class="asetra-clip-two" title="{{ $a->opd->name }}">{{ $a->opd->name }}</span></td>
                                <td data-label="Status">@include('assets.status', ['asset' => $a])
                                    @if($a->holder)<small class="asetra-cell-note">{{ $a->holder->name }}</small>@endif</td>
                                <td data-label="Aksi" class="asetra-action-col"><a class="btn" data-asset-detail href="{{ route('assets.show', $a, false) }}">Detail</a></td>
                            </tr>
                        @empty
                            <tr class="asetra-empty-row"><td colspan="7" class="text-center">Tidak ada aset sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="asset-label-toolbar">
                <div class="asset-label-controls">
                    <label class="asset-label-format" for="asset-label-format">
                        <span>Format stiker</span>
                        <select id="asset-label-format" name="format" aria-label="Format stiker">
                            <option value="official">Kartu inventaris · 7 × 4 cm</option>
                            <option value="compact">QR ringkas · 2,5 × 2,5 cm</option>
                        </select>
                    </label>
                    <button class="btn" type="submit" id="print-selected-assets">
                        <x-icon name="qr" />Cetak stiker terpilih
                    </button>
                </div>
                <div class="asset-label-summary">
                    <span id="selected-asset-count" aria-live="polite">0 aset dipilih</span>
                    <span class="asset-label-hint">Pilihan berlaku pada halaman ini (maks. 100 aset).</span>
                </div>
            </div>
        </form>
        <div class="dark-pagination">@include('admin.pagination', ['records'=>$assets])</div>
    </div>
    <dialog id="asset-detail-dialog" class="asset-detail-dialog" aria-labelledby="asset-detail-heading">
        <div class="asset-dialog-header"><strong id="asset-detail-heading">Detail aset</strong><button type="button" class="btn" data-close-detail aria-label="Tutup detail aset"><x-icon name="arrow-left" />Kembali</button></div>
        <div id="asset-detail-content" class="p-5" aria-busy="false"></div>
    </dialog>
    <link rel="stylesheet" href="{{ asset('css/asset-inventory.css') }}?v={{ config('asetra.version') }}-serial1-detail2">
    <script src="{{ asset('js/asset-detail.js') }}?v={{ config('asetra.version') }}-detail2" defer></script>
    <script src="{{ asset('js/asset-selection.js') }}?v={{ config('asetra.version') }}" defer></script>
@endsection
