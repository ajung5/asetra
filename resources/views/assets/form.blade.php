@extends('layout') @section('content')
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
                    name="document" value="{{ old('document', $asset->document) }}"></label><label>Kelengkapan
                <textarea name="accessories" maxlength="1500">{{ old('accessories', $asset->accessories) }}</textarea>
            </label><label>Kondisi<select name="condition">
                    @foreach (['Baik', 'Rusak ringan', 'Rusak berat'] as $c)
                        <option @selected(old('condition', $asset->condition) === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </label><label>Lokasi<input type="text" name="location" value="{{ old('location', $asset->location) }}"
                    required></label><label>Satuan<input type="text" name="unit"
                    value="{{ old('unit', $asset->unit) }}" required></label><label>Catatan
                <textarea name="note" maxlength="1500">{{ old('note', $asset->note) }}</textarea>
            </label><label>OPD pemilik<select name="opd_id" required>
                    @foreach ($opds as $opd)
                        <option value="{{ $opd->id }}" @selected(old('opd_id', $asset->opd_id) == $opd->id)>{{ $opd->name }}</option>
                    @endforeach
                </select></label>
        </div>
        <div class="mt-6 flex gap-3"><button class="btn primary">Simpan aset</button><a class="btn"
                href="{{ route('assets.index') }}">Batal</a></div>
    </form>
@endsection
