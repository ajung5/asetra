<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="referrer" content="no-referrer">
    <title>Verifikasi aset | Asetra</title>
    <style>
        * { box-sizing: border-box; }
        html { color-scheme: light; }
        body { margin: 0; color: #192337; background: #f1f4f8; font: 15px/1.55 system-ui, -apple-system, sans-serif; }
        main { width: min(100% - 28px, 560px); margin: 32px auto; }
        header { display: flex; align-items: center; gap: 14px; padding: 18px 4px; }
        header img { width: 42px; height: 48px; object-fit: contain; }
        .government { font-size: 11px; letter-spacing: .04em; text-transform: uppercase; font-weight: 700; color: #45556a; }
        .brand { font-size: 20px; font-weight: 750; letter-spacing: -.035em; }
        .panel { background: white; border: 1px solid #d9e1eb; border-radius: 14px; padding: 24px; }
        .eyebrow { margin: 0 0 9px; font-size: 11px; text-transform: uppercase; font-weight: 750; letter-spacing: .08em; color: #45556a; }
        h1 { margin: 0 0 12px; font-size: clamp(23px, 5.5vw, 30px); line-height: 1.2; overflow-wrap: anywhere; }
        p { margin: 0 0 16px; }
        .status { display: inline-block; border: 1px solid #9acdb5; border-radius: 6px; color: #155639; background: #eaf7ef; padding: 5px 10px; font-weight: 700; font-size: 13px; }
        .status.inactive { border-color: #d4b98b; color: #744b12; background: #fff4dc; }
        .status.unknown { border-color: #c7d0da; color: #475569; background: #f1f5f9; }
        .note { margin: 15px 0; font-size: 13px; color: #475569; }
        dl { margin: 16px 0 0; border-top: 1px solid #e2e8f0; }
        .field { display: grid; grid-template-columns: 39% minmax(0, 1fr); gap: 12px; padding: 11px 0; border-bottom: 1px solid #e2e8f0; }
        dt { color: #526174; font-size: 13px; }
        dd { margin: 0; font-size: 14px; font-weight: 600; overflow-wrap: anywhere; }
        .location-map { margin-top: 18px; }
        .location-map h2 { font-size: 17px; margin: 0 0 8px; }
        .location-map iframe { display: block; width: 100%; height: 250px; border: 1px solid #d9e1eb; border-radius: 9px; }
        .location-map a { display: inline-block; padding: 6px 0; color: #1f4b97; font-weight: 700; }
        footer { margin: 18px 4px; color: #526174; font-size: 12px; }
        @media (max-width: 350px) { main { width: calc(100% - 20px); margin-top: 12px; } .panel { padding: 17px; } }
    </style>
</head>
<body>
<main>
    <header>
        <img src="/images/subang.png" alt="Lambang Kabupaten Subang">
        <div><div class="government">Pemerintah Kabupaten Subang</div><div class="brand">Asetra · Verifikasi aset</div></div>
    </header>
    <section class="panel" aria-labelledby="verification-title">
        <p class="eyebrow">Kartu inventaris barang milik daerah</p>
        @if ($verification === null)
            <h1 id="verification-title">Aset tidak ditemukan</h1>
            <p><span class="status unknown">Tidak terverifikasi</span></p>
            <p class="note">Periksa QR pada kartu inventaris. Jika diperlukan, hubungi pengelola barang.</p>
        @else
            <h1 id="verification-title">{{ $verification['name'] }}</h1>
            @if ($verification['active'])
                <p><span class="status">Terdaftar · Aktif</span></p>
            @else
                <p><span class="status inactive">Tidak aktif</span></p>
            @endif
            <p class="note">Status berdasarkan catatan inventaris Asetra, bukan bukti keaslian fisik barang. Cocokkan identitas pada kartu.</p>
            <dl>
                @foreach ($verification['fields'] as $label => $value)
                    <div class="field"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
            @if ($verification['map'])
                <section class="location-map" aria-labelledby="location-map-title">
                    <h2 id="location-map-title">Lokasi Unit Kerja saat ini</h2>
                    <iframe title="Google Maps · Lokasi aset" src="{{ $verification['map']['embed'] }}"
                        loading="lazy" referrerpolicy="no-referrer"></iframe>
                    <p>{{ $verification['map']['unit'] }}</p>
                    <p class="note">{{ $verification['map']['point'] }}</p>
                    <a href="{{ $verification['map']['url'] }}" target="_blank" rel="noopener noreferrer">Buka Google Maps</a>
                </section>
            @endif
        @endif
    </section>
    <footer>Informasi verifikasi publik terbatas. Detail administrasi dan riwayat transaksi hanya tersedia untuk akun yang berwenang.</footer>
</main>
</body>
</html>
