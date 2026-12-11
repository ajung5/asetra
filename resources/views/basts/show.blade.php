@extends('layout') @section('content')
    <div class="flex flex-wrap gap-3 justify-between mb-6">
        <div>
            <h1>BAST {{ $bast->number }}</h1>
            <p>{{ $bast->type === 'return' ? 'Pengembalian' : 'Serah terima' }} · {{ $bast->status }}</p>
        </div>
        <div class="flex flex-wrap gap-2 items-start">
            <a class="btn h-fit" href="{{ route($bast->type === 'return' ? 'basts.returns' : 'basts.index') }}" data-back-to-transactions><x-icon name="arrow-left" />Kembali</a>
            <a class="btn primary h-fit" href="{{ route('basts.preview', $bast) }}"><x-icon name="eye" />Preview BAST</a>
        </div>
    </div>
    <div class="panel bast-detail-panel">
        @php
            $assetSnapshot = $bast->snapshot['asset'] ?? [];
            $parties = $bast->twoParty() && !$bast->managerOnlyApproval()
                ? ['user' => 'Pemegang aset', 'responsible' => 'Penanggung jawab']
                : ['manager' => 'Pengelola aset', 'user' => 'Pemegang aset', 'responsible' => 'Penanggung jawab'];
        @endphp
        <div class="bast-asset-summary">
            <div class="bast-asset-heading">
                <div class="min-w-0">
                    <p class="bast-detail-label">Aset dalam transaksi</p>
                    <h2>{{ count($bast->assetsSnapshot()) }} aset dalam dokumen</h2>
                </div>
                <span class="dark-pill {{ $bast->status === 'completed' ? 'green' : ($bast->status === 'pending' ? 'amber' : ($bast->status === 'cancelled' ? 'red' : 'grey')) }}">
                    {{ App\Services\BastReport::STATUS[$bast->status] ?? $bast->status }}
                </span>
            </div>
            <dl class="bast-asset-facts">
                @foreach ($bast->assetsSnapshot() as $item)
                    <div><dt>{{ $loop->iteration }}. {{ $item['name'] ?? 'Aset' }}</dt>
                        <dd>
                            ID aset {{ $item['inventory_id'] ?? '—' }} · IMEI {{ $item['imei'] ?? '—' }} · SN {{ $item['serial'] ?? '—' }}
                            @if (count($bast->assetsSnapshot()) > 1)
                                · {{ empty($item['photo_ids']) ? 0 : 1 }} foto lampiran
                            @endif
                        </dd>
                    </div>
                @endforeach
                <div><dt>Unit Kerja pemilik</dt><dd>{{ $bast->snapshot['opd']['name'] ?? '—' }}</dd></div>
                @if (isset($bast->snapshot['holder_opd']))
                    <div><dt>Unit Kerja pengguna</dt><dd>{{ $bast->snapshot['holder_opd']['name'] }}</dd></div>
                @endif
            </dl>
        </div>
        @if (filled($bast->snapshot['appendix_notes'] ?? null))
            <section class="mt-4">
                <h2 class="font-semibold">Catatan lampiran</h2>
                <p class="bast-appendix-notes break-words">{{ $bast->snapshot['appendix_notes'] }}</p>
            </section>
        @endif
        <div class="grid {{ $bast->twoParty() && !$bast->managerOnlyApproval() ? 'md:grid-cols-2' : 'md:grid-cols-3' }} gap-4 my-6">
            @foreach ($parties as $key => $title)
                @php
                    $person = $key === 'manager' && $bast->managerOnlyApproval()
                        ? ($bast->snapshot['approved_by'] ?? []) : ($bast->snapshot[$key] ?? []);
                @endphp
                <div class="bast-signer-card">
                    <p class="text-xs text-slate-400">{{ $title }}</p>
                    <p class="font-semibold my-2">{{ $person['name'] ?? ($key === 'manager' ? '—' : 'Tidak tercatat') }}</p>
                    <p class="text-xs">NIP {{ ($person['nip'] ?? null) ?: '—' }}</p>
                    <p class="mt-3 text-emerald-700">
                        @if ($bast->managerOnlyApproval() && $key !== 'manager')
                            Pihak dalam BAST
                        @elseif ($key === 'manager' && $bast->status === 'pending')
                            Menunggu persetujuan pengelola
                        @elseif (isset($bast->approvals[$key]))
                            Disetujui · {{ $bast->approvals[$key]['at'] }}
                        @else
                            {{ $bast->status === 'pending' ? 'Menunggu' : '—' }}
                        @endif</p>
                </div>
            @endforeach
        </div>
        @if (isset($bast->snapshot['word_source_sha256']))
            <p class="text-sm text-slate-500">Sumber draft: Word (.docx) — placeholder telah diisi dan dikonversi ke PDF.</p>
        @endif
        @if (isset($bast->snapshot['draft_preset']))
            <p class="text-sm text-slate-500">Preset draft: <strong>{{ $bast->snapshot['draft_preset']['name'] }}</strong> · Rev. {{ $bast->snapshot['draft_preset']['revision'] }}</p>
        @endif
        <p class="text-sm text-slate-500">Tanggal transaksi: {{ $bast->occurred_at->format('d-m-Y') }}. Persetujuan akun adalah catatan workflow; dokumen dapat diunduh untuk penandatanganan para pihak.</p>
        @if (App\Services\Access::canApproveBast(auth()->user(), $bast))
            @unless ($draft)
                <form method="post" action="{{ route('basts.preset.update', $bast) }}" class="border-t mt-5 pt-5 space-y-3">
                    @csrf @method('PUT')
                    <label>Ganti draft sebelum persetujuan
                        <select name="preset_id">
                            <option value="" @selected(!old('preset_id', $bast->snapshot['draft_preset']['id'] ?? null) || isset($bast->snapshot['draft_preset']['default_key']))>Standar Asetra (bawaan)</option>
                            @foreach ($reviewPresets as $preset)
                                <option value="{{ $preset->id }}" @selected(old('preset_id', $bast->snapshot['draft_preset']['id'] ?? null) == $preset->id)>{{ $preset->name }} · Rev. {{ $preset->revision }}</option>
                            @endforeach
                        </select>
                    </label>
                    <p class="text-sm text-slate-500">Simpan hanya jika ingin mengganti draft atau memakai revisi terbaru. Periksa preview setelah perubahan.</p>
                    <button class="btn" type="submit">Simpan pilihan draft</button>
                </form>
            @endunless
            <form method="post" action="{{ route('basts.approve', $bast) }}" class="border-t mt-5 pt-5">@csrf<label
                    class="asetra-confirmation"><input class="!w-auto" type="checkbox" required name="confirmation"
                        value="1">Saya telah memeriksa rincian BAST dan menyetujui transaksi ini.</label><button
                    class="btn primary mt-4">Setujui BAST sebagai pengelola</button></form>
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

    @if(auth()->user()->admin() && !$draft && $documents->isEmpty() && count($bast->assetsSnapshot()) === 1)
        <link rel="stylesheet" href="{{ asset('css/bast-management.css') }}?v={{ config('asetra.version') }}">
        <section class="panel mt-6">
            <h2 class="font-semibold text-xl">Penghapusan BAST</h2>
            <p class="text-sm text-slate-500 my-3">Penghapusan dari transaksi aktif hanya untuk Admin. Salinan terenkripsi disimpan dalam arsip. Status pengguna aset disesuaikan jika diperlukan.</p>
            <button type="button" class="btn bast-danger" data-bast-open="bast-single-dialog">Hapus BAST</button>
            <form method="post" action="{{ route('basts.destroy', $bast) }}">@csrf @method('DELETE')<input type="hidden" name="list_type" value="{{ $bast->type }}">
                @include('basts.delete-dialog', ['dialogId'=>'bast-single-dialog', 'dialogTitle'=>'Hapus BAST '.$bast->number, 'phrase'=>'HAPUS BAST', 'message'=>'Dokumen dan riwayat terkait akan disimpan dalam arsip terenkripsi. Penghapusan diblokir jika masih ada transaksi lanjutan yang bergantung pada BAST ini.'])
            </form>
        </section>
        <script src="{{ asset('js/bast-management.js') }}?v={{ config('asetra.version') }}" defer></script>
    @elseif(auth()->user()->admin() && count($bast->assetsSnapshot()) > 1)
        <p class="panel mt-6 text-sm">Dokumen multi-aset dilindungi dari penghapusan untuk menjaga konsistensi riwayat.</p>
    @elseif(auth()->user()->admin() && $documents->isNotEmpty())
        <p class="panel mt-6 text-sm">Transaksi ini memiliki arsip bertanda tangan dan dilindungi dari penghapusan.</p>
    @endif
@endsection
