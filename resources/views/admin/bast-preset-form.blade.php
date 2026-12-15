@extends('layout')
@section('content')
    @php
        $label = $type === 'return' ? 'BAP' : 'BAST';
        $content = $preset->content ?? [];
        $isRich = ($content['format'] ?? null) === 'rich';
        $mode = old('template_mode', $isRich || !$preset->exists ? 'rich' : 'legacy');
        $example = App\Services\BastRichPreset::example($type, $preset->asset_scope, 'standard', $isRich ? null : $content);
        $richHtml = App\Services\BastRichPreset::safeEditor(old('rich_html', $isRich ? $content['html'] : $example));
    @endphp
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-lite.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bast-rich-editor.css') }}?v={{ config('asetra.version') }}">
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div><h1>{{ $preset->exists ? 'Edit' : 'Tambah' }} preset {{ $label }}</h1>
            <p class="text-slate-500">Kelola format berita acara, placeholder dinamis dan lampiran.</p></div>
        <a class="btn h-fit" href="{{ route('admin.bast-presets.index', $type) }}">Kembali</a>
    </div>
    <form id="bast-preset-form" class="panel space-y-5 bast-preset-workspace" method="post" enctype="multipart/form-data" action="{{ $preset->exists ? route('admin.bast-presets.update', [$type, $preset]) : route('admin.bast-presets.store', $type) }}">
        @csrf
        @if($preset->exists) @method('PUT') @endif
        <div class="bast-preset-metadata">
        <label>Nama preset<input name="name" required maxlength="150" value="{{ old('name', $preset->name) }}" placeholder="Contoh: Peminjaman perangkat TIK"></label>
        @if($preset->default_key)
            <input type="hidden" name="asset_scope" value="{{ $preset->asset_scope }}">
            <input type="hidden" name="active" value="1">
            <p class="text-sm"><strong>Preset bawaan · {{ App\Models\BastPreset::ASSET_SCOPES[$preset->asset_scope] }}</strong> — selalu aktif, kategori tetap.</p>
        @else
        <label>Jumlah aset
            <select name="asset_scope" required>
                @foreach (App\Models\BastPreset::ASSET_SCOPES as $value => $scopeLabel)
                    <option value="{{ $value }}" @selected(old('asset_scope', $preset->asset_scope) === $value)>{{ $scopeLabel }}</option>
                @endforeach
            </select>
        </label>
        <p class="text-sm text-slate-500">Satu aset: rincian di dokumen utama. Lebih dari satu: daftar aset di lampiran.</p>
        <label>Status
            <select name="active" required>
                <option value="1" @selected((string) old('active', (int) $preset->active) === '1')>Aktif — dapat dipilih</option>
                <option value="0" @selected((string) old('active', (int) $preset->active) === '0')>Nonaktif</option>
            </select>
        </label>
        @endif
        </div>
        <section class="panel bast-preset-source">
            <h2 class="font-semibold">Sumber template</h2>
            <div class="bast-mode-grid">
                <label class="bast-mode-option"><input type="radio" name="template_mode" value="rich" @checked($mode === 'rich')><span><strong>Editor dokumen</strong><small>Format bebas, pasal, upload Word, dan lampiran.</small></span></label>
                <label class="bast-mode-option"><input type="radio" name="template_mode" value="legacy" @checked($mode !== 'rich')><span><strong>Redaksi standar</strong><small>Layout Asetra lama dan lima bagian redaksi.</small></span></label>
            </div>
        </section>
        <section id="bast-rich-section" @if($mode !== 'rich') hidden @endif>
            <div class="bast-rich-upload">
                <div><strong>Upload Word (.docx)</strong><p class="text-sm text-slate-500">Impor isi dokumen, format teks dasar dan tabel (maks. 2 MB). Kop/header, style kompleks, gambar dan penomoran otomatis Word mungkin perlu disusun ulang.</p></div>
                <label class="btn bast-file-button">Pilih Word<input id="bast-rich-word-file" type="file" accept=".docx" data-url="{{ route('admin.bast-presets.rich-word-import', $type) }}"></label>
            </div>
            <div id="bast-rich-feedback" class="bast-editor-feedback" role="status" aria-live="polite"></div>
            @error('rich_html')<p class="text-red-700 text-sm">{{ $message }}</p>@enderror
            <div class="bast-rich-layout">
                <section class="bast-rich-main">
                    <div class="bast-rich-heading"><strong>Editor dokumen</strong>
                        <div class="bast-format-actions">
                            <select id="bast-rich-example" aria-label="Struktur dokumen">
                                <option value="standard">Format standar</option><option value="pasal">Format pasal</option><option value="appendix">Pasal + lampiran</option><option value="blank">Dokumen kosong</option>
                            </select>
                            <button type="button" class="btn" id="bast-rich-load">Muat contoh</button>
                        </div>
                    </div>
                    <div class="bast-rich-tools">
                        <select id="bast-rich-token" aria-label="Sisipkan placeholder">
                            <option value="">+ Placeholder dinamis</option>
                            @foreach (App\Services\BastRichPreset::TOKENS as $token)
                                <option value="{{ $token }}">{{ $token }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn" id="bast-rich-pasal">+ Pasal</button>
                        <button type="button" class="btn" id="bast-rich-break">Page break</button>
                        <label class="btn bast-file-button">Gambar<input type="file" id="bast-rich-image" accept="image/jpeg,image/png"></label>
                        <select id="bast-rich-appendix" aria-label="Tambahkan lampiran">
                            <option value="">+ Lampiran</option><option value="assets">Lampiran daftar aset (otomatis)</option><option value="photo">Lampiran foto (otomatis)</option><option value="notes">Catatan di dalam dokumen</option>
                        </select>
                    </div>
                    <textarea id="bast-rich-html" name="rich_html" rows="20">{{ $richHtml }}</textarea>
                    <div class="bast-editor-foot"><span>Dokumen A4 · Portrait</span><span id="bast-rich-words"></span></div>
                    @foreach (['single', 'multiple'] as $exampleScope)
                        @foreach (['standard','pasal','appendix','blank'] as $exampleStyle)
                            <textarea hidden disabled class="bast-rich-sample" data-key="{{ $exampleScope }}:{{ $exampleStyle }}">{{ App\Services\BastRichPreset::example($type, $exampleScope, $exampleStyle) }}</textarea>
                        @endforeach
                    @endforeach
                </section>
                <aside class="bast-rich-sidebar">
                    <section class="panel">
                        <h2 class="font-semibold">Placeholder</h2>
                        <p class="text-sm text-slate-500">Klik untuk menyisipkan ke posisi kursor.</p>
                        @foreach (['{nomor}','{tanggal}','{pihak_penyerah}','{pihak_penerima}','{unit_pemilik}','{nama_aset}','{jumlah_aset}','{daftar_aset}','{catatan_lampiran}'] as $token)
                            <button class="bast-token-button" type="button" data-bast-token="{{ $token }}"><span>{{ $token }}</span><strong>+</strong></button>
                        @endforeach
                        <p class="text-sm text-slate-500 mt-2">Nomor, tanggal, penyerah dan penerima wajib. Data tunggal tidak dipakai untuk multi-aset.</p>
                    </section>
                    <section class="panel">
                        <h2 class="font-semibold">Lampiran otomatis</h2>
                        <input type="hidden" name="append_assets" value="0">
                        <label class="bast-rich-check"><input type="checkbox" name="append_assets" id="bast-append-assets" value="1" @checked(old('append_assets', $isRich ? $content['append_assets'] : false))><span>Daftar rincian aset<small>A4 landscape, tabel sembilan kolom.</small></span></label>
                        <input type="hidden" name="append_photos" value="0">
                        <label class="bast-rich-check"><input type="checkbox" name="append_photos" id="bast-append-photos" value="1" @checked(old('append_photos', $isRich ? $content['append_photos'] : true))><span>Foto utama aset<small>Jika foto tersedia pada snapshot.</small></span></label>
                        <p class="text-sm text-slate-500">Pilih daftar aset di editor atau lampiran otomatis, bukan keduanya. Catatan transaksi mengikuti lampiran daftar aset atau placeholder catatan.</p>
                    </section>
                </aside>
            </div>
        </section>
        <section id="bast-legacy-section" @if($mode === 'rich') hidden @endif>
        <section class="panel space-y-3" aria-labelledby="preset-word-heading">
            <h2 id="preset-word-heading" class="font-semibold">Edit redaksi dengan Word</h2>
            <p class="text-sm text-slate-500">Unduh redaksi saat ini dalam .docx, edit kolom kanan di Word atau LibreOffice, lalu muat kembali. Layout, kop, identitas dan lampiran tetap dibuat oleh Asetra. Format Word tidak disalin, hanya teks.</p>
            <button class="btn" type="submit" formnovalidate
                formaction="{{ route('admin.bast-presets.word-export', $type) }}"><x-icon name="download" />Unduh Word (.docx)</button>
            <label>File Word hasil edit (maks. 2 MB)
                <input type="file" name="preset_word" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
            </label>
            @error('preset_word')<p class="text-red-700 text-sm">{{ $message }}</p>@enderror
            <button class="btn" type="submit" formnovalidate
                formaction="{{ route('admin.bast-presets.word-import', $preset->exists ? [$type, $preset] : [$type]) }}"><x-icon name="file" />Muat redaksi Word</button>
        </section>
        <section class="panel">
            <strong>Placeholder dinamis</strong>
            <p class="text-sm text-slate-500">Ketik placeholder persis seperti di bawah. Paragraf pembuka wajib memuat {tanggal}. Asetra menggantinya dengan data transaksi saat PDF dibentuk. Gunakan teks biasa, bukan HTML.</p>
            <div class="flex flex-wrap gap-2 mt-2">
                @foreach (App\Services\BastPresetText::TOKENS as $token)
                    <code class="dark-pill grey">{{ $token }}</code>
                @endforeach
            </div>
        </section>
        @foreach ([
            'title' => ['Judul dokumen', 4, 500],
            'opening' => ['Paragraf pembuka (sebelum identitas penyerah)', 3, 1000],
            'transfer' => ['Narasi serah terima (sebelum identitas penerima)', 3, 1000],
            'terms' => ['Ketentuan / klausul (opsional, satu paragraf atau poin per baris)', 12, 12000],
            'closing' => ['Paragraf penutup', 3, 1000],
        ] as $field => [$caption, $rows, $max])
            <label>{{ $caption }}
                <textarea name="content[{{ $field }}]" rows="{{ $rows }}" maxlength="{{ $max }}" @if($field !== 'terms') required @endif>{{ old('content.'.$field, $content[$field] ?? (App\Services\BastPresetText::defaults($type)[$field] ?? '')) }}</textarea>
            </label>
            @error('content.'.$field)<p class="text-red-700 text-sm">{{ $message }}</p>@enderror
        @endforeach
        </section>
        <p class="text-sm text-slate-500">Revisi baru hanya berlaku untuk dokumen yang dibuat setelah penyimpanan. Dokumen yang sudah menggunakan preset sebelumnya tidak berubah.</p>
        <div class="flex flex-wrap gap-2">
            <button class="btn primary" type="submit">Simpan preset</button>
            <button class="btn" type="submit" formaction="{{ route('admin.bast-presets.preview-form', $type) }}" formtarget="_blank"><x-icon name="eye" />Preview PDF</button>
        </div>
        <p class="text-sm text-slate-500">Preview menggunakan data contoh dan redaksi yang sedang diisi, tanpa menyimpan perubahan.</p>
    </form>
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}" defer></script>
    <script src="{{ asset('vendor/summernote/summernote-lite.min.js') }}" defer></script>
    <script src="{{ asset('js/bast-rich-editor.js') }}?v={{ config('asetra.version') }}" defer></script>
@endsection
