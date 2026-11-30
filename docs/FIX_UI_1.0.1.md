# Asetra v1.0.1 — Ikon dan preview BAST

Dasar perubahan: commit ad107acd5110eaad9efa990c8643c13f5117db4a.

## Perubahan

- Ikon pada source Laravel sebelumnya belum disertakan di markup; versi ini menambahkan komponen Blade SVG lokal (`x-icon`, `x-asset-icon`). Tidak memerlukan CDN, font ikon, JavaScript, atau paket Composer/npm tambahan.
- Logo, favicon, menu, tombol, ringkasan inventaris, serta baris/detail aset memiliki ikon. Ikon jenis aset dipilih dari nama/kategori, dengan fallback ikon kotak.
- Tombol `Unduh PDF` pada detail BAST diganti `Preview BAST`.
- Halaman `/basts/{id}/preview` menampilkan PDF dalam iframe, tombol Kembali dan Download PDF.
- Endpoint `/basts/{id}/pdf` mengirim `Content-Disposition: inline`; download eksplisit memakai `?download=1` dengan `attachment`.
- Browser yang tidak mendukung PDF tertanam mendapatkan tautan membuka preview PDF di tab baru. Pengaturan browser untuk selalu mengunduh PDF dapat mengesampingkan tampilan inline; gunakan browser dengan penampil PDF aktif.
- Pemeriksaan login dan hak akses BAST berlaku pada preview, PDF inline, serta download. Respons dokumen diberi cache-control private/no-store.
- Footer menjadi v1.0.1 dan URL CSS menggunakan versi untuk menghindari cache stylesheet lama.

## Instalasi patch

Letakkan `patch_asetra_icons_bast_preview.py` di root project, sejajar `artisan`:

```bash
python3 patch_asetra_icons_bast_preview.py
php artisan optimize:clear
```

CSS hasil build disertakan; tidak perlu npm untuk memasang patch. Refresh browser dengan Cmd+Shift+R (Mac) atau Ctrl+Shift+R (Windows). Jika deployment menggunakan cache, jalankan kembali `php artisan optimize` setelah pemeriksaan.

Patch memeriksa hash file dasar sebelum menulis, menolak konflik lokal, dan menyimpan backup file yang diganti. Jangan commit folder `.asetra-patch-backups` atau script patch. Tidak ada migrasi/seeding/reset database pada patch ini.

## Validasi

`php artisan test`: 15 tests passed, 582 assertions (SQLite / PHP 8.4). Pengujian meliputi rendering SVG, tombol menuju preview, HTML preview, response inline vs attachment, dan penolakan akses tanpa login/lintas OPD, serta seluruh tes yang sudah ada. Kompilasi Blade dan Tailwind berhasil. Pemeriksaan dilakukan melalui response server; pengaturan PDF viewer browser/perangkat pengguna tetap perlu dicoba.
