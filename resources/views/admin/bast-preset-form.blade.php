@extends('layout')
@section('content')
    @php($label = $type === 'return' ? 'BAP' : 'BAST')
    <div class="flex flex-wrap justify-between gap-4 mb-6">
        <div><h1>{{ $preset->exists ? 'Edit' : 'Tambah' }} preset {{ $label }}</h1>
            <p class="text-slate-500">Sesuaikan redaksi. Kop, nomor, para pihak, daftar aset dan tanda tangan tetap otomatis.</p></div>
        <a class="btn h-fit" href="{{ route('admin.bast-presets.index', $type) }}">Kembali</a>
    </div>
    <form class="panel max-w-3xl space-y-5" method="post" action="{{ $preset->exists ? route('admin.bast-presets.update', [$type, $preset]) : route('admin.bast-presets.store', $type) }}">
        @csrf
        @if($preset->exists) @method('PUT') @endif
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
                <textarea name="content[{{ $field }}]" rows="{{ $rows }}" maxlength="{{ $max }}" @if($field !== 'terms') required @endif>{{ old('content.'.$field, $preset->content[$field] ?? '') }}</textarea>
            </label>
            @error('content.'.$field)<p class="text-red-700 text-sm">{{ $message }}</p>@enderror
        @endforeach
        <p class="text-sm text-slate-500">Revisi baru hanya berlaku untuk dokumen yang dibuat setelah penyimpanan. Dokumen yang sudah menggunakan preset sebelumnya tidak berubah.</p>
        <div class="flex flex-wrap gap-2">
            <button class="btn primary" type="submit">Simpan preset</button>
            <button class="btn" type="submit" formaction="{{ route('admin.bast-presets.preview-form', $type) }}" formtarget="_blank"><x-icon name="eye" />Preview PDF</button>
        </div>
        <p class="text-sm text-slate-500">Preview menggunakan data contoh dan redaksi yang sedang diisi, tanpa menyimpan perubahan.</p>
    </form>
@endsection
