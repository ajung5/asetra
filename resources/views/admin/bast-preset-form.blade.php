@extends('layout')
@section('content')
    @php
        $label = $type === 'return' ? 'BAP' : 'BAST';
        $content = $preset->content ?? [];
        $isWord = ($content['format'] ?? null) === 'word';
    @endphp
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div><h1>{{ $preset->exists ? 'Kelola' : 'Tambah' }} preset {{ $label }}</h1>
            <p class="text-slate-500">Unggah template Word yang sudah berisi placeholder Asetra.</p></div>
        <a class="btn h-fit" href="{{ route('admin.bast-presets.index', $type) }}">Kembali</a>
    </div>
    <form class="panel space-y-5" method="post" enctype="multipart/form-data"
        action="{{ $preset->exists ? route('admin.bast-presets.update', [$type, $preset]) : route('admin.bast-presets.store', $type) }}">
        @csrf
        @if($preset->exists) @method('PUT') @endif
        <div class="grid md:grid-cols-3 gap-4">
            <label>Nama preset<input name="name" required maxlength="150" value="{{ old('name', $preset->name) }}" placeholder="Contoh: Serah terima perangkat TIK"></label>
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
                <label>Status
                    <select name="active" required>
                        <option value="1" @selected((string) old('active', (int) $preset->active) === '1')>Aktif — dapat dipilih</option>
                        <option value="0" @selected((string) old('active', (int) $preset->active) === '0')>Nonaktif</option>
                    </select>
                </label>
            @endif
        </div>
        <section class="panel space-y-3">
            <h2 class="font-semibold">Template Word (.docx)</h2>
            @if($preset->exists)
                <p class="text-sm"><strong>{{ $isWord ? ($content['filename'] ?? 'Template Word') : 'Preset lama / bawaan' }}</strong> · Rev. {{ $preset->revision }}</p>
                <p class="text-sm text-slate-500">Kosongkan pilihan file jika hanya mengubah nama atau status. Untuk mengubah format, edit file di Word lalu unggah penggantinya.</p>
                <a class="btn" target="_blank" rel="noopener noreferrer" href="{{ route('admin.bast-presets.preview', [$type, $preset]) }}"><x-icon name="eye" />Preview tersimpan</a>
            @endif
            <label>{{ $preset->exists ? 'Ganti template Word' : 'Upload template Word' }}
                <input type="file" name="preset_word" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" @if(!$preset->exists) required @endif>
            </label>
            @error('preset_word')<p class="text-red-700 text-sm">{{ $message }}</p>@enderror
            <p class="text-sm text-slate-500">Maksimal 2 MB, tanpa makro atau tautan eksternal. Isi, format, pasal, tabel, border, kop dan margin mengikuti dokumen Word saat dikonversi ke PDF.</p>
        </section>
        <section class="panel space-y-3">
            <h2 class="font-semibold">Placeholder dinamis</h2>
            <p class="text-sm text-slate-500">Tempatkan placeholder langsung pada Word. Nomor dan tanggal wajib. Untuk satu aset gunakan {id_aset} atau {daftar_aset}; untuk multi-aset gunakan {daftar_aset} pada paragraf tersendiri di akhir dokumen setelah tanda tangan.</p>
            <div class="flex flex-wrap gap-2">
                @foreach (array_unique([...App\Services\BastPresetText::TOKENS, ...App\Services\BastWordTemplate::PARTY_TOKENS, ...array_keys(App\Services\BastWordTemplate::ASSET_TOKENS)]) as $token)
                    <code class="dark-pill grey">{{ $token }}</code>
                @endforeach
            </div>
            <p class="text-sm text-slate-500">Placeholder rincian satu aset hanya berlaku untuk kategori satu item. Lampiran otomatis mengikuti format Asetra.</p>
        </section>
        <div class="flex flex-wrap gap-2">
            <button class="btn primary" type="submit">Simpan preset</button>
            <button class="btn" type="submit" formaction="{{ route('admin.bast-presets.preview-form', $preset->exists ? [$type, $preset] : [$type]) }}" formtarget="_blank"><x-icon name="eye" />Preview PDF</button>
        </div>
        <p class="text-sm text-slate-500">Preview menggunakan data contoh tanpa menyimpan. Revisi Word baru tidak mengubah snapshot transaksi sebelumnya.</p>
    </form>
@endsection
