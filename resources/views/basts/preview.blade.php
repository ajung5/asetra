@extends('layout')
@section('content')
    <section aria-labelledby="preview-title">
        <div class="preview-toolbar">
            <div>
                <h1 id="preview-title">Preview BAST</h1>
                <p class="text-slate-500">{{ $bast->number }} ·
                    {{ $bast->type === 'return' ? 'Pengembalian' : 'Serah terima' }} · {{ $bast->status }} ·
                    {{ $hasUploadedDraft ? 'Draf PDF unggahan' : 'Draf dari Asetra' }}</p>
            </div>
            <div class="preview-actions">
                <a class="btn" href="{{ route('basts.show', $bast) }}"><x-icon name="arrow-left" />Kembali</a>
                @if ($hasUploadedDraft)
                    <a class="btn" href="{{ route('basts.pdf', ['bast' => $bast, 'download' => 1, 'original' => 1]) }}">
                        <x-icon name="download" />PDF asli</a>
                @endif
                <a class="btn primary" href="{{ route('basts.pdf', ['bast' => $bast, 'download' => 1]) }}"><x-icon
                        name="download" />Download PDF</a>
            </div>
        </div>
        @if ($hasUploadedDraft)
            <p class="text-sm text-slate-500 mb-3">Footer Asetra ditambahkan pada salinan preview/unduhan. PDF asli tersimpan tanpa perubahan untuk keperluan audit.</p>
        @endif
        <div class="panel !p-0 overflow-hidden">
            <iframe class="bast-pdf-frame" title="Preview PDF BAST {{ $bast->number }}"
                src="{{ route('basts.pdf', $bast) }}#view=FitH"></iframe>
            <div class="p-4 border-t text-sm text-slate-500">Jika browser tidak menampilkan PDF di atas, <a
                    class="text-emerald-700 underline" href="{{ route('basts.pdf', $bast) }}" target="_blank"
                    rel="noopener">buka preview PDF di tab baru</a>. Gunakan tombol Download PDF untuk menyimpan dokumen.
            </div>
        </div>
    </section>
@endsection
