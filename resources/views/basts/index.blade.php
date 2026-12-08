@extends('layout')
@section('content')
    <link rel="stylesheet" href="{{ asset('css/bast-management.css') }}?v={{ config('asetra.version') }}">
    @php($admin = auth()->user()->admin())
    <div class="dark-hero">
        <div>
            <p class="dark-eyebrow">Asetra / {{ $type === 'return' ? 'Pengembalian' : 'Serah Terima' }}</p>
            <h1>{{ $type === 'return' ? 'Pengembalian aset' : 'Serah terima aset' }}</h1>
            <p>Pantau persetujuan transaksi dan kelengkapan dokumen bertanda tangan. Buat transaksi melalui detail aset.</p>
        </div>
        <a class="btn" href="{{ route('basts.report', ['type' => $type, ...$filters]) }}"><x-icon name="download" />Ekspor
            laporan CSV</a>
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
        <form method="get" class="dark-filter dark-report-filter flex flex-wrap items-end gap-3">
            <label>Pencarian<input type="search" name="q" maxlength="150" placeholder="Cari nomor, aset, Unit Kerja..."
                    value="{{ $filters['q'] ?? '' }}"></label>
            <label>Dari tanggal<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label>Sampai tanggal<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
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
            <label>Per halaman<select name="per_page">
                    @foreach ([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($basts->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn" type="submit">Terapkan</button><a class="btn"
                href="{{ route($type === 'return' ? 'basts.returns' : 'basts.index') }}">Reset filter</a>
        </form>
        @if ($admin)
            <form id="bast-bulk-form" method="post" action="{{ route('basts.bulk-delete') }}">@csrf<input type="hidden"
                    name="list_type" value="{{ $type }}">
                <div class="dark-bulk-actions flex flex-wrap gap-3 items-center"><button type="button"
                        class="btn bast-danger" id="bast-bulk-open" data-bast-open="bast-bulk-dialog" disabled>{{ 'Hapus terpilih' }}</button><span id="bast-selected-count" aria-live="polite">0 BAST dipilih</span><span
                        class="text-xs text-slate-500">Pilihan berlaku pada halaman ini.</span></div>
        @endif
        <div class="overflow-auto">
            <table class="w-full bast-list">
                <thead>
                    <tr>
                        @if ($admin)
                            <th><input id="bast-select-all" type="checkbox" class="!w-auto"
                                    aria-label="Pilih semua BAST pada halaman ini" @disabled($basts->getCollection()->every(fn($b) => $b->signed_document_exists || $b->draft_document_exists))></th>
                        @endif
                        <th>Nomor</th>
                        <th>Jenis</th>
                        <th>Aset</th>
                        <th>Unit Kerja pengguna</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Persetujuan</th>
                        <th>Arsip dokumen</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($basts as $b)
                        <tr>
                            @if ($admin)
                                <td>
                                    @if (!$b->signed_document_exists && !$b->draft_document_exists)
                                        <input type="checkbox" class="!w-auto" name="ids[]" value="{{ $b->id }}"
                                        aria-label="Pilih BAST {{ $b->number }}">@else<span
                                            title="Arsip dilindungi">—</span>
                                    @endif
                                </td>
                            @endif
                            <td><a class="text-emerald-700" href="{{ route('basts.show', $b) }}">{{ $b->number }}</a>
                            </td>
                            <td>{{ $b->type === 'return' ? 'Pengembalian' : 'Serah terima' }}</td>
                            <td>{{ $b->snapshot['asset']['name'] }}</td>
                            <td>{{ $b->snapshot['holder_opd']['name'] ?? ($b->snapshot['opd']['name'] ?? '—') }}</td>
                            <td class="bast-date">{{ $b->occurred_at->format('d-m-Y') }}</td>
                            <td><span
                                    class="dark-pill {{ $b->status === 'completed' ? 'green' : ($b->status === 'pending' ? 'amber' : ($b->status === 'cancelled' ? 'red' : 'grey')) }}">{{ App\Services\BastReport::STATUS[$b->status] ?? $b->status }}</span>
                            </td>
                            <td>{{ $b->approvalCount() }}/{{ count($b->signerSlots()) }}</td>
                            <td>
                                @if ($b->signed_document_exists)
                                    <span class="dark-pill green">Dokumen sudah diunggah</span>
                                @elseif($b->status === 'completed')
                                <span class="dark-pill amber">Belum diunggah</span>@else<span
                                        class="dark-pill grey">Belum selesai</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-2"><a class="btn"
                                        href="{{ route('basts.show', $b) }}">Detail</a>
                                    @if ($admin && !$b->signed_document_exists && !$b->draft_document_exists)
                                        <button type="button" class="btn bast-danger"
                                            data-bast-single="{{ $b->id }}"
                                            aria-label="Hapus BAST {{ $b->number }}">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty<tr>
                            <td colspan="{{ $admin ? 10 : 9 }}">Belum ada BAST.</td>
                        </tr>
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
                    'Dokumen terpilih dan riwayat terkait akan dihapus permanen. Status aset dihitung ulang. Transaksi selesai yang memiliki transaksi lanjutan akan ditolak jika rangkaian terakhir tidak dipilih lengkap.',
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
    @if ($admin)
        <script src="{{ asset('js/bast-management.js') }}?v={{ config('asetra.version') }}" defer></script>
    @endif
@endsection
