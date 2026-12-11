@extends('layout')
@section('content')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div>
            <h1>Buat BAST</h1>
            <p class="text-slate-500">{{ $asset->inventory_id }} · {{ $asset->name }}</p>
        </div>
        <a class="btn h-fit" href="{{ App\Services\Access::canPrepareForOthers(auth()->user(), $asset) || $asset->holder_id === auth()->id() ? route('assets.show', $asset) : route('basts.choose') }}">Kembali</a>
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
        <fieldset class="border rounded-lg p-3">
            <legend class="font-semibold">Daftar aset dalam dokumen</legend>
            <p class="text-sm mb-2">Aset utama: {{ $asset->inventory_id }} · {{ $asset->name }}</p>
            <label>Aset tambahan (opsional, maksimal 99)
                <input type="search" id="bast-asset-search" placeholder="Cari ID atau nama aset">
            </label>
            <div id="bast-additional-list" class="bast-asset-viewport mt-2" tabindex="0" aria-label="Daftar aset tambahan, gulir untuk pilihan lainnya">
                @forelse ($additionalAssets as $item)
                    <label class="bast-asset-row flex items-start gap-2" data-bast-asset-row>
                        <input class="!w-auto" type="checkbox" name="asset_ids[]" value="{{ $item->id }}"
                            @checked(in_array((string) $item->id, array_map('strval', (array) old('asset_ids', [])), true))>
                        <span>{{ $item->inventory_id }} · {{ $item->name }} · SN {{ $item->serial ?? '—' }}</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada aset tambahan yang sesuai.</p>
                @endforelse
            </div>
            <p id="bast-asset-no-results" class="text-sm text-slate-500" hidden>Tidak ada aset yang cocok dengan pencarian.</p>
            <p class="text-xs text-slate-500 mt-2">Maksimal 5 pilihan terlihat sekaligus; gulir atau cari aset lainnya. Semua aset harus memiliki pemilik, jenis transaksi, dan pihak yang sama. Tanggal berlaku untuk seluruh aset.</p>
        </fieldset>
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
            <div id="bast-preset-selection" class="mt-3">
                <label for="bast-preset-id">Pilih draft {{ $asset->holder_id ? 'BAP' : 'BAST' }}
                    <select id="bast-preset-id" name="preset_id">
                        <option value="" @selected(!old('preset_id'))>Standar Asetra (bawaan)</option>
                        @foreach ($presets as $preset)
                            <option value="{{ $preset->id }}" data-asset-scope="{{ $preset->asset_scope }}" @selected(old('preset_id') == $preset->id)>{{ $preset->name }} · {{ App\Models\BastPreset::ASSET_SCOPES[$preset->asset_scope] }} · Rev. {{ $preset->revision }}</option>
                        @endforeach
                    </select>
                </label>
                <p id="bast-preset-scope" class="text-sm font-semibold" aria-live="polite"></p>
                <a class="btn mt-2" id="bast-preset-preview" data-url="{{ route('basts.preset.sample', $asset) }}" href="{{ route('basts.preset.sample', [$asset, 'asset_scope' => 'single']) }}" target="_blank" rel="noopener noreferrer"><x-icon name="eye" />Preview contoh PDF</a>
                <p class="text-sm text-slate-500">Preset aktif sesuai jenis dokumen dan jumlah aset. Isi disimpan bersama transaksi; perubahan master tidak mengubah draft yang telah dibuat.</p>
            </div>
            <div id="bast-draft-upload" class="mt-3">
                <label for="bast-draft-pdf">File draf PDF atau Word (.docx)
                    <input id="bast-draft-pdf" type="file" name="draft_pdf" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                        aria-describedby="bast-draft-help">
                </label>
                <p id="bast-draft-help" class="text-sm text-slate-500 mt-2">
                    Unggah PDF atau Word (.docx) maksimal 2 MB sebelum tanda tangan.
                    File PDF asli tidak diubah. Word diisi otomatis lalu dikonversi ke PDF. Untuk PDF multi-aset, sertakan daftar aset pada lampiran. Foto pertama setiap aset otomatis ditambahkan pada preview/unduhan draf satu maupun multi-aset (bukan arsip asli).
                </p>
                <details class="panel mt-3">
                    <summary class="font-semibold cursor-pointer">Panduan placeholder Word</summary>
                    <p class="text-sm mt-2">Ketik placeholder dalam teks biasa. Wajib: <code>{nomor}</code> dan <code>{tanggal}</code>. Untuk 1 aset, gunakan <code>{id_aset}</code> atau <code>{daftar_aset}</code>. Untuk multi-aset, letakkan <code>{daftar_aset}</code> pada paragraf terakhir setelah tanda tangan (tanpa page break manual); sistem membuat lampiran A4 landscape sembilan kolom secara otomatis.</p>
                    <p class="text-sm mt-2 font-semibold">Dokumen dan para pihak (semua kategori)</p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        @foreach (array_merge(App\Services\BastPresetText::TOKENS, array_diff(App\Services\BastWordTemplate::PARTY_TOKENS, ['{tahun_perolehan}'])) as $token)
                            <code class="dark-pill grey">{{ $token }}</code>
                        @endforeach
                    </div>
                    <p class="text-sm mt-2 font-semibold">Rincian khusus 1 aset</p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        @foreach (array_merge(array_keys(App\Services\BastWordTemplate::ASSET_TOKENS), ['{tahun_perolehan}']) as $token)
                            <code class="dark-pill grey">{{ $token }}</code>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-500 mt-2">Gunakan .docx biasa, tanpa makro, objek tertanam, tautan eksternal, atau field dinamis selain nomor halaman. Preview PDF tersedia setelah pengajuan berhasil.</p>
                </details>
                <a class="btn mt-3" id="bast-draft-local-preview" target="_blank" rel="noopener noreferrer" hidden>Lihat PDF yang dipilih</a>
            </div>
        </fieldset>
        <div class="border-t pt-4">
            <label for="bast-appendix-notes">Catatan lampiran (opsional)
                <textarea id="bast-appendix-notes" name="appendix_notes" rows="4" maxlength="1000"
                    placeholder="Contoh: Perangkat telah diperiksa dan diterima dalam kondisi baik."
                    aria-describedby="bast-appendix-notes-help{{ $errors->has('appendix_notes') ? ' bast-appendix-notes-error' : '' }}"
                    @if ($errors->has('appendix_notes')) aria-invalid="true" @endif>{{ old('appendix_notes') }}</textarea>
            </label>
            <p id="bast-appendix-notes-help" class="text-xs text-slate-500">Catatan dicetak di lampiran BAST/BAP multi-aset untuk draf Asetra atau Word. Maksimal 1.000 karakter dan 12 baris.</p>
            @error('appendix_notes')
                <p id="bast-appendix-notes-error" class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <button class="btn primary" type="submit" @disabled($dateBounds['min'] > $dateBounds['max'])>Buat & ajukan BAST</button>
    </form>
    <script src="{{ asset('js/bast-assets.js') }}?v={{ config('asetra.version') }}" defer></script>
    <script src="{{ asset('js/bast-recipient.js') }}?v={{ config('asetra.version') }}" defer></script>
    <script src="{{ asset('js/bast-draft.js') }}?v={{ config('asetra.version') }}" defer></script>
@endsection
