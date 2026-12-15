@php
    $signed = $documents->firstWhere('kind', 'signed');
    $photo = $documents->firstWhere('kind', 'photo');
    $canUpload =
        App\Services\BastDocuments::canUpload(auth()->user(), $bast) &&
        App\Services\BastDocuments::fullyApproved($bast);
@endphp
<section class="panel mt-6" aria-labelledby="bast-evidence-title">
    <div class="flex flex-wrap justify-between gap-3 mb-4">
        <h2 id="bast-evidence-title" class="font-semibold text-xl">Arsip dokumen bertanda tangan</h2>
        <strong
            class="{{ $signed ? 'text-emerald-700' : 'text-slate-500' }}">{{ $signed ? 'Dokumen sudah diunggah' : 'Belum ada dokumen' }}</strong>
    </div>
    <p class="text-sm text-slate-500 mb-4">Unggah salinan PDF yang sudah ditandatangani secara elektronik (TTE) atau
        dipindai setelah tanda tangan basah. Arsip ini terpisah dari PDF yang dihasilkan aplikasi. Unggahan tidak
        merupakan verifikasi kriptografis TTE dan tidak mengubah persetujuan atau status pengguna aset.</p>
    @foreach ($documents as $document)
        <div class="border rounded-lg p-4 mb-3 flex flex-wrap justify-between gap-3">
            <div class="min-w-0">
                <strong>{{ $document->kind === 'signed' ? 'PDF bertanda tangan' : 'Foto dokumentasi' }}</strong>
                @if ($document->kind === 'signed')
                    <p class="text-sm">
                        {{ $document->signature_type === 'tte' ? 'TTE (dilaporkan pengunggah)' : 'Tanda tangan basah' }}
                    </p>
                @endif
                <p class="text-xs text-slate-500">{{ $document->uploader?->name ?? '—' }} ·
                    {{ $document->created_at->format('d-m-Y H:i') }} ·
                    {{ number_format($document->size / 1024, 1, ',', '.') }} KB</p>
                <p class="text-xs text-slate-500 break-all">SHA-256: {{ $document->sha256 }}</p>
            </div>
            <div class="flex flex-wrap gap-2 items-start">
                @if ($document->kind === 'signed')
                    <a class="btn h-fit" target="_blank" rel="noopener noreferrer"
                        href="{{ route('basts.evidence.preview', [$bast, $document->id]) }}"><x-icon name="eye" />Preview</a>
                @endif
                <a class="btn h-fit" href="{{ route('basts.evidence.download', [$bast, $document->id]) }}"><x-icon
                        name="download" />Unduh {{ $document->kind === 'signed' ? 'dokumen' : 'foto' }}</a>
            </div>
        </div>
    @endforeach
    @if ($canUpload && !$signed)
        <form method="post" action="{{ route('basts.evidence.store', $bast) }}" enctype="multipart/form-data"
            class="space-y-4">
            @csrf
            <label>Jenis tanda tangan<select name="signature_type" required>
                    <option value="">Pilih jenis tanda tangan</option>
                    <option value="tte" @selected(old('signature_type') === 'tte')>Tanda Tangan Elektronik</option>
                    <option value="wet" @selected(old('signature_type') === 'wet')>Tanda tangan basah</option>
                </select></label>
            <label>Dokumen PDF bertanda tangan (wajib)<input type="file" name="signed_pdf"
                    accept="application/pdf,.pdf" required></label>
            <label>Foto dokumentasi (opsional)<input type="file" name="photo"
                    accept="image/jpeg,image/png,.jpg,.jpeg,.png"></label>
            <p class="text-xs text-slate-500">PDF maksimal {{ App\Services\BastDocuments::signedMaxKb($bast) / 1024 }} MB; foto dokumentasi maksimal 2 MB. File asli disimpan tanpa konversi agar byte
                dokumen bertanda tangan tidak berubah. Arsip tidak dapat ditimpa; periksa nomor BAST dan isi dokumen
                sebelum mengunggah.</p>
            <label class="asetra-confirmation"><input type="checkbox" class="!w-auto" name="confirmed"
                    value="1" required>Saya memastikan dokumen ini sesuai dengan transaksi dan sudah ditandatangani
                seluruh pihak yang diwajibkan.</label>
            <button class="btn primary" type="submit"><x-icon name="file" />Unggah arsip dokumen</button>
        </form>
    @elseif($canUpload && !$photo)
        <form method="post" action="{{ route('basts.evidence.photo', $bast) }}" enctype="multipart/form-data"
            class="space-y-3">
            @csrf
            <label>Tambahkan foto dokumentasi (opsional)<input type="file" name="photo"
                    accept="image/jpeg,image/png,.jpg,.jpeg,.png" required></label>
            <p class="text-xs text-slate-500">JPG atau PNG, maksimal 2 MB. Dokumen PDF sebelumnya tidak berubah.</p>
            <button type="submit" class="btn">Unggah foto</button>
        </form>
    @elseif(!$signed && !App\Services\BastDocuments::fullyApproved($bast))
        <p class="text-sm text-slate-500">Pengunggahan tersedia setelah seluruh persetujuan yang diwajibkan selesai.</p>
    @endif
</section>
