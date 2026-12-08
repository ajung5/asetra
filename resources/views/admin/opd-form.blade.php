<form method="post" action="{{ route('admin.opd') }}" class="space-y-3">@csrf<input type="hidden" name="id"
        value="{{ $opd->id }}"><label>Nama Unit Kerja<input name="name" required
            value="{{ old('name', $opd->name) }}"></label><label>Alamat kop
        <textarea name="address" required>{{ old('address', $opd->address) }}</textarea>
    </label><label>Telepon / faks<input name="phone" value="{{ old('phone', $opd->phone) }}"></label><div class="mt-4" data-coordinate-picker data-resolve-url="{{ route('admin.opds.coordinates.resolve') }}">
        <h2 class="font-semibold mb-2">Koordinat Unit Kerja</h2>
        <p class="text-sm text-slate-500 mb-3">Isi latitude dan longitude, tempel tautan Google Maps termasuk tautan berbagi pendek, atau pilih titik langsung pada OpenStreetMap. Koordinat opsional tetapi harus berpasangan.</p>
        <div class="grid md:grid-cols-2 gap-4">
            <label>Latitude<input name="latitude" type="text" inputmode="decimal" value="{{ old('latitude', $opd->latitude) }}" placeholder="-6.571800"></label>
            <label>Longitude<input name="longitude" type="text" inputmode="decimal" value="{{ old('longitude', $opd->longitude) }}" placeholder="107.764400"></label>
        </div>
        @include('shared.coordinate-picker')
    </div><button class="btn">Simpan Unit Kerja</button></form>

<script src="{{ asset('js/asetra-coordinate-picker.js') }}?v={{ config('asetra.version') }}-bastmaps1" defer></script>
