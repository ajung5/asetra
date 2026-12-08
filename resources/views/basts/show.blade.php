@extends('layout') @section('content')
    <div class="flex flex-wrap gap-3 justify-between mb-6">
        <div>
            <h1>BAST {{ $bast->number }}</h1>
            <p>{{ $bast->type === 'return' ? 'Pengembalian' : 'Serah terima' }} · {{ $bast->status }}</p>
        </div><a class="btn primary h-fit" href="{{ route('basts.preview', $bast) }}"><x-icon name="eye" />Preview BAST</a>
    </div>
    <div class="panel">
        <h2 class="font-semibold text-xl">{{ $bast->snapshot['asset']['name'] }}</h2>
        <p class="text-sm mt-2">Sumber Berita Acara · {{ $draft ? 'Draf PDF unggahan' : 'Draf dari Asetra' }}</p>
        <p>{{ $bast->snapshot['asset']['inventory_id'] }} · Unit Kerja pemilik: {{ $bast->snapshot['opd']['name'] }}</p>
        @if (isset($bast->snapshot['holder_opd']))
            <p>Unit Kerja pengguna: {{ $bast->snapshot['holder_opd']['name'] }}</p>
        @endif
        <div class="grid {{ $bast->twoParty() ? 'md:grid-cols-2' : 'md:grid-cols-3' }} gap-5 my-6">
            @foreach (array_intersect_key(['manager' => 'Pengelola aset', 'user' => 'Pengguna aset', 'responsible' => 'Penanggung jawab'], $bast->signerSlots()) as $key => $title)
                <div class="bg-slate-50 rounded-lg p-5">
                    <p class="text-xs text-slate-400">{{ $title }}</p>
                    <p class="font-semibold my-2">{{ $bast->snapshot[$key]['name'] }}</p>
                    <p class="text-xs">NIP {{ $bast->snapshot[$key]['nip'] ?: '—' }}</p>
                    <p class="mt-3 text-emerald-700">
                        {{ isset($bast->approvals[$key]) ? 'Disetujui · ' . $bast->approvals[$key]['at'] : 'Menunggu' }}</p>
                </div>
            @endforeach
        </div>
        <p class="text-sm text-slate-500">Persetujuan akun adalah catatan workflow. Dokumen dapat diunduh untuk penandatanganan oleh para pihak.</p>
        @if ($bast->status === 'pending' && $bast->signerSlot((int) auth()->id()) !== null && !isset($bast->approvals[$bast->signerSlot((int) auth()->id())]))
            <form method="post" action="{{ route('basts.approve', $bast) }}" class="border-t mt-5 pt-5">@csrf<label
                    class="flex items-center gap-3"><input class="!w-auto" type="checkbox" required name="confirmation"
                        value="1">Saya telah memeriksa rincian BAST dan menyetujui transaksi ini.</label><button
                    class="btn primary mt-4">Setujui sesuai peran saya</button></form>
            @endif @if (
                $bast->status === 'pending' &&
                    (auth()->user()->admin() || auth()->id() === $bast->responsible_id || (auth()->id() === $bast->manager_id && (!$bast->twoParty() || App\Services\Access::canPrepareBast(auth()->user(), $bast->asset)))))
                <form method="post" action="{{ route('basts.cancel', $bast) }}" class="border-t mt-5 pt-5">
                    @csrf<label>Alasan pembatalan<input name="reason" required minlength="5"></label><button
                        class="btn mt-3">Batalkan BAST</button></form>
                @endif @if ($bast->reason)
                    <p class="mt-4">Alasan pembatalan: {{ $bast->reason }}</p>
                @endif
    </div>

    @include('basts.evidence')

    @if(auth()->user()->admin() && !$draft && $documents->isEmpty())
        <link rel="stylesheet" href="{{ asset('css/bast-management.css') }}?v={{ config('asetra.version') }}">
        <section class="panel mt-6">
            <h2 class="font-semibold text-xl">Penghapusan BAST</h2>
            <p class="text-sm text-slate-500 my-3">Penghapusan permanen hanya untuk Admin. Status pengguna aset disesuaikan jika diperlukan.</p>
            <button type="button" class="btn bast-danger" data-bast-open="bast-single-dialog">Hapus BAST</button>
            <form method="post" action="{{ route('basts.destroy', $bast) }}">@csrf @method('DELETE')<input type="hidden" name="list_type" value="{{ $bast->type }}">
                @include('basts.delete-dialog', ['dialogId'=>'bast-single-dialog', 'dialogTitle'=>'Hapus BAST '.$bast->number, 'phrase'=>'HAPUS BAST', 'message'=>'Dokumen dan riwayat terkait akan dihapus permanen. Penghapusan diblokir jika masih ada transaksi lanjutan yang bergantung pada BAST ini.'])
            </form>
        </section>
        <script src="{{ asset('js/bast-management.js') }}?v={{ config('asetra.version') }}" defer></script>
    @elseif(auth()->user()->admin() && $documents->isNotEmpty())
        <p class="panel mt-6 text-sm">Transaksi ini memiliki arsip bertanda tangan dan dilindungi dari penghapusan.</p>
    @endif
@endsection
