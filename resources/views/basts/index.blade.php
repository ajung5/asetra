@extends('layout')
@section('content')
    <link rel="stylesheet" href="{{ asset('css/bast-management.css') }}?v={{ config('asetra.version') }}">
    @php($admin = auth()->user()->admin())
    <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
        <div><h1>BAST & pengembalian</h1><p class="text-slate-500">Buat BAST melalui halaman detail aset.</p></div>
        @if($admin && App\Services\BastDeletion::resetAllowed())
            <button type="button" class="btn bast-danger" data-bast-open="bast-reset-dialog">Reset seluruh BAST</button>
        @endif
    </div>
    <section class="panel">
        <form method="get" class="flex items-end gap-3 mb-4">
            <label>Per halaman<select name="per_page">@foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($basts->perPage() === $size)>{{ $size }}</option>@endforeach</select></label>
            <button class="btn" type="submit">Terapkan</button>
        </form>
        @if($admin)
            <form id="bast-bulk-form" method="post" action="{{ route('basts.bulk-delete') }}">@csrf
                <div class="flex flex-wrap gap-3 items-center mb-4"><button type="button" class="btn bast-danger" id="bast-bulk-open" data-bast-open="bast-bulk-dialog" disabled>Hapus terpilih</button><span id="bast-selected-count" aria-live="polite">0 BAST dipilih</span><span class="text-xs text-slate-500">Pilihan berlaku pada halaman ini.</span></div>
        @endif
        <div class="overflow-auto">
            <table class="w-full bast-list">
                <thead><tr>
                    @if($admin)<th><input id="bast-select-all" type="checkbox" class="!w-auto" aria-label="Pilih semua BAST pada halaman ini" @disabled($basts->isEmpty())></th>@endif
                    <th>Nomor</th><th>Jenis</th><th>Aset</th><th>Tanggal</th><th>Status</th><th>Persetujuan</th><th>Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse($basts as $b)
                        <tr>
                            @if($admin)<td><input type="checkbox" class="!w-auto" name="ids[]" value="{{ $b->id }}" aria-label="Pilih BAST {{ $b->number }}"></td>@endif
                            <td><a class="text-emerald-700" href="{{ route('basts.show', $b) }}">{{ $b->number }}</a></td>
                            <td>{{ $b->type === 'return' ? 'Pengembalian' : 'Serah terima' }}</td>
                            <td>{{ $b->snapshot['asset']['name'] }}</td>
                            <td class="bast-date">{{ $b->occurred_at->format('d-m-Y') }}</td>
                            <td>{{ $b->status }}</td>
                            <td>{{ $b->approvalCount() }}/{{ count($b->signerSlots()) }}</td>
                            <td><div class="flex flex-wrap gap-2"><a class="btn" href="{{ route('basts.show', $b) }}">Detail</a>@if($admin)<button type="button" class="btn bast-danger" data-bast-single="{{ $b->id }}" aria-label="Hapus BAST {{ $b->number }}">Hapus</button>@endif</div></td>
                        </tr>
                    @empty<tr><td colspan="{{ $admin ? 8 : 7 }}">Belum ada BAST.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        @if($admin)
            @include('basts.delete-dialog', ['dialogId' => 'bast-bulk-dialog', 'dialogTitle' => 'Hapus BAST terpilih', 'phrase' => 'HAPUS BAST', 'message' => 'Dokumen terpilih dan riwayat terkait akan dihapus permanen. Status aset dihitung ulang. Transaksi selesai yang memiliki transaksi lanjutan akan ditolak jika rangkaian terakhir tidak dipilih lengkap.'])
            </form>
        @endif
        <div class="mt-6">{{ $basts->links() }}</div>
    </section>
    @if($admin && App\Services\BastDeletion::resetAllowed())
        <form method="post" action="{{ route('basts.reset') }}">@csrf
            @include('basts.delete-dialog', ['dialogId' => 'bast-reset-dialog', 'dialogTitle' => 'Reset seluruh BAST lokal', 'phrase' => 'RESET SEMUA BAST', 'message' => 'Seluruh '.$basts->total().' BAST dan riwayat pemakaian akan dihapus. Semua aset kembali tersedia. Master aset, OPD, pengguna, riwayat administrasi, dan audit log dipertahankan. Backup logis dibuat di storage privat sebelum penghapusan.'])
        </form>
    @endif
    @if($admin)<script src="{{ asset('js/bast-management.js') }}?v={{ config('asetra.version') }}" defer></script>@endif
@endsection
