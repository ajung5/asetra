@extends('layout') @section('content')
    <link rel="stylesheet" href="{{ asset('css/accessory-chips.css') }}?v={{ config('asetra.version') }}">
    <div class="flex flex-wrap justify-between items-start gap-3 mb-5">
        <div>
            <h1>{{ $asset->exists ? 'Edit aset' : 'Tambah aset' }}</h1>
            <p class="text-slate-500">Satu record untuk satu unit fisik, agar QR dan riwayat tidak bercampur.</p>
        </div>
        <a class="btn h-fit" href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}"><x-icon name="arrow-left" />Kembali</a>
    </div>
    <form class="panel" method="post" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}">
        @csrf
        @if ($asset->exists)
            @method('PUT')
        @endif
        <div class="grid md:grid-cols-2 gap-5">
            <label>ID aset<input type="text" name="inventory_id" value="{{ old('inventory_id', $asset->inventory_id) }}"
                    required></label><label>Kode barang<input type="text" name="code"
                    value="{{ old('code', $asset->code) }}" required></label><label>Nama aset<input type="text"
                    name="name" value="{{ old('name', $asset->name) }}" required></label><label>Kategori
                    <select name="category" aria-describedby="category-help" required>
                        <option value="">Pilih kategori aset</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $asset->category) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    <span id="category-help" class="text-xs text-slate-500">Kategori dikelola administrator pada menu Master Data.</span>
                </label><label>Merek<input type="text" name="brand"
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
            </label><div data-opd-picker>
                <label for="asset-owner-opd" data-opd-label>Unit Kerja pemilik</label>
                <select id="asset-owner-opd" name="opd_id" data-opd-select required>
                    @foreach ($opds as $opd)
                        <option value="{{ $opd->id }}" @selected(old('opd_id', $asset->opd_id) == $opd->id)>{{ $opd->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <fieldset class="mt-6 border-t pt-4">
            <legend class="font-semibold">Peta QR publik</legend>
            <p class="text-sm text-slate-500">Lokasi peta otomatis mengikuti Unit Kerja pemilik atau pengguna setelah BAST disetujui.</p>
            <input type="hidden" name="show_map_on_qr" value="0">
            <label class="asetra-confirmation mt-4">
                <input type="checkbox" name="show_map_on_qr" value="1" class="!w-auto"
                    aria-describedby="asset-coordinate-public-help"
                    @checked((string) old('show_map_on_qr', $asset->show_map_on_qr) === '1')>
                Tampilkan peta di halaman QR publik
            </label>
            <p id="asset-coordinate-public-help" class="text-sm text-slate-500 mt-2">
                Siapa pun yang membuka tautan QR dapat melihat peta Unit Kerja aktual jika koordinat tersedia dan opsi ini aktif.
            </p>
        </fieldset>
        <div class="mt-6 flex gap-3"><button class="btn primary">Simpan aset</button><a class="btn"
                href="{{ route('assets.index') }}">Batal</a></div>
    </form>
    <script src="{{ asset('js/accessory-chips.js') }}?v={{ config('asetra.version') }}" defer></script>
@endsection
