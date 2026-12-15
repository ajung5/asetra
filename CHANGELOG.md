# Changelog

Riwayat perubahan Asetra. Versi mengikuti Semantic Versioning.

## [1.23.9] - 2026-12-15

- Sederhanakan Master Preset BAST/BAP menjadi upload/ganti DOCX ber-placeholder dan preview PDF; hentikan editor redaksi/HTML dan endpoint pertukaran editor.
- Isi placeholder langsung di salinan Word dan konversi melalui LibreOffice agar tabel tanpa border, kop, style dan layout Word tidak dibentuk ulang oleh HTML/Dompdf.
- Validasi file dan hasil preview sebelum menyimpan revisi, pertahankan format lama dan snapshot transaksi, serta batasi penyimpanan data sumber Word pada audit.

## [1.23.8] - 2026-12-15

- Tambahkan NIP dan jabatan sesuai Unit Kerja pengguna aktif pada card detail aset internal.
- Tampilkan SN dan IMEI lengkap pada verifikasi QR publik; pertahankan pembatasan data internal, rate limit dan header keamanan.

## [1.23.7] - 2026-12-15

- Maksimalkan area informasi card Pengguna aset saat ini pada halaman detail dan dialog aset dengan tata letak responsif.

## [1.23.6] - 2026-12-15

- Perbaiki kesalahan kompilasi Blade pada daftar BAST/BAP akibat pencampuran direktif PHP inline dan blok. Pertahankan ringkasan aset dan label Tanda Tangan Elektronik.

## [1.23.5] - 2026-12-15

- Ringkas kolom Aset dan Unit Kerja serta ID Aset / IMEI untuk transaksi multi-aset pada daftar serah terima dan pengembalian. Tautan jumlah aset lainnya membuka detail lengkap.
- Perjelas label pilihan TTE pada form unggah menjadi Tanda Tangan Elektronik tanpa mengubah nilai internal atau workflow.

## [1.23.4] - 2026-12-15

- Maksimalkan lebar informasi setiap aset pada detail BAST/BAP, termasuk ID aset, IMEI, nomor seri, dan jumlah foto. Unit Kerja tetap responsif tanpa mengubah data atau alur transaksi.

## [1.23.3] - 2026-12-15

- Sesuaikan lebar kolom Status dan Arsip dengan badge terpanjang pada daftar BAST/BAP. Prioritaskan sisa lebar untuk ID Aset / IMEI; pertahankan font dan tampilan mobile.

## [1.23.2] - 2026-12-15

- Ringkas badge Status dan Arsip pada daftar serah terima dan pengembalian dengan label bahasa Inggris. Pertahankan ukuran font, gunakan satu baris jika muat dan wrapping jika tidak; hapus catatan jumlah persetujuan dari daftar tanpa mengubah workflow.

## [1.23.1] - 2026-12-15

- Perbaiki tumpang tindih badge Status dan Arsip pada tabel daftar serah terima serta pengembalian. Label membungkus sesuai lebar kolom dan catatan persetujuan tetap berada di bawah status pada tampilan desktop maupun mobile. Tidak mengubah status, data arsip, atau alur transaksi.

## [1.23.0] - 2026-12-15

- Tambah editor dokumen master preset BAST/BAP dengan Summernote Lite 0.9.1 dan jQuery 3.7.1 lokal, toolbar format, pasal, placeholder, page break, gambar lokal dan lampiran otomatis.
- Impor isi DOCX (body, format dasar, tabel), validasi placeholder, sanitasi HTML server-side, preview PDF data dummy dan renderer rich template. Format kompleks Word/header/footer/gambar tidak ikut diimpor; edit ulang di editor.
- Pertahankan mode redaksi standar dan revisi/snapshot sebelumnya. Lampiran tabel landscape dan foto memakai renderer yang sudah tersedia; PDF arsip asli tetap utuh serta dapat dipreview.
- Tidak ada migration atau dependensi Composer/NPM tambahan pada instalasi Asetra; aset vendor sudah disertakan dengan lisensi.

## [1.22.0] - 2026-12-15

- Tambah alur unduh, edit, dan muat ulang redaksi preset BAST/BAP melalui Word (.docx). Impor tidak otomatis menyimpan; placeholder, revisi dan snapshot tetap divalidasi. Layout dan format PDF tetap mengikuti Asetra.
- Tambah Preview pada arsip PDF bertanda tangan, dengan otorisasi transaksi, verifikasi SHA-256 dan respons inline privat. Unduhan asli, TTE maupun tanda tangan basah, tidak diubah atau diberi footer tambahan.
- Tidak ada migration ataupun dependensi Composer baru.

## [1.21.4] - 2026-12-11

- Tambahkan lampiran foto utama untuk BAST/BAP satu aset, termasuk preview preset serta PDF turunan unggahan Word/PDF. Pertahankan dokumen utama, snapshot dan format multi-aset; tidak ada migration tambahan.

## [1.21.3] - 2026-12-11

- Selaraskan lampiran rincian BAST/BAP dengan referensi Word: metadata nomor dan tanggal saja, posisi kiri/kanan, nama aset tebal dan perataan sel.

## [1.21.2] - 2026-12-11

- Lampiran foto BAST/BAP hanya memakai foto pertama per aset, dengan rasio seragam 3:2 dan grid 6 aset per halaman; jumlah foto pada detail disesuaikan.

## [1.21.1] - 2026-12-11

- Perbaiki direktif Blade pada jumlah foto lampiran detail BAST/BAP dan tambah assertion untuk aset dengan/tanpa foto.

## [1.21.0] - 2026-12-11

- Tambah upload/preview foto pada registrasi dan edit manual aset, validasi JPEG/PNG, batas 3 foto × 2 MB, normalisasi JPEG, dan akses privat.
- Versi foto tersimpan dalam snapshot, ditampilkan sebagai lampiran foto A4 landscape BAST/BAP multi-aset; foto dummy pada preview preset.
- PDF asli/bertanda tangan tetap utuh; batas arsip bertanda tangan multi-aset berfoto 25 MB. Tambah migration additive dan test regresi.

## [1.20.8] - 2026-12-11

- Hapus page break paksa sebelum ketentuan BAST bawaan; judul ketentuan pada preset bawaan maupun kustom menggunakan format paragraf normal dan pagination alami. Lampiran aset tetap terpisah.

## [1.20.7] - 2026-12-11

- Catatan opsional lampiran BAST/BAP multi-aset disimpan dalam snapshot transaksi, ditampilkan di detail serta PDF/Word yang dihasilkan. PDF unggahan tetap utuh.

## [1.20.6] - 2026-12-11

- Preset bawaan dan kustom BAST/BAP tampil dalam satu tabel terfilter; preset bawaan diberi label dan berada paling atas.
- Tombol Preview/Edit sejajar dan jarak area pencarian ke tabel diperbaiki.

## [1.20.5] - 2026-12-11

- Test integrasi LibreOffice di-skip secara default dan hanya dijalankan jika ASETRA_TEST_SOFFICE diatur secara eksplisit.

## [1.20.4] - 2026-12-11

- Pengujian Word memakai LibreOffice lokal jika path ASETRA_SOFFICE hanya berlaku di server lain. Skip integrasi jika tidak tersedia; override ASETRA_TEST_SOFFICE yang tidak valid tetap gagal.

## [1.20.3] - 2026-12-11

- Metadata lampiran multi-aset BAST/BAP hanya memuat nomor dan tanggal; tabel, catatan, dan tanda tangan tetap.
- Pengujian konversi Word mencari LibreOffice otomatis di PATH dan lokasi instalasi umum, termasuk macOS; konfigurasi eksplisit yang salah gagal dengan pesan yang jelas.

## [1.20.2] - 2026-12-11

- Batas memori PHPUnit 512 MiB khusus pengujian PDF/XLSX beruntun; konfigurasi PHP produksi tetap.
- Bersihkan worksheet fixture Excel melalui finally, termasuk jika writer gagal.

## [1.20.1] - 2026-12-11

- Perbaikan alokasi memori pembacaan DOCX sesuai ukuran komponen aktual; validasi ZIP dan batas XML dilakukan sebelum dekompresi.

## [1.20.0] - 2026-12-11

- Lampiran sembilan kolom A4 landscape pada BAST/BAP multi-aset, termasuk Word, dengan metadata, catatan, dan tanda tangan.
- Indentasi klausul dinamis dan viewport lima pilihan aset tambahan dengan pencarian.

## [1.19.0] - 2026-12-11

- Empat preset bawaan dapat diedit admin dan dipakai otomatis sesuai jenis berita acara serta jumlah aset.
- Dukungan Word DOCX dengan substitusi placeholder, validasi paket, konversi PDF dan lampiran otomatis untuk multi-aset.
- Snapshot draft, PDF dan arsip bertanda tangan lama tetap dipertahankan.

## [1.18.0] - 2026-12-11

- Preview PDF preset dan draft bawaan dengan data contoh, termasuk perubahan redaksi sebelum disimpan.
- Kategori preset khusus satu aset dan multi-aset; filter otomatis dan validasi backend.
- Migration kompatibel dengan preset dan snapshot transaksi lama.

## [1.17.0] - 2026-12-11

- Master preset dinamis BAST dan BAP terpisah, dengan revisi, status aktif, placeholder dan audit log.
- Pemilihan preset pada pembuatan berita acara, dengan snapshot redaksi untuk menjaga riwayat.
- Lampiran PDF multi-aset setelah dokumen utama; format dokumen satu aset dan file PDF unggahan dipertahankan.

## [1.16.0] - 2026-12-11

- Pengajuan BAST/BAP oleh pengguna dan penanggung jawab dengan kontrol akses sesuai penugasan.
- Dokumen multi-aset, PDF dan laporan multi-item, riwayat per aset, dan validasi transaksi atomik.
- Halaman HTTP error modern dengan fallback 4xx/5xx.
- Proteksi penghapusan/reset/purge terhadap rantai transaksi multi-aset untuk menjaga integritas data.

## [1.15.0] - 2026-12-10

### Added
- Ekspor CSV master data pengguna dan Unit Kerja.
- Dropdown Unit Kerja dengan pencarian nama atau ID pada formulir dan filter yang mendukung pemilihan Unit Kerja.
- Kolom Serial Number pada daftar inventaris dengan pengurutan.

### Changed
- Visibilitas kategori inventaris mengikuti ruang lingkup akses masing-masing pengguna.
- Detail aset menggunakan modal berbasis fragmen HTML, bukan iframe; halaman detail penuh tetap tersedia.
- PDF BAST menggunakan jarak setelah paragraf 6 pt, target spasi 1,5 dengan kompensasi metrik Dompdf, dan jarak 18 pt setelah blok identitas penyerah/penerima.
- Narasi BAST rata kiri pada awal paragraf, tanpa indentasi baris pertama; penjajaran justify, indentasi poin dan rincian barang, kop, serta ruang tanda tangan dipertahankan.
- Ketentuan BAST Penyerahan poin 1 berlaku universal untuk inventaris kedinasan sesuai peruntukannya.
- Versi aplikasi dan dokumentasi diperbarui menjadi 1.15.0.

### Fixed
- Penanganan pemuatan detail aset dengan timeout dan fallback halaman penuh.
- Responsivitas global seluruh toolbar pencarian dan filter daftar pada delapan halaman: Dashboard, Daftar Aset, Serah Terima, Pengembalian, Pemusnahan & Penghapusan, Pengguna, Unit Kerja, dan Kategori Aset.
- Kolom pencarian dan filter memiliki lebar minimum adaptif, otomatis pindah baris ketika ruang tidak cukup, serta mengelompokkan tombol Terapkan/Reset. Aturan CSS dipusatkan pada `asetra-filters.css` dengan pengujian struktural untuk delapan halaman; parameter filter dan hak akses tetap utuh.

### Compatibility
- Tidak ada migration atau dependency baru dibanding v1.14.0.
- PDF unggahan dan arsip bertanda tangan yang telah tersimpan tidak ditulis ulang.
- Pengujian geometri BAST tetap menargetkan dua halaman A4 untuk penyerahan dan satu halaman A4 untuk pengembalian pada data normal.

## [1.14.0] - 2026-12-10

### Added
- Command read-only `asetra:document-storage` untuk memantau ukuran payload dan integritas penyimpanan dokumen.
- Snapshot identitas pelaku dan pemulih pada arsip penghapusan BAST/BAP.

### Changed
- Normalisasi kategori aset dengan foreign key `assets.category_id`; label kategori tetap tersedia untuk kompatibilitas.
- Format arsip schema 2 dengan kompatibilitas pemulihan schema 1.

### Compatibility
- Upgrade dari v1.13.2 memerlukan dua migration additive. Lihat README untuk prosedur backup dan upgrade.
- Riwayat versi sebelumnya tetap tercatat di README.
