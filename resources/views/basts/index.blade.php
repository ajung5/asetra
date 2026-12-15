@extends('layout')
@section('content')
    <link rel="stylesheet" href="{{ asset('css/bast-management.css') }}?v={{ config('asetra.version') }}">
    @php
        $admin = auth()->user()->admin();
    @endphp
    <div class="dark-hero">
        <div>
            <p class="dark-eyebrow">Asetra / {{ $type === 'return' ? 'Pengembalian' : 'Serah Terima' }}</p>
            <h1>{{ $type === 'return' ? 'Pengembalian aset' : 'Serah terima aset' }}</h1>
            <p>Pantau persetujuan transaksi dan kelengkapan dokumen bertanda tangan. Buat transaksi dari daftar aset yang dapat diajukan.</p>
        </div>
        <a class="btn primary" href="{{ route('basts.choose', ['type' => $type]) }}">Buat {{ $type === 'return' ? 'BAP' : 'BAST' }}</a>
        <a class="btn" href="{{ route('basts.report', ['type' => $type, ...$filters]) }}"><x-icon name="download" />Ekspor
            laporan CSV</a>
        @if ($admin)
            <a class="btn" href="{{ route('basts.archives') }}">Arsip penghapusan BAST/BAP</a>
        @endif
        @if ($canReset && $type === 'handover')
            <button type="button" class="btn bast-danger" data-bast-open="bast-reset-dialog">Reset seluruh BAST</button>
        @endif
    </div>
    @include('basts.report')
    <section class="panel dark-list-panel">
        <div class="dark-table-head">
            <div>
                <h2>Daftar {{ $type === 'return' ? 'pengembalian' : 'serah terima' }}</h2>
                <p>Kelola transaksi dan dokumen pendukung.</p>
            </div>
        </div>
        <form method="get" class="dark-filter dark-report-filter asetra-filter-toolbar">
            <label class="asetra-filter-search">Pencarian<input type="search" name="q" maxlength="150" placeholder="Cari nomor, aset, Unit Kerja..."
                    value="{{ $filters['q'] ?? '' }}"></label>
            <label class="asetra-filter-date">Dari tanggal<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label class="asetra-filter-date">Sampai tanggal<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <label>Status<select name="status">
                    <option value="">Semua status</option>
                    @foreach (App\Services\BastReport::STATUS as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Arsip dokumen<select name="document">
                    <option value="">Semua</option>
                    <option value="signed" @selected(($filters['document'] ?? '') === 'signed')>Sudah diunggah</option>
                    <option value="missing" @selected(($filters['document'] ?? '') === 'missing')>Selesai, belum diunggah</option>
                </select></label>
            <label class="asetra-filter-page-size">Per halaman<select name="per_page">
                    @foreach ([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($basts->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>
            <div class="asetra-filter-actions">
                <button class="btn" type="submit">Terapkan</button>
                <a class="btn"
                href="{{ route($type === 'return' ? 'basts.returns' : 'basts.index') }}">Reset filter</a>
            </div>
        </form>
        @if ($admin)
            <form id="bast-bulk-form" method="post" action="{{ route('basts.bulk-delete') }}">@csrf<input type="hidden"
                    name="list_type" value="{{ $type }}">
                <div class="dark-bulk-actions flex flex-wrap gap-3 items-center"><button type="button"
                        class="btn bast-danger" id="bast-bulk-open" data-bast-open="bast-bulk-dialog" disabled>{{ 'Hapus terpilih' }}</button><span id="bast-selected-count" aria-live="polite">0 BAST dipilih</span><span
                        class="text-xs text-slate-500">Pilihan berlaku pada halaman ini.</span></div>
        @endif
        <div class="asetra-table-wrap">
            <table class="w-full bast-list asetra-fit-table asetra-bast-table">
                <thead><tr>
                    @if ($admin)
                        <th class="asetra-choice-col"><input id="bast-select-all" type="checkbox" class="!w-auto"
                            aria-label="Pilih semua BAST pada halaman ini"
                            @disabled($basts->getCollection()->every(fn($b) => $b->signed_document_exists || $b->draft_document_exists))></th>
                    @endif
                    <th>BAST / Tanggal</th><th>Aset dan Unit Kerja</th><th>ID Aset / IMEI</th><th>Status</th><th>Arsip</th><th>Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse($basts as $b)
                        @php
                            $items = array_values($b->assetsSnapshot());
                            $assetCount = count($items);
                            $firstItem = $items[0] ?? [];
                            $visibleItems = array_slice($items, 0, 2);
                        @endphp
                        <tr>
                            @if ($admin)
                                <td data-label="Pilih" class="asetra-choice-col">
                                    @if (!$b->signed_document_exists && !$b->draft_document_exists && $assetCount === 1)
                                        <input type="checkbox" class="!w-auto" name="ids[]" value="{{ $b->id }}"
                                            aria-label="Pilih BAST {{ $b->number }}">
                                    @else<span title="Arsip dilindungi">—</span>@endif
                                </td>
                            @endif
                            <td data-label="BAST"><a class="asetra-record-name" href="{{ route('basts.show', $b) }}">{{ $b->number }}</a>
                                <small class="asetra-cell-note">{{ $b->type === 'return' ? 'Pengembalian' : 'Serah terima' }} · {{ $b->occurred_at->format('d-m-Y') }}</small></td>
                            <td data-label="Aset">
                                <div class="bast-asset-cell-content">
                                    <strong class="bast-asset-first asetra-clip-two" title="{{ $firstItem['name'] ?? '—' }}">{{ $firstItem['name'] ?? '—' }}</strong>
                                    @if ($assetCount > 1)
                                        <a class="bast-asset-more" href="{{ route('basts.show', $b) }}"
                                            aria-label="Lihat {{ $assetCount - 1 }} aset lainnya pada {{ $b->number }}">+{{ $assetCount - 1 }} aset lainnya</a>
                                    @endif
                                    <small class="asetra-cell-note asetra-clip-two">{{ $b->snapshot['holder_opd']['name'] ?? ($b->snapshot['opd']['name'] ?? '—') }}</small>
                                </div>
                            </td>
                            <td data-label="ID Aset / IMEI">
                                <div class="bast-asset-cell-content">
                                    <strong>{{ implode(' · ', array_map(fn($item) => $item['inventory_id'] ?? '—', $visibleItems)) }}{{ $assetCount > 2 ? ' · …' : '' }}</strong>
                                    <small class="asetra-cell-note">IMEI {{ implode(' · ', array_map(fn($item) => $item['imei'] ?? '—', $visibleItems)) }}{{ $assetCount > 2 ? ' · …' : '' }}</small>
                                </div>
                            </td>
                            <td data-label="Status" class="bast-status-cell">
                                <div class="bast-cell-stack">
                                    <span class="dark-pill bast-cell-badge {{ $b->status === 'completed' ? 'green' : ($b->status === 'pending' ? 'amber' : ($b->status === 'cancelled' ? 'red' : 'grey')) }}">
                                        <span class="bast-badge-label">{{ ['pending' => 'Pending', 'completed' => 'Done', 'cancelled' => 'Canceled'][$b->status] ?? 'Unknown' }}</span>
                                    </span>
                                </div>
                            </td>
                            <td data-label="Arsip" class="bast-archive-cell">
                                <div class="bast-cell-stack">
                                    @if ($b->signed_document_exists)
                                        <span class="dark-pill bast-cell-badge green"><span class="bast-badge-label">Uploaded</span></span>
                                    @elseif($b->status === 'completed')
                                        <span class="dark-pill bast-cell-badge amber"><span class="bast-badge-label">Not uploaded</span></span>
                                    @else
                                        <span class="dark-pill bast-cell-badge grey"><span class="bast-badge-label">Not ready</span></span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Aksi"><div class="asetra-row-actions"><a class="btn" href="{{ route('basts.show', $b) }}">Detail</a>
                                @if ($admin && !$b->signed_document_exists && !$b->draft_document_exists && $assetCount === 1)
                                    <button type="button" class="btn bast-danger" data-bast-single="{{ $b->id }}"
                                        aria-label="Hapus BAST {{ $b->number }}">Hapus</button>
                                @endif
                            </div></td>
                        </tr>
                    @empty
                        <tr class="asetra-empty-row"><td colspan="{{ $admin ? 7 : 6 }}">Belum ada BAST.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($admin)
            @include('basts.delete-dialog', [
                'dialogId' => 'bast-bulk-dialog',
                'dialogTitle' => 'Hapus BAST terpilih',
                'phrase' => 'HAPUS BAST',
                'message' =>
                    'Dokumen terpilih dan riwayat terkait akan disimpan dalam arsip terenkripsi dan dikeluarkan dari transaksi aktif. Status aset dihitung ulang. Transaksi selesai yang memiliki transaksi lanjutan akan ditolak jika rangkaian terakhir tidak dipilih lengkap.',
            ])
            </form>
        @endif
        <div class="dark-pagination">@include('admin.pagination', ['records' => $basts])</div>
    </section>
    @if ($canReset && $type === 'handover')
        <form method="post" action="{{ route('basts.reset') }}">@csrf
            @include('basts.delete-dialog', [
                'dialogId' => 'bast-reset-dialog',
                'dialogTitle' => 'Reset seluruh BAST lokal',
                'phrase' => 'RESET SEMUA BAST',
                'message' =>
                    'Seluruh transaksi serah terima DAN pengembalian (bukan hanya hasil filter) beserta riwayat pemakaian akan dihapus. Aset aktif kembali tersedia. BAST dengan arsip bertanda tangan dilindungi. Master aset, Unit Kerja, pengguna, riwayat administrasi, dan audit log dipertahankan. Backup logis dibuat di storage privat sebelum penghapusan.',
            ])
        </form>
    @endif
    <script src="{{ asset('js/bast-table-layout.js') }}?v={{ config('asetra.version') }}" defer></script>
    @if ($admin)
        <script src="{{ asset('js/bast-management.js') }}?v={{ config('asetra.version') }}" defer></script>
    @endif
@endsection
