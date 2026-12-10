@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Buat BAST</h1>
            <p class="text-slate-500">{{ $asset->inventory_id }} · {{ $asset->name }}</p>
        </div>
        <a class="btn h-fit" href="{{ route('assets.show', $asset) }}">Kembali</a>
    </div>
    <section class="panel mb-6">
        <p class="text-xs text-slate-500">Unit Kerja pemilik aset (tetap)</p><strong>{{ $asset->opd->name }}</strong>
        <p class="mt-3">Pengguna aktif: {{ $asset->holder?->name ?? 'Belum ditetapkan' }}</p>
        @if ($currentOpdId)
            <p>Unit Kerja pengguna aktif: {{ $opds[$currentOpdId]->name ?? '—' }}</p>
        @endif
    </section>
    <form method="post" action="{{ route('basts.store') }}" enctype="multipart/form-data" class="panel max-w-3xl space-y-5">
        @csrf
        <input type="hidden" name="asset_id" value="{{ $asset->id }}">
        <input type="hidden" name="type" value="{{ $asset->holder_id ? 'return' : 'handover' }}">
        <p class="font-semibold">{{ $asset->holder_id ? 'Pengembalian aset' : 'Serah terima aset' }}</p>
        <label>Nomor BAST<input name="number" required value="{{ old('number') }}"
                placeholder="Isi nomor resmi sesuai register instansi"></label>
        <label for="bast-occurred-at">Tanggal kejadian<input id="bast-occurred-at" type="date" name="occurred_at"
                required min="{{ $dateBounds['min'] }}" max="{{ $dateBounds['max'] }}"
                value="{{ old('occurred_at', $dateBounds['max']) }}"
                aria-describedby="bast-date-help{{ $errors->has('occurred_at') ? ' bast-date-error' : '' }}"
                @if ($errors->has('occurred_at')) aria-invalid="true" @endif></label>
        <div id="bast-date-help" class="text-sm text-slate-500">
            <p>Tanggal perolehan: {{ $dateBounds['acquired'] }}</p>
            <p>BAST selesai terakhir: {{ $dateBounds['latest'] ?? 'Belum ada' }}</p>
            <p>Tanggal BAST yang diizinkan: {{ $dateBounds['min'] }} sampai {{ $dateBounds['max'] }}.</p>
        </div>
        @error('occurred_at')
            <p id="bast-date-error" class="text-sm text-red-700" role="alert">{{ $message }}</p>
        @enderror
        @if ($dateBounds['min'] > $dateBounds['max'])
            <p role="alert" class="text-sm text-red-700">Belum ada tanggal BAST yang valid. Periksa data perolehan dan
                riwayat transaksi sebelum mengajukan BAST.</p>
        @endif
        <div data-opd-picker>
            <label for="holder-opd" data-opd-label>Unit Kerja pengguna / tujuan</label>
            <select id="holder-opd" name="holder_opd_id" data-opd-select required>
                <option value="">Pilih Unit Kerja pengguna</option>
                @foreach ($opds as $opd)
                    @if (isset($recipients[$opd->id]))
                        <option value="{{ $opd->id }}" @selected(old('holder_opd_id', $currentOpdId ?? $asset->opd_id) == $opd->id)>
                            {{ $opd->name }}{{ $opd->id == $asset->opd_id ? ' (Unit Kerja pemilik)' : '' }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <label>Pengguna aset<select id="holder-user" name="user_id" required>
                <option value="">Pilih pengguna</option>
                @foreach ($recipients as $opdId => $persons)
                    <optgroup label="{{ $opds[$opdId]->name }}" data-opd="{{ $opdId }}">
                        @foreach ($persons as $person)
                            <option value="{{ $person['id'] }}" data-opd="{{ $opdId }}"
                                @selected(old('user_id', $asset->holder_id) == $person['id'] && old('holder_opd_id', $currentOpdId ?? $asset->opd_id) == $opdId)>{{ $person['name'] }} · {{ $person['position'] }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>
        <label>Penanggung jawab aset — Unit Kerja pemilik<select name="responsible_id" required>
                <option value="">Pilih penanggung jawab</option>
                @foreach ($people->filter(fn($p) => $p->hasFunctionInOpd('responsible', (int) $asset->opd_id)) as $person)
                    <option value="{{ $person->id }}" @selected(old('responsible_id') == $person->id)>{{ $person->name }} ·
                        {{ $person->positionForOpd((int) $asset->opd_id) }}</option>
                @endforeach
            </select></label>
        <p class="text-xs text-slate-500">Unit Kerja pemilik tidak berubah. Pengguna dapat berasal dari Unit Kerja lain. Penanggung jawab
            dan pengguna harus berbeda. Persetujuan di Asetra hanya dilakukan oleh pengelola aset Unit Kerja pemilik. Kedua pihak tetap tercantum dalam dokumen BAST. Untuk mengganti pengguna, selesaikan
            pengembalian terlebih dahulu.</p>
        <fieldset class="border-t pt-4">
            <legend class="font-semibold">Dokumen Berita Acara</legend>
            <label class="flex items-center gap-3 mt-2">
                <input class="!w-auto" type="radio" name="draft_source" value="system"
                    @checked(old('draft_source', 'system') !== 'upload')>
                Pakai draf dari Asetra
            </label>
            <label class="flex items-center gap-3 mt-2">
                <input class="!w-auto" type="radio" name="draft_source" value="upload"
                    @checked(old('draft_source', 'system') === 'upload')>
                Unggah draf sendiri
            </label>
            <div id="bast-draft-upload" class="mt-3">
                <label for="bast-draft-pdf">File PDF draf
                    <input id="bast-draft-pdf" type="file" name="draft_pdf" accept=".pdf,application/pdf"
                        aria-describedby="bast-draft-help">
                </label>
                <p id="bast-draft-help" class="text-sm text-slate-500 mt-2">
                    Untuk sumber unggahan, pilih PDF maksimal 2 MB sebelum tanda tangan.
                    Pastikan nomor, aset, tanggal, dan pihak dalam PDF sesuai dengan formulir.
                </p>
                <a class="btn mt-3" id="bast-draft-local-preview" target="_blank" rel="noopener noreferrer" hidden>Lihat PDF yang dipilih</a>
            </div>
        </fieldset>
        <button class="btn primary" type="submit" @disabled($dateBounds['min'] > $dateBounds['max'])>Buat & ajukan BAST</button>
    </form>
    <script src="{{ asset('js/bast-recipient.js') }}?v={{ config('asetra.version') }}" defer></script>
    <script src="{{ asset('js/bast-draft.js') }}?v={{ config('asetra.version') }}" defer></script>
@endsection
