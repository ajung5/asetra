<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stiker QR BMD · 25 × 25 mm</title>
    <link rel="stylesheet" href="{{ asset('css/asset-labels.css') }}?v={{ config('asetra.version') }}-qrfit5-dynamic">
    <script src="{{ asset('js/asset-labels.js') }}?v={{ config('asetra.version') }}-qrfit5-dynamic" defer></script>
</head>
<body>
    <header class="label-toolbar">
        <div>
            <h1>Stiker QR BMD Kab Subang</h1>
            <p>{{ $assets->count() }} aset · Ukuran 2,5 × 2,5 cm · QR tracking</p>
        </div>
        <button type="button" id="label-print" disabled>Cetak / Simpan PDF</button>
        <p class="label-help">A4 · Skala 100% / Actual size · Nonaktifkan header/footer browser. Ukur hasil cetak dan uji scan sebelum mencetak banyak.</p>
        <p class="label-help">SN menyesuaikan ruang (maksimal dua baris). Origin QR permanen: {{ App\Services\AssetTracking::baseUrl() }}</p>
        <p id="label-feedback" role="status" aria-live="polite">Memeriksa ruang teks dan gambar…</p>
        <noscript><p>Aktifkan JavaScript untuk validasi ukuran dan pencetakan.</p></noscript>
    </header>
    <main id="label-sheet" class="label-sheet" data-size="compact" data-print-size="25mm">
        @foreach ($assets->chunk(54) as $page)
            <section class="label-page">
                @foreach ($page as $a)
                    <article class="asset-label" data-checked="no" data-inventory="{{ $a->inventory_id }}">
                        <div class="label-card compact-card">
                            <span class="compact-caption">BMD Kab Subang</span>
                            <img class="compact-qr" src="data:image/svg+xml;base64,{{ base64_encode(App\Services\Qr::svg(App\Services\AssetTracking::url($a->uuid))) }}" alt="QR tracking aset">
                            <span class="compact-sn">SN: {{ filled($a->serial) ? $a->serial : '—' }}</span>
                        </div>
                        <div class="label-invalid">QR tidak siap dicetak</div>
                    </article>
                @endforeach
            </section>
        @endforeach
    </main>
</body>
</html>
