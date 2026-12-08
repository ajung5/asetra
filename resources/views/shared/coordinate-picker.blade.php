<div class="mt-4 space-y-3" data-map-picker-controls>
    <label class="block">Tautan atau koordinat dari Google Maps
        <input type="text" data-google-url maxlength="2048" autocomplete="off"
            placeholder="Tempel tautan Google Maps atau -6.571800, 107.764400">
    </label>
    <div class="flex flex-wrap gap-2">
        <button class="btn" type="button" data-google-apply>Ambil koordinat Google Maps</button>
        <a class="btn" data-google-open href="https://www.google.com/maps" target="_blank" rel="noopener noreferrer">Buka Google Maps</a>
    </div>
    <p class="text-sm text-slate-500">Tautan langsung atau angka koordinat bisa dibaca tanpa API key. Tautan singkat maps.app.goo.gl perlu dibuka di Google Maps lalu salin URL lengkap atau koordinatnya.</p>
    <p class="text-sm text-slate-500" data-google-feedback role="status" aria-live="polite"></p>
    @if (config('asetra.google_maps_browser_key'))
        <p class="text-sm text-slate-500">Klik lokasi pada peta Google di bawah untuk mengambil koordinat secara langsung.</p>
        <div data-google-map style="height:300px; min-height:300px; border:1px solid #cbd5e1; border-radius:10px" aria-label="Pilih titik lokasi pada Google Maps"></div>
    @endif
</div>
