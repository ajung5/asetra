@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : ($status ?? 500);
    $messages = [
        400 => ['Hmm, permintaannya belum pas.', 'Coba periksa lagi data atau alamat yang kamu masukkan.'],
        401 => ['Eits, kenalan dulu!', 'Masuk ke akunmu untuk melanjutkan.'],
        402 => ['Layanan belum tersedia.', 'Hubungi pengelola layanan jika kamu membutuhkan akses.'],
        403 => ['Eits, aksesnya terbatas.', 'Akunmu belum punya izin untuk membuka halaman atau melakukan aksi ini.'],
        404 => ['Oops, sepertinya kamu tersesat.', 'Halaman ini mungkin sudah pindah, dihapus, atau alamatnya kurang tepat.'],
        405 => ['Cara aksesnya kurang tepat.', 'Buka halaman melalui menu Asetra dan coba lagi.'],
        406 => ['Formatnya belum cocok.', 'Coba buka kembali menggunakan format yang didukung.'],
        407 => ['Akses jaringan perlu verifikasi.', 'Hubungi pengelola jaringan untuk melanjutkan.'],
        408 => ['Waktunya habis, nih.', 'Koneksi terlalu lama merespons. Periksa jaringan dan coba lagi.'],
        409 => ['Eh, datanya sudah berubah.', 'Muat ulang halaman supaya kamu bekerja dengan data terbaru.'],
        410 => ['Halaman ini sudah pamit.', 'Konten tersebut tidak tersedia lagi.'],
        411 => ['Ukuran permintaan belum jelas.', 'Buka kembali formulir dan coba lagi.'],
        412 => ['Syarat permintaan belum terpenuhi.', 'Muat ulang data sebelum melanjutkan.'],
        413 => ['Wah, filenya kebesaran.', 'Perkecil ukuran file sesuai batas unggahan, lalu coba lagi.'],
        414 => ['Alamatnya kepanjangan.', 'Gunakan menu Asetra untuk membuka halaman yang kamu butuhkan.'],
        415 => ['Format file belum didukung.', 'Pilih tipe file yang sesuai dengan petunjuk pada formulir.'],
        416 => ['Bagian file tidak tersedia.', 'Coba unduh file dari awal.'],
        417 => ['Permintaannya belum bisa diproses.', 'Coba buka ulang halaman.'],
        418 => ['Wah, permintaan ini unik.', 'Gunakan menu Asetra untuk melanjutkan.'],
        419 => ['Sesi kamu sudah kedaluwarsa.', 'Buka ulang formulir atau masuk kembali. Jangan kirim ulang data sebelum memeriksa hasil transaksi.'],
        421 => ['Permintaan salah tujuan.', 'Buka kembali alamat resmi Asetra.'],
        422 => ['Ada yang perlu diperbaiki.', 'Cek kembali isian atau kondisi data sebelum mencoba lagi.'],
        423 => ['Data sedang dikunci.', 'Tunggu hingga proses lain selesai.'],
        424 => ['Ada proses terkait yang gagal.', 'Periksa hasil proses sebelumnya.'],
        425 => ['Belum waktunya diproses.', 'Tunggu sebentar, lalu coba lagi.'],
        426 => ['Koneksi perlu diperbarui.', 'Gunakan browser dan protokol yang didukung.'],
        428 => ['Data terbaru diperlukan.', 'Muat ulang halaman sebelum melakukan aksi.'],
        429 => ['Santai dulu, ya.', 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar, lalu coba lagi.'],
        431 => ['Permintaan browser terlalu besar.', 'Coba buka halaman di sesi browser baru.'],
        451 => ['Konten dibatasi.', 'Hubungi pengelola untuk informasi lebih lanjut.'],
        500 => ['Ups, Asetra lagi kendala.', 'Ada gangguan internal. Coba lagi nanti atau laporkan kode ini ke pengelola.'],
        501 => ['Fitur ini belum siap.', 'Aksi tersebut belum didukung oleh layanan.'],
        502 => ['Koneksi antar layanan lagi bermasalah.', 'Coba lagi beberapa saat lagi.'],
        503 => ['Asetra lagi istirahat sebentar.', 'Layanan sedang dalam pemeliharaan atau sementara tidak tersedia.'],
        504 => ['Responsnya lama banget.', 'Layanan belum merespons tepat waktu. Coba lagi nanti.'],
        505 => ['Versi koneksinya belum cocok.', 'Gunakan browser terbaru untuk membuka Asetra.'],
        506 => ['Konfigurasi layanan sedang bermasalah.', 'Laporkan ke pengelola.'],
        507 => ['Penyimpanan layanan penuh.', 'Hubungi pengelola sebelum mengulangi aksi.'],
        508 => ['Proses berulang tanpa selesai.', 'Laporkan ke pengelola.'],
        510 => ['Layanan membutuhkan konfigurasi tambahan.', 'Hubungi pengelola.'],
        511 => ['Jaringan perlu autentikasi.', 'Periksa koneksi jaringan dan coba lagi.'],
    ];
    [$heading, $description] = $messages[$code] ?? ($code >= 500
        ? ['Layanan sedang terkendala.', 'Coba lagi nanti atau hubungi pengelola.']
        : ['Ada yang kurang pas.', 'Periksa permintaanmu atau kembali ke halaman utama.']);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex"><title>{{ $code }} — Asetra</title>
    <style>
        :root{color-scheme:light dark;--bg:#f1f5f9;--card:#fff;--text:#0f172a;--muted:#475569;--accent:#047857;--line:#dbe4eb}
        @media(prefers-color-scheme:dark){:root{--bg:#0f172a;--card:#172337;--text:#f1f5f9;--muted:#cbd5e1;--accent:#059669;--line:#334155}}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:var(--bg);color:var(--text);font:16px/1.6 system-ui,sans-serif}
        main{width:min(100%,530px);padding:clamp(24px,6vw,48px);background:var(--card);border:1px solid var(--line);border-radius:24px;box-shadow:0 18px 50px #0001}
        .brand{font-weight:800;letter-spacing:.12em}.code{display:inline-block;margin:24px 0 8px;border:1px solid var(--line);border-radius:10px;padding:4px 12px;font-weight:700}
        h1{font-size:clamp(25px,5vw,34px);line-height:1.2;margin:12px 0}p{color:var(--muted)}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:26px}
        a{display:inline-block;padding:10px 16px;border-radius:10px;text-decoration:none;border:1px solid var(--line);color:var(--text);font-weight:650}
        a.primary{background:var(--accent);color:#fff;border-color:var(--accent)}a:focus-visible{outline:3px solid #38bdf8;outline-offset:3px}
        footer{font-size:12px;color:var(--muted);margin-top:28px}.detail{padding:10px 14px;border:1px solid var(--line);border-radius:10px;overflow-wrap:anywhere}
    </style>
</head>
<body><main>
    <div class="brand">ASETRA</div><span class="code">HTTP {{ $code }}</span>
    <h1>{{ $heading }}</h1><p>{{ $description }}</p>
    @if ($code === 422 && isset($exception) && filled($exception->getMessage()))
        <p class="detail">{{ $exception->getMessage() }}</p>
    @endif
    <div class="actions"><a class="primary" href="{{ url('/') }}">Ke halaman utama</a>
        @if(in_array($code, [401, 419]))<a href="{{ url('/login') }}">Masuk kembali</a>@endif
    </div>
    <footer>ASETRA · Manajemen Aset TIK · Kode referensi HTTP {{ $code }}</footer>
</main></body></html>
