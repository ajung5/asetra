@extends('layout') @section('content')
    <link rel="stylesheet" href="{{ asset('css/accessory-chips.css') }}?v={{ config('asetra.version') }}">
    <h1>
        {{ $asset->exists ? 'Edit aset' : 'Tambah aset' }}</h1>
    <p class="mb-5 text-slate-500">Satu record untuk satu unit fisik, agar QR dan riwayat tidak bercampur.</p>
    <form class="panel" method="post" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}">
        @csrf
        @if ($asset->exists)
            @method('PUT')
        @endif
        <div class="grid md:grid-cols-2 gap-5">
            <label>ID aset<input type="text" name="inventory_id" value="{{ old('inventory_id', $asset->inventory_id) }}"
                    required></label><label>Kode barang<input type="text" name="code"
                    value="{{ old('code', $asset->code) }}" required></label><label>Nama aset<input type="text"
                    name="name" value="{{ old('name', $asset->name) }}" required></label><label>Kategori<input
                    type="text" name="category" value="{{ old('category', $asset->category) }}"
                    required></label><label>Merek<input type="text" name="brand"
                    value="{{ old('brand', $asset->brand) }}" required></label><label>Tipe<input type="text"
                    name="model" value="{{ old('model', $asset->model) }}"></label><label>Serial number<input
                    type="text" name="serial" value="{{ old('serial', $asset->serial) }}"></label><label>IMEI<input
                    type="text" name="imei" value="{{ old('imei', $asset->imei) }}"></label><label>Tanggal
                perolehan<input type="date" name="acquired_at"
                    value="{{ old('acquired_at', $asset->acquired_at?->format('Y-m-d')) }}" required></label><label>Nilai
                perolehan (Rp)<input type="number" name="price" value="{{ old('price', $asset->price) }}" required
                    step="0.01" min="0"></label><label>Sumber dana<input type="text" name="source"
                    value="{{ old('source', $asset->source) }}"></label><label>Penyedia<input type="text" name="vendor"
                    value="{{ old('vendor', $asset->vendor) }}"></label><label>Dokumen pengadaan<input type="text"
                    name="document" value="{{ old('document', $asset->document) }}"></label><div class="accessory-field" data-accessory-field>
                <label for="asset-accessories" data-accessory-label>Kelengkapan</label>
                @php($accessoryText = old('accessories', $asset->accessories))
                <textarea id="asset-accessories" name="accessories" maxlength="1500" aria-describedby="accessories-help">{{ is_string($accessoryText) ? $accessoryText : '' }}</textarea>
                <div class="accessory-editor" data-accessory-editor hidden>
                    <div class="accessory-chips" data-accessory-chips role="list" aria-label="Daftar kelengkapan"></div>
                    <div class="accessory-compose">
                        <input id="accessory-draft" type="text" data-accessory-draft placeholder="Mis. Charger" autocomplete="off" aria-describedby="accessories-help accessories-feedback">
                    </div>
                    <div id="accessories-feedback" class="accessory-feedback" data-accessory-feedback role="status" aria-live="polite"></div>
                </div>
                <p id="accessories-help" class="accessory-help">Tambahkan item satu per satu atau pisahkan daftar dengan koma, titik koma, atau baris baru. Tekan Enter untuk menjadikan teks sebagai tag. Klik × untuk menghapus item.</p>
                @error('accessories')<p class="accessory-error">{{ $message }}</p>@enderror
            </div><label>Kondisi<select name="condition">
                    @foreach (['Baik', 'Rusak ringan', 'Rusak berat'] as $c)
                        <option @selected(old('condition', $asset->condition) === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </label><label>Lokasi<input type="text" name="location" value="{{ old('location', $asset->location) }}"
                    required></label><label>Satuan<input type="text" name="unit"
                    value="{{ old('unit', $asset->unit) }}" required></label><label>Catatan
                <textarea name="note" maxlength="1500">{{ old('note', $asset->note) }}</textarea>
            </label><label>Unit Kerja pemilik<select name="opd_id" required>
                    @foreach ($opds as $opd)
                        <option value="{{ $opd->id }}" @selected(old('opd_id', $asset->opd_id) == $opd->id)>{{ $opd->name }}</option>
                    @endforeach
                </select></label>
        </div>
        <fieldset class="mt-6 border-t pt-4" data-coordinate-picker>
            <legend class="font-semibold">Koordinat lokasi aset</legend>
            <div class="flex flex-wrap gap-4 mb-3 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="coordinate_source" value="opd" class="!w-auto" @checked(old('coordinate_source', $asset->coordinate_source ?? 'opd') === 'opd')> Ikuti koordinat Unit Kerja tujuan</label>
                <label class="flex items-center gap-2"><input type="radio" name="coordinate_source" value="manual" class="!w-auto" @checked(old('coordinate_source', $asset->coordinate_source ?? 'opd') === 'manual')> Koordinat khusus aset</label>
            </div>
            <div data-opd-options hidden>
                @foreach ($opds as $opd)
                    @php($pointOpd = $coordinateOpd ?? $opd)
                    <span data-opd-id="{{ $opd->id }}" data-latitude="{{ $pointOpd->latitude }}" data-longitude="{{ $pointOpd->longitude }}"></span>
                @endforeach
            </div>
            <p id="asset-coordinate-help" class="text-sm text-slate-500 mb-3">
                Masukkan dua angka desimal, misalnya −6.571800 dan 107.764400, atau kosongkan keduanya.
            </p>
            <div class="grid md:grid-cols-2 gap-5">
                <label>Latitude<input type="text" name="latitude" inputmode="decimal" maxlength="24"
                        aria-describedby="asset-coordinate-help" value="{{ old('latitude', $asset->latitude) }}"
                        placeholder="-6.571800"></label>
                <label>Longitude<input type="text" name="longitude" inputmode="decimal" maxlength="24"
                        aria-describedby="asset-coordinate-help" value="{{ old('longitude', $asset->longitude) }}"
                        placeholder="107.764400"></label>
            </div>
            @include('shared.coordinate-picker')
            <input type="hidden" name="show_map_on_qr" value="0">
            <label class="flex items-center gap-3 mt-4">
                <input type="checkbox" name="show_map_on_qr" value="1" class="!w-auto"
                    aria-describedby="asset-coordinate-public-help"
                    @checked((string) old('show_map_on_qr', $asset->show_map_on_qr) === '1')>
                Tampilkan peta di halaman QR publik
            </label>
            <p id="asset-coordinate-public-help" class="text-sm text-slate-500 mt-2">
                Siapa pun yang membuka tautan QR dapat melihat koordinat saat opsi ini aktif.
            </p>
        </fieldset>
        <div class="mt-6 flex gap-3"><button class="btn primary">Simpan aset</button><a class="btn"
                href="{{ route('assets.index') }}">Batal</a></div>
    </form>
    <script src="{{ asset('js/accessory-chips.js') }}?v={{ config('asetra.version') }}" defer></script>
    <script src="{{ asset('js/asetra-coordinate-picker.js') }}?v={{ config('asetra.version') }}-bastmaps1" defer></script>
@endsection
