<div class="mt-4 space-y-3" data-map-picker-controls>
    <label class="block">Tautan berbagi atau koordinat Google Maps (opsional)
        <input type="text" data-google-url maxlength="2048" autocomplete="off"
            placeholder="Tempel link Google Maps atau -6.571800, 107.764400">
    </label>
    <div class="flex flex-wrap gap-2">
        <button class="btn" type="button" data-google-apply>Ambil koordinat dari tautan</button>
        <a class="btn" data-google-open href="https://www.google.com/maps" target="_blank"
            rel="noopener noreferrer">Buka Google Maps</a>
    </div>
    <p class="text-sm text-slate-500">@if(request()->routeIs('admin.opds.*'))
            Tautan berbagi pendek seperti maps.app.goo.gl dapat dibaca langsung.
        @else
            Gunakan URL lengkap Google Maps yang memuat koordinat.
        @endif</p>
    <div class="asetra-osm-head">
        <div>
            <h3 class="font-semibold">Pilih titik langsung di OpenStreetMap</h3>
            <p class="text-sm text-slate-500">Klik peta untuk mengisi latitude dan longitude atau geser pin untuk menyesuaikannya.
                Bila aset mengikuti Unit Kerja, pilihan titik baru akan otomatis mengaktifkan koordinat khusus aset.</p>
        </div>
        <button class="btn" type="button" data-osm-recenter>Pusatkan ke koordinat</button>
    </div>
    <div class="asetra-osm-map" data-osm-map role="region" aria-label="Peta interaktif pemilihan koordinat OpenStreetMap"></div>
    <p class="text-sm text-slate-500" data-osm-feedback role="status" aria-live="polite">
        Memuat peta. Tidak diperlukan Google Maps API Key.
    </p>
    <p class="text-sm text-slate-500" data-google-feedback role="status" aria-live="polite"></p>
    <p class="text-xs text-slate-500">Peta memerlukan internet. Data peta &copy; kontributor OpenStreetMap.
        Titik yang dipilih baru disimpan setelah Anda menekan tombol Simpan pada formulir.</p>
</div>
