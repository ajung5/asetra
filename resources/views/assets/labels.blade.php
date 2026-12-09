<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu inventaris aset 70 × 40 mm</title>
    <link rel="stylesheet" href="{{ asset('css/asset-labels.css') }}?v={{ config('asetra.version') }}-qrfit3">
    <script src="{{ asset('js/asset-labels.js') }}?v={{ config('asetra.version') }}-qrfit3" defer></script>
</head>
<body>
    <header class="label-toolbar">
        <div>
            <h1>Kartu inventaris barang milik daerah</h1>
            <p>{{ $assets->count() }} aset · Ukuran 7 × 4 cm · Kop bergaya BAST · QR tracking</p>
        </div>
        <button type="button" id="label-print" disabled>Cetak / Simpan PDF</button>
        <p class="label-help">A4 · Skala 100% / Actual size · Nonaktifkan header/footer browser. Ukur hasil cetak dan uji scan sebelum mencetak banyak.</p>
        <p class="label-help">Origin QR permanen: {{ App\Services\AssetTracking::baseUrl() }}</p>
        <p id="label-feedback" role="status" aria-live="polite">Memeriksa ruang teks dan gambar…</p>
        <noscript><p>Aktifkan JavaScript untuk validasi ukuran dan pencetakan kartu inventaris.</p></noscript>
    </header>
    <main id="label-sheet" class="label-sheet" data-size="official" data-print-size="70mm">
        @foreach ($assets->chunk(12) as $page)
            <section class="label-page">
                @foreach ($page as $a)

                    <article class="asset-label" data-checked="no" data-inventory="{{ $a->inventory_id }}">
                        <div class="label-content">
                            <div class="label-card">
                                <header class="label-head">
                                    <div class="label-head-grid">
                                        <img class="label-crest" src="{{ asset('images/subang.png') }}" alt="Lambang Kabupaten Subang">
                                        <div class="label-head-copy">
                                            <div class="label-government">PEMERINTAH KABUPATEN SUBANG</div>
                                            <div class="label-agency">{{ mb_strtoupper($a->opd->name, 'UTF-8') }}</div>
                                        </div>
                                    </div>
                                </header>
                                <div class="label-title-block">
                                    <h2>KARTU INVENTARIS BARANG MILIK DAERAH</h2>
                                </div>
                                <div class="label-body">
                                    <dl class="label-meta">
                                        <div class="meta-row"><dt>Kode</dt><dd><span class="meta-colon" aria-hidden="true">:</span><span class="meta-value">{{ filled($a->code) ? $a->code : '—' }}</span></dd></div>
                                        <div class="meta-row"><dt>Nama</dt><dd><span class="meta-colon" aria-hidden="true">:</span><span class="meta-value">{{ $a->name ?: '—' }}</span></dd></div>
                                        <div class="meta-row"><dt>Type</dt><dd><span class="meta-colon" aria-hidden="true">:</span><span class="meta-value">{{ filled($a->model) ? $a->model : '—' }}</span></dd></div>
                                        <div class="meta-row"><dt>SN</dt><dd><span class="meta-colon" aria-hidden="true">:</span><span class="meta-value">{{ filled($a->serial) ? $a->serial : '—' }}</span></dd></div>
                                        <div class="meta-row"><dt>Tahun</dt><dd><span class="meta-colon" aria-hidden="true">:</span><span class="meta-value">{{ $a->acquired_at?->year ?? '—' }}</span></dd></div>
                                    </dl>
                                    <div class="label-qr" aria-label="QR tracking aset">
                                        <img src="data:image/svg+xml;base64,{{ base64_encode(App\Services\Qr::svg(App\Services\AssetTracking::url($a->uuid))) }}" alt="QR code tracking {{ $a->inventory_id }}">
                                        <span>ID {{ $a->inventory_id }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="label-invalid">Konten stiker melebihi ruang 7 × 4 cm.<br>Periksa data aset sebelum mencetak.</div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endforeach
    </main>
</body>
</html>
