# Asetra v1.23.9

Aplikasi manajemen aset Unit Kerja dengan Laravel 13, Blade, Tailwind CSS, QR, dan PDF BAST.

**Workflow saat ini:** Persetujuan aplikasi untuk seluruh transaksi pending hanya dilakukan oleh pengelola aktif Unit Kerja pemilik aset. Pemegang aset dan penanggung jawab tetap menjadi pihak dokumen; riwayat transaksi selesai memakai skema persetujuan asal. Persetujuan aplikasi bukan TTE.

## Pembaruan v1.23.9 — preset Word langsung (tanpa editor)

- Admin membuat preset BAST/BAP dengan mengunggah DOCX maksimal 2 MB yang sudah berisi placeholder. Kelola nama, jumlah aset, status dan penggantian file. Preview PDF menggunakan data contoh tanpa menyimpan. Summernote dan editor redaksi/endpoint impor-ekspor editor tidak lagi tersedia.
- Asetra mengisi placeholder pada salinan DOCX tanpa mengubah properti tabel, style atau border asli, lalu mengonversi melalui LibreOffice (konfigurasi `ASETRA_SOFFICE` yang sudah ada). Borderless tetap borderless; tabel lampiran aset yang dibangkitkan aplikasi tetap mengikuti format bawaan. Font server yang berbeda dapat mengubah layout; footer draft menyesuaikan skala halaman agar tidak menutupi konten.
- Wajib {nomor}, {tanggal}; untuk satu aset {id_aset} atau {daftar_aset}; untuk multi-aset letakkan {daftar_aset} pada paragraf tersendiri di akhir body setelah tanda tangan. Lihat daftar placeholder pada form. Format .docx biasa tanpa makro, tautan/objek eksternal, atau field dinamis selain nomor halaman. PDF konversi maksimal 2 MB dan 100 halaman.
- Preset lama dan PDF arsip bertanda tangan tetap dapat dipreview. Penggantian sumber Word membuat revisi; snapshot transaksi tidak ikut berubah. Tidak ada migration, ONLYOFFICE, atau dependensi baru; sumber DOCX dikodekan dalam JSON preset dan snapshot transaksi sehingga ukuran database/backup dapat bertambah.
- Riwayat editor pada v1.23.0 dan v1.22.0 di bawah adalah dokumentasi historis, bukan alur penggunaan preset saat ini.

## Pembaruan v1.23.8 — identitas pengguna dan verifikasi QR

- Card Pengguna aset saat ini menambahkan NIP dan jabatan sesuai Unit Kerja pengguna aktif. Informasi tersebut hanya ditampilkan pada detail internal yang sudah dilindungi akses.
- Verifikasi aset publik melalui QR menampilkan Serial Number dan IMEI lengkap sebagai bagian dari allowlist. Detail pengguna, NIP, jabatan, harga, dan riwayat tetap privat. Siapa pun yang memiliki URL QR dapat membaca SN dan IMEI tanpa login; pengelola perlu memastikan klasifikasi dan persetujuan publikasi data.

## Pembaruan v1.23.7 — card pengguna aset saat ini

- Nama pengguna, Unit Kerja pengguna aktif, dan Unit Kerja pemilik ditata berdampingan menggunakan seluruh lebar card jika ruang tersedia, dan otomatis tersusun ulang pada layar sempit. Berlaku pada detail aset langsung dan dialog inventaris; data dan alur transaksi tidak berubah.

## Pembaruan v1.23.6 — perbaikan kompilasi Blade daftar transaksi

- Gunakan bentuk blok PHP Blade secara konsisten agar pemrosesan @php tidak mengambil markup dan direktif perulangan di antara dua blok. Perbaikan berlaku untuk daftar serah terima dan pengembalian; ringkasan aset dan label jenis tanda tangan versi 1.23.5 dipertahankan.

## Pembaruan v1.23.5 — ringkasan daftar transaksi

- Daftar serah terima dan pengembalian menampilkan nama aset pertama (maksimal dua baris), tautan +N aset lainnya untuk transaksi multi-aset, serta Unit Kerja. ID Aset / IMEI meringkas dua aset pertama; detail transaksi tetap menampilkan seluruh aset.
- Pilihan jenis tanda tangan saat unggah arsip menggunakan label Tanda Tangan Elektronik; nilai internal tte dan proses penyimpanan PDF asli tidak berubah.

## Pembaruan v1.23.4 — detail aset transaksi

- Setiap aset pada card Aset dalam transaksi ditampilkan selebar area isi card. Informasi Unit Kerja pemilik dan pengguna tetap berdampingan jika ruang mencukupi, dan tersusun vertikal pada layar kecil.

## Pembaruan v1.23.3 — lebar kolom BAST/BAP adaptif

- Kolom Status dan Arsip mengikuti lebar badge terpanjang pada daftar yang tampil (termasuk padding). Kolom ID Aset / IMEI menggunakan seluruh ruang yang tersisa. Kolom Aset, BAST, dan Aksi dibatasi agar proporsional; badge tetap menggunakan ukuran font asli dan hanya membungkus jika ruang tidak mencukupi. Tata letak kartu mobile tetap dipertahankan.

## Pembaruan v1.23.2 — badge ringkas daftar BAST/BAP

- Badge Status menggunakan Pending, Done dan Canceled; Arsip menggunakan Uploaded, Not uploaded dan Not ready. Badge mempertahankan ukuran font dan memakai satu baris bila ruang cukup, dengan wrapping sebagai fallback. Hapus teks jumlah persetujuan dari tabel daftar saja; persetujuan, filter, pelaporan dan riwayat tidak berubah.

## Pembaruan v1.23.1 — perataan daftar BAST/BAP

- Badge pada kolom Status dan Arsip di daftar serah terima serta pengembalian dibatasi pada ruang kolom masing-masing. Teks panjang membungkus, catatan persetujuan tetap satu grup dengan status, dan isi kartu mobile tidak bertumpuk. Tidak ada migration atau perubahan alur persetujuan.

## Pembaruan v1.23.0 — editor dokumen preset BAST/BAP

- Admin dapat memilih Editor dokumen (Summernote Lite lokal) atau Redaksi standar. Template rich memakai satu dokumen A4 portrait, toolbar pasal, format, tabel, placeholder, gambar JPEG/PNG lokal dan page break. Contoh standar/pasal/pasal-lampiran dapat dimuat; konfirmasi diperlukan sebelum mengganti isi.
- Word .docx maksimal 2 MB diimpor ke editor tanpa LibreOffice tambahan: body, format teks dasar, paragraf dan tabel. Header/footer, gambar, section/orientasi halaman, style kompleks dan penomoran otomatis tidak dipertahankan secara identik; rapikan di editor. Impor tidak menyimpan preset otomatis. Jalankan Preview PDF sebelum Simpan.
- Placeholder nomor, tanggal, penyerah dan penerima wajib. Data tunggal tidak boleh dipakai pada multi-aset. Letakkan {daftar_aset} pada paragraf tersendiri atau pilih lampiran tabel landscape otomatis (tidak keduanya). Foto aset diaktifkan melalui checkbox; catatan memakai placeholder {catatan_lampiran} atau catatan pada lampiran tabel. Pilihan rich disimpan dalam snapshot dan tidak mengubah transaksi lama.
- Signed PDF (TTE maupun scan) dapat dipreview di tab baru, dengan pemeriksaan akses dan SHA-256. File asli tetap byte-exact tanpa footer tambahan. Vendor Summernote Lite/jQuery lokal tanpa CDN; tidak ada migration atau npm build yang diperlukan. Bersihkan cache dan jalankan test setelah patch.

## Pembaruan v1.22.0 — edit redaksi preset melalui Word dan preview arsip

- Di Master Preset BAST/BAP, pilih Tambah/Edit, Unduh Word (.docx), edit kolom kanan pada tabel dengan Word/LibreOffice, lalu Muat redaksi Word, periksa preview PDF dan Simpan preset. Hanya teks lima bagian yang diimpor, bukan tata letak atau style Word. Pertahankan label dan placeholder; gunakan penomoran manual. Tidak memakai LibreOffice pada server untuk proses pertukaran redaksi ini.
- Preview pada Arsip dokumen bertanda tangan tersedia di sebelah tombol Unduh dokumen. PDF asli tetap privat dan diverifikasi terhadap SHA-256 sebelum dikirim, tanpa perubahan byte. Footer otomatis hanya untuk salinan draf; PDF TTE atau scan tanda tangan basah menyimpan footer jika sudah terdapat pada file unggahan.
- Tidak ada migration/dependensi baru. Setelah patch, bersihkan cache dan jalankan pengujian.

## Pembaruan v1.21.4 — foto BAST/BAP satu aset

- BAST/BAP satu aset kini memuat lampiran foto pertama dari snapshot, A4 landscape, foto 81 × 54 mm rasio 3:2 tanpa distorsi, dengan nomor dan tanggal. Rincian aset tetap di dokumen utama, tanpa tabel lampiran multi-aset. Berlaku untuk preset, preview dan PDF turunan draf unggahan; dokumen tanpa foto dan arsip asli/bertanda tangan tetap tidak berubah. Batas PDF bertanda tangan untuk dokumen berfoto 25 MB. Tidak ada migration tambahan.

## Pembaruan v1.21.3 — konsistensi lampiran BAST/BAP

- Metadata lampiran rincian hanya Nomor (kiri) dan Tanggal (kanan), dengan tabel sembilan kolom mengikuti referensi Word: nama aset tebal dan sel rata tengah vertikal. Lampiran Word memakai tabel metadata tanpa garis. Catatan, tanda tangan, status draft/preview dan lampiran foto tetap dipertahankan.

## Pembaruan v1.21.2 — proporsi lampiran foto

- Lampiran BAST/BAP multi-aset hanya menampilkan foto pertama dari snapshot setiap aset. Grid A4 landscape 3 × 2 menampung maksimal 6 aset per halaman, dengan kanvas seragam 3:2 (81 × 54 mm) dan padding putih tanpa crop/distorsi. Galeri master tetap maksimal 3 foto. Tidak ada migration tambahan.

## Pembaruan v1.21.1 — perbaikan detail BAST/BAP

- Pisahkan direktif Blade untuk jumlah foto lampiran agar detail BAST/BAP dapat dirender tanpa HTTP 500. Tidak ada perubahan database.

## Pembaruan v1.21.0 — foto aset dan lampiran dokumentasi

- Registrasi/edit manual menyediakan maksimal 3 foto JPG/JPEG/PNG per aset; 2 MB dan 12 megapiksel per foto. Preview sebelum simpan, galeri detail privat, penggantian/penghapusan foto aktif. Excel tidak berubah.
- Server memvalidasi isi gambar dan menyimpan versi JPEG terkompresi (sisi terpanjang maksimal 1000 px, maksimal 60.000 byte), tanpa EXIF/metadata asli. Foto disimpan privat dalam DB, tidak pada public/storage. Versi lama dipertahankan untuk snapshot dan arsip; tetapkan kebijakan retensi serta backup DB terenkripsi.
- BAST/BAP multi-aset menambahkan halaman foto A4 landscape setelah tabel lampiran sembilan kolom. Nomor urut dan ID inventaris sesuai snapshot saat pengajuan; preview preset memakai ilustrasi dummy. Aset tanpa foto tidak menambah halaman; dokumen satu aset tetap.
- Draf PDF/Word unggahan memperoleh foto pada PDF turunan preview/unduhan; arsip asli dan PDF bertanda tangan tidak diubah. Batas PDF bertanda tangan khusus dokumen multi-aset berfoto menjadi 25 MB; draf dan foto dokumentasi terpisah tetap 2 MB.
- Upgrade: backup DB dan source, hentikan akses/worker, terapkan migration additive dengan `php artisan migrate --force`, lalu bersihkan cache dan uji. Untuk upload tiga foto sekaligus pastikan post_max_size minimal 8M; bila menerima PDF bertanda tangan berfoto atur upload_max_filesize 25M atau lebih, post_max_size minimal 32M, memory_limit sesuai beban (disarankan mulai 512M untuk pengujian besar), dan batas request web server serta paket MySQL sesuai kapasitas. Jangan gunakan migrate:fresh atau seed ulang. Ekstensi GD dan fileinfo diperlukan.

## Pembaruan v1.20.8 — alur paragraf ketentuan BAST

- Judul ketentuan preset bawaan dan kustom mengikuti paragraf/rincian sebelumnya tanpa page break paksa, dengan format paragraf normal. Page break lampiran aset tetap dipertahankan.

## Pembaruan v1.20.7 — catatan lampiran

- Form BAST/BAP multi-aset memiliki catatan opsional (maksimal 1.000 karakter/12 baris), disimpan di snapshot dan dicetak pada lampiran PDF sistem/Word. Untuk PDF unggahan, edit catatan di file asli; dokumen satu aset tidak memiliki lampiran.

## Pembaruan v1.20.6 — layout master preset

- Preset standar dan kustom tampil dalam satu tabel BAST/BAP, dapat dicari dan difilter berdasarkan jumlah aset. Label bawaan membedakan jenis preset, tombol aksi sejajar.

## Pembaruan v1.20.5 — LibreOffice test opsional

- Test konversi LibreOffice di-skip secara default, meskipun LibreOffice sudah terpasang. Jalankan secara eksplisit dengan ASETRA_TEST_SOFFICE=/path/to/soffice php artisan test --filter=test_actual_word_conversion. Konfigurasi aplikasi dan test lainnya tetap.

## Pembaruan v1.20.4 — deteksi LibreOffice lintas lingkungan

- Jika ASETRA_SOFFICE tidak ditemukan pada host pengujian, PHPUnit mencari soffice lokal melalui PATH dan lokasi instalasi umum. Tanpa LibreOffice, hanya test konversi nyata yang di-skip. Override ASETRA_TEST_SOFFICE yang salah tetap gagal; jalankan `unset ASETRA_TEST_SOFFICE` untuk kembali ke deteksi otomatis. Konfigurasi aplikasi tidak diubah.

## Pembaruan v1.20.3 — ringkas lampiran dan pengujian Word

- Lampiran PDF/Word multi-aset hanya menampilkan nomor dan tanggal sebagai metadata; rincian aset serta tanda tangan tetap.
- PHPUnit otomatis mencari LibreOffice berdasarkan ASETRA_TEST_SOFFICE, ASETRA_SOFFICE, PATH dan lokasi instalasi umum (termasuk macOS). Tanpa LibreOffice pengujian integrasi nyata di-skip; jika path dikonfigurasi eksplisit tetapi salah, test gagal. Untuk penggunaan aplikasi, atur ASETRA_SOFFICE di .env sesuai executable pada server.

## Pembaruan v1.20.2 — stabilitas pengujian

- PHPUnit memakai batas memori 512 MiB melalui phpunit.xml untuk menjalankan seluruh pengujian PDF dan Excel dalam satu proses. Pengaturan PHP web/produksi tidak diubah.
- Fixture Excel selalu melepaskan worksheet setelah proses penulisan.

## Pembaruan v1.20.1 — stabilitas upload Word

- Pembacaan DOCX sesuai ukuran aktual XML; batas 2 MiB per XML dan 4 MiB total XML sebelum dekompresi. Batas total isi ZIP tetap 20 MiB.

## Pembaruan v1.20.0 — format lampiran dan pemilihan aset

- BAST/BAP multi-aset menggunakan dokumen utama A4 portrait, diikuti lampiran A4 landscape dengan sembilan kolom, catatan pemeriksaan dan tanda tangan pihak penyerah/penerima.
- Template Word menggunakan lampiran landscape yang sama untuk placeholder `{daftar_aset}` multi-aset; PDF yang diunggah secara manual tetap utuh.
- Klausul bernomor, subpoin huruf dan bullet pada preset memperoleh indentasi menggantung; daftar aset tambahan menampilkan maksimal lima pilihan sekaligus dengan scroll dan pencarian.

## Pembaruan v1.19.0 — preset bawaan dan template Word

- Empat preset bawaan (BAST/BAP, satu/multi-aset) dapat diedit admin; kategori tetap aktif dan revisi disimpan pada transaksi baru.
- Draf unggahan mendukung PDF dan DOCX (maksimal 2 MB). Word memakai placeholder di teks, header, footer dan tabel; daftar multi-aset otomatis menjadi tabel lampiran jika `{daftar_aset}` ditempatkan sebagai paragraf terakhir.
- Untuk Word, pasang LibreOffice 7.4 atau lebih baru di host/server dan atur `ASETRA_SOFFICE` ke executable `soffice` (misalnya `/usr/bin/soffice` di Linux atau `/Applications/LibreOffice.app/Contents/MacOS/soffice` di macOS). Jalankan konverter sebagai user layanan terbatas, dengan akses jaringan dibatasi. PDF unggahan tetap bisa dipakai tanpa LibreOffice.
- File Word asli tidak disimpan; SHA-256 sumber dan PDF hasil konversi tersimpan. File bertanda tangan tetap PDF. Jalankan `php artisan migrate --force`.

## Pembaruan v1.18.0 — preview dan kategori preset

- Preset BAST dan BAP masing-masing memiliki kategori satu aset dan multi-aset. Form transaksi otomatis memfilter preset sesuai jumlah aset, dan backend memverifikasi kategori.
- Preview PDF dari daftar master, form admin (termasuk perubahan belum disimpan), serta pilihan preset di form transaksi menggunakan data contoh dan layout dokumen asli.
- Migration menyalin preset lama ke kategori multi-aset dan mempertahankan preset asli pada kategori satu aset; snapshot transaksi tetap utuh. Jalankan `php artisan migrate --force`.

## Pembaruan v1.17.0 — preset draft dan lampiran multi-aset

- Admin mengelola preset BAST dan BAP secara terpisah dari Master data. Judul, pembuka, narasi serah terima, klausul dan penutup dapat disesuaikan dengan placeholder dinamis.
- Pilih preset aktif pada formulir pembuatan berita acara atau ubah pilihan sebelum persetujuan sebagai pengelola; isi dan revisinya disalin ke snapshot transaksi. Draft standar Asetra dan unggahan PDF tetap tersedia.
- PDF yang dibentuk Asetra untuk satu aset mempertahankan rincian di dokumen utama. Untuk multi-aset, jumlah item dicantumkan di dokumen utama dan daftar lengkap diletakkan pada lampiran setelah tanda tangan (dapat melanjutkan beberapa halaman).
- PDF unggahan sendiri tetap utuh; pastikan lampiran aset telah disertakan secara manual.
- Jalankan `php artisan migrate --force` untuk menambahkan tabel master preset.

## Pembaruan v1.16.0 — BAST/BAP multi-aset

- Pengguna dapat mengajukan serah terima aset tersedia di Unit Kerja penugasannya untuk dirinya sendiri, atau pengembalian aset yang sedang dipegang. Penanggung jawab dan pengelola mengajukan transaksi sesuai Unit Kerja pemilik.
- Satu nomor BAST/BAP memuat maksimal 100 aset dengan pemilik dan pihak yang sama. Persetujuan tetap hanya oleh pengelola pemilik; perubahan pemegang, riwayat, dan pembatalan bersifat atomik.
- Dokumen lama tetap terbaca. Jalankan `php artisan migrate --force` sebelum menggunakan aplikasi.
- Halaman HTTP 4xx/5xx menggunakan pesan Bahasa Indonesia yang ramah dan tidak menampilkan detail internal server. Validasi formulir dan respons JSON tetap mengikuti mekanisme Laravel.
- Untuk menjaga integritas arsip, penghapusan/pemulihan otomatis rantai yang memiliki BAST multi-aset serta reset/purge terkait diblokir. Dokumen pending dapat dibatalkan seperti biasa.

## Pembaruan v1.15.0 — inventaris, kemudahan penggunaan, dan dokumen

- Master data pengguna dan Unit Kerja mendukung ekspor CSV sesuai hak akses.
- Pilihan Unit Kerja menggunakan dropdown yang dapat dicari; filter Unit Kerja pada inventaris, dashboard, dan usulan pemusnahan juga menggunakan pencarian.
- Daftar inventaris menampilkan Serial Number dan mendukung pengurutan kolom tersebut.
- Detail aset dimuat dalam modal menggunakan fragmen HTML dengan penanganan kegagalan dan timeout serta pilihan membuka halaman detail langsung; otorisasi tetap berlaku.
- Seluruh toolbar pencarian dan filter daftar menggunakan satu stylesheet responsif, `public/css/asetra-filters.css`: Dashboard, Daftar Aset, Serah Terima, Pengembalian, Pemusnahan & Penghapusan, serta master data Pengguna, Unit Kerja, dan Kategori Aset.
- Filter menyesuaikan lebar konten saat sidebar dibuka/ditutup, jendela split-screen, tablet, dan mobile. Kolom pencarian (240 px), Unit Kerja (220 px), tanggal (170 px), filter umum (130 px), dan jumlah per halaman (100 px) mempunyai lebar minimum yang dibatasi oleh ruang tersedia; filter otomatis pindah baris dan tombol Terapkan/Reset dikelompokkan. Parameter pencarian, hak akses, dan fungsi dropdown tidak berubah.
- Visibilitas kategori inventaris disesuaikan dengan ruang lingkup akses pengguna.
- PDF BAST: spasi antarbaris narasi ditargetkan 1,5 (kompensasi metrik Dompdf), jarak setelah paragraf 6 pt, satu baris kosong setelah blok identitas penyerah/penerima, narasi tanpa indentasi baris pertama, serta indentasi daftar bernomor dan rincian barang tetap dipertahankan.
- Ketentuan peminjaman poin 1 bersifat umum untuk semua kategori barang inventaris dan kegiatan kedinasan sesuai peruntukannya.
- PDF BAST yang dihasilkan dari template mengikuti format baru; file PDF unggahan dan arsip bertanda tangan yang telah tersimpan tidak ditulis ulang.

### Upgrade dari v1.14.0

Tidak ada migration atau dependency baru pada rilis ini. Pastikan database sudah memenuhi migration v1.14.0. Setelah memperbarui source, uji dahulu pada staging:

```bash
php artisan optimize:clear
php artisan test
```

Setelah pengujian berhasil dan deployment selesai, jalankan `php artisan optimize` pada production. Jangan menjalankan reset atau seeding database production untuk pembaruan ini.

Riwayat perubahan: [CHANGELOG.md](CHANGELOG.md).

## Pembaruan v1.14.0 — integritas skema dan arsip

- Kategori aset menggunakan `assets.category_id` (NOT NULL, foreign key ke `asset_categories.id`, RESTRICT saat penghapusan). Migration menambah referensi untuk seluruh aset lama, termasuk kategori historis yang belum tercatat, tanpa mengubah label asli, timestamp, ID aset, atau snapshot dokumen. Field `assets.category` tetap dipertahankan untuk kompatibilitas form, ekspor, dan PDF; penggantian nama kategori memperbarui mirror berdasarkan FK.
- Endpoint dan impor Excel tetap memvalidasi kategori dari master data. Penulisan internal melalui model Asset menyelaraskan ID dan label. Jangan melakukan INSERT/UPDATE kategori menggunakan raw SQL atau bulk query tanpa menyelaraskan keduanya.
- Arsip BAST/BAP menyimpan FK nullable `actor_user_id` dan `restored_user_id` dengan SET NULL ketika akun dihapus, serta snapshot identitas (ID, nama, peran) pada saat aksi. Kolom ID historis lama tidak diubah. Arsip lama tidak diberi nama atau hubungan pengguna retrospektif tanpa bukti identitas; snapshot baru dibuat untuk aksi pemulihannya.
- Format arsip baru schema 2 memasukkan category_id ke fingerprint; pemulihan schema 1 mengabaikan hanya kolom baru ini agar arsip lama tetap dapat dipulihkan jika aset/BAST/riwayat tidak berubah. Proteksi password, otorisasi, enkripsi, dan penolakan ketika keadaan aset berubah tetap berlaku.
- Dokumen tetap disimpan privat, transaksional di database; batas 2 MiB dan verifikasi SHA-256 tidak dihapus. Tidak ada pemindahan file otomatis, penghapusan dokumen, atau perubahan byte PDF/TTE. Command read-only baru:

  ```bash
  php artisan asetra:document-storage
  php artisan asetra:document-storage --verify --warn-mib=256
  ```

  Command mengukur ukuran payload logis (base64 dan arsip terenkripsi, bukan ukuran file DB), jumlah record, dan opsional verifikasi hash/ukuran dokumen serta dekripsi/struktur arsip. Exit 0 = normal, 1 = kesalahan integritas/input, 2 = ambang kapasitas tercapai. Sesuaikan ambang dengan kapasitas dan kebijakan instansi; jalankan verifikasi berkala di luar jam sibuk. Backup DB secara terenkripsi, simpan APP_KEY dan konfigurasi secara aman, dan uji restore di lingkungan terisolasi. Tidak melakukan verifikasi kriptografis TTE atau membuktikan kelengkapan histori terhadap sumber eksternal.
- Upgrade dari v1.13.2: hentikan akses dan worker, siapkan backup database yang dapat dipulihkan serta APP_KEY, jalankan test pada staging, lalu `php artisan migrate --force` dan `php artisan optimize:clear`. Dua migration additive diperlukan. Jangan menjalankan migrate:fresh, db:seed atau reset. Kategori kosong akan membuat migrasi ditolak sebelum DDL; perbaiki data secara terotorisasi dahulu. Pada MySQL DDL tidak selalu transaksional: jika upgrade gagal setelah DDL, hentikan aplikasi dan gunakan backup terverifikasi, jangan mencoba menjalankan ulang secara buta. Rollback produksi harus melalui backup konsisten source + DB, bukan penghapusan kolom secara manual.

### Riwayat v1.13.2 (sebelum upgrade)
Dashboard dan daftar aset dipisahkan; pencarian mendukung IMEI, KPI mengikuti filter, sidebar accordion dan tema terang olive, pengaturan profil, validasi cetak stiker QR dinamis dengan SN dan margin. Master kategori dan arsip penghapusan BAST/BAP diperkenalkan pada versi ini.

## Pembaruan v1.11.0

- Koordinat hanya dikelola pada Unit Kerja. Peta aset dibaca langsung dari Unit Kerja pengguna setelah serah terima disetujui, atau Unit Kerja pemilik jika aset tersedia. Peta QR publik tetap opt-in untuk aset aktif.
- Template Excel aset tidak lagi memiliki kolom `latitude` dan `longitude`; pilihan `tampilkan_peta_qr` tetap opsional. Unduh template terbaru. Template Unit Kerja tetap memiliki kedua kolom koordinat.
- BAST dapat menggunakan PDF bawaan atau draf PDF unggahan (maksimal 2 MB). PDF unggahan menjadi dokumen yang dilihat dan diunduh dari Preview BAST. Akses mengikuti izin BAST. Arsip PDF bertanda tangan tetap dapat diunggah setelah persetujuan. BAST dengan draf unggahan dilindungi oleh retensi dokumen aplikasi.
- Setelah memperbarui kode, jalankan `php artisan config:clear`, `php artisan view:clear`, dan `php artisan migrate` sebelum membuka aplikasi.

## Kebutuhan

- PHP 8.4+ (paket ini diuji pada PHP 8.4.28), Composer 2.
- Ekstensi ctype, curl, dom, fileinfo, filter, gd, hash, iconv, mbstring, openssl, pcre, PDO, pdo_sqlite (lokal) atau pdo_mysql (produksi), session, tokenizer, SimpleXML, xml, xmlreader, xmlwriter, zip.
- Node.js 22+ untuk rebuild Tailwind; CSS hasil build sudah disertakan.
- SQLite untuk awal. MySQL dapat dikonfigurasi di `.env`; pengujian otomatis paket ini memakai SQLite.

## Instalasi lokal

Ekstrak ZIP, masuk ke folder `asetra`, lalu jalankan:

```bash
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
php artisan asetra:admin
php artisan serve
```

Buka http://localhost:8000. Perintah `asetra:admin` meminta nama, email, dan password secara interaktif. Tidak ada akun/password default. Password minimal 12 karakter, huruf besar/kecil, angka, dan simbol; maksimal 72 byte.

Jika mengubah tampilan:

```bash
npm ci
npm run build
```

## Alur awal

1. Login admin; buka menu Unit Kerja untuk menambah atau mengimpor Unit Kerja dan mengubah kop dokumen. Buka menu Pengguna untuk mengelola akun; Audit log tersedia terpisah.
2. Buat akun User untuk pengelola (manager), pengguna (holder), dan penanggung jawab (responsible). Isi jabatan, Unit Kerja dan fungsi; NIP opsional. Satu akun boleh beberapa fungsi, tetapi penanggung jawab dan pengguna pada BAST baru wajib orang yang berbeda.
3. Input aset, satu record per unit fisik. Nomor inventaris dan serial unik. Pengguna tidak diisi langsung melalui edit aset.
4. Dari detail aset, buat BAST serah terima: pilih pengguna dan penanggung jawab. Nomor BAST diisi sesuai register resmi, unik dalam aplikasi.
5. Kedua penandatangan login menggunakan akunnya masing-masing dan menyetujui BAST. Setelah keduanya menyetujui, pengguna aktif berubah secara atomik dan riwayat ditambahkan.
6. Untuk pengembalian, pilih jenis Pengembalian dan pengguna aktif. Setelah dua persetujuan, pengguna aktif dikosongkan dan aset tersedia kembali.
7. Pergantian pengguna: pengembalian pengguna lama, lalu serah terima pengguna baru.
8. Unduh PDF, cetak, dan minta dua tanda tangan basah. Persetujuan aplikasi adalah jejak workflow, bukan TTE tersertifikasi.

## BAST

Format mengikuti referensi yang diberikan: kop dengan lambang Subang, judul, nomor, tanggal dalam bahasa Indonesia, identitas pihak, kode/ID/nama/merek/tipe/IMEI/serial/tahun/jumlah/kelengkapan/kondisi, penutup rangkap dua.

| Jenis | Yang menyerahkan | Yang menerima | Mengetahui/menyetujui |
|---|---|---|---|
| Serah terima | Penanggung jawab | Pengguna | — |
| Pengembalian | Pengguna | Penanggung jawab | — |

Dua kolom tanda tangan pada BAST baru ditempatkan sejajar agar contoh BAST tetap satu halaman A4. Nama/jabatan/kelengkapan yang sangat panjang dapat membuat PDF lebih dari satu halaman; blok tanda tangan tidak dipotong di tengah.

- Satu BAST memuat satu unit aset. Untuk beberapa unit, buat BAST terpisah.
- Snapshot identitas dan data aset dibekukan saat BAST dibuat. Perubahan profil/data master tidak menulis ulang BAST lama.
- Status pending diberi tanda DRAFT pada PDF; cancelled diberi tanda DIBATALKAN.
- BAST selesai tidak dapat diedit atau dibatalkan. Sejak v1.6.1, Admin dapat menghapus transaksi selesai terakhir atau rangkaian transaksi terakhir dengan alasan dan konfirmasi; dokumen resmi tetap mengutamakan koreksi administratif dan retensi. Jangan edit database langsung.
- Satu aset hanya boleh memiliki satu BAST pending. Persetujuan dua kali ditolak.
- BAST pending bisa dibatalkan pengelola yang tercantum, penanggung jawab yang tercantum, atau Admin, dengan alasan tercatat.
- Tidak ada upload scan BAST, gambar tanda tangan, ataupun integrasi BSrE pada versi ini. Tanda tangan dokumen dilakukan secara manual setelah cetak.
- `docs/Contoh_BAST_*.pdf` adalah contoh dengan data fiktif, bukan berita acara resmi.

## Hak akses

Admin mengelola akun/Unit Kerja dan melihat semua aset. Pengelola mengelola aset Unit Kerja-nya. Pengguna hanya melihat aset yang sedang ditugaskan dan BAST yang mencantumkan dirinya. Penanggung jawab melihat aset Unit Kerja-nya dan menyetujui BAST yang mencantumkan dirinya. Admin tidak dapat menyetujui atas nama orang lain. Orang yang telah selesai mengembalikan aset tetap dapat membaca BAST miliknya, tetapi tidak lagi melihat detail inventaris aktif tersebut.

Scope Unit Kerja dan fungsi diperiksa pada server. Data internal lintas Unit Kerja, ekspor, cetak massal dan URL ID diperiksa ulang. QR publik hanya memuat ringkasan dengan allowlist eksplisit. Akun nonaktif dikeluarkan dari sesi. Riwayat dan audit tidak memiliki endpoint penghapusan.

## Stiker QR

Di daftar, pilih maksimal 100 aset lalu Cetak stiker. Ukuran CSS adalah 70 × 40 mm, A4 dua kolom (12 kartu per halaman). Pilih skala 100%/Actual size, nonaktifkan header/footer browser. Jangan Fit to page. Uji hasil fisik printer sebelum produksi massal.

QR berisi URL HTTPS permanen `ASETRA_TRACKING_URL` + `/track/{uuid}`. Halaman verifikasi publik tidak memerlukan login; data internal tetap memerlukan autentikasi dan otorisasi. Pencetakan ditolak jika origin tracking belum valid. Lihat panduan deployment v1.9.0 di bawah.

## Captcha

Lokal: `CAPTCHA_DRIVER=math`, tantangan server-side satu kali pakai plus pembatasan percobaan login. Ini proteksi sederhana untuk pengembangan, bukan pengganti captcha anti-bot produksi.

Produksi: buat widget Cloudflare Turnstile lalu isi `.env`:

```dotenv
CAPTCHA_DRIVER=turnstile
TURNSTILE_SITE_KEY=isi_site_key
TURNSTILE_SECRET_KEY=isi_secret_key
TURNSTILE_HOSTNAME=aset.domain-anda.go.id
```

Daftarkan hostname pada widget. Backend memvalidasi token dan hostname, timeout/gagal validasi menolak login. `TURNSTILE_HOSTNAME` tanpa protokol atau path. Secret tidak dikirim ke browser. Perubahan konfigurasi memerlukan `php artisan config:cache` pada produksi.

## Deploy

Web root harus menunjuk folder `public/`. Set `APP_ENV=production`, `APP_DEBUG=false`, URL HTTPS, `SESSION_SECURE_COOKIE=true`, konfigurasi database dan Turnstile. Buat `APP_KEY` sekali pada instalasi awal dan simpan aman; jangan regenerasi ketika update. Direktori storage dan bootstrap/cache harus writable oleh pengguna PHP-FPM; jangan chmod 777. Instal dependensi dengan `composer install --no-dev --optimize-autoloader`, lalu `php artisan migrate --force` dan `php artisan optimize`. Jangan menjalankan `migrate:fresh` pada data nyata.

Backup database dan `.env` melalui mekanisme aman instansi. SQLite telah diuji; lakukan uji staging dan konkurensi pada MySQL sebelum penggunaan multioperator dalam produksi.

## Pengujian

```bash
php artisan test
```

Meliputi alur dua persetujuan/return (tiga untuk BAST lama), snapshot tetap, PDF, akses lintas Unit Kerja, pembatasan pengguna, pending ganda, otorisasi persetujuan/pembatalan, captcha, validasi input, sorting seluruh field aset, halaman dan QR labels. Lihat `docs/VALIDASI.md`.

## Struktur utama

- `app/Services/BastWorkflow.php`: transaksi BAST dan pergantian pengguna.
- `app/Services/Access.php`: pembatasan Unit Kerja dan fungsi.
- `resources/views/basts/pdf.blade.php`: format dokumen.
- `resources/views/assets/labels.blade.php`: kartu inventaris 7 × 4 cm.
- `config/asetra.php`: versi aplikasi, captcha, nama pemerintah.
- `database/migrations`: struktur data, foreign key, unique pending asset.
- `public/images/subang.jpg`: lambang diambil dari PDF referensi pengguna, hanya untuk kop instansi tersebut.

Dependensi `vendor` dan `node_modules` tidak disertakan. Versi terkunci di composer.lock dan package-lock.json. Tidak ada kredensial, database berisi data, atau cache sesi yang dikemas.

## Pembersihan data demo lama

Seeder demo sudah dihapus. DatabaseSeeder hanya menyiapkan Unit Kerja Diskominfo; admin dibuat secara interaktif.

Backup database dan hentikan akses aplikasi, termasuk worker, sebelum pembersihan. Jalankan:

```bash
php artisan asetra:purge-demo
php artisan asetra:purge-demo --apply
php artisan asetra:purge-demo
```

Perintah pertama dan terakhir hanya preview. Opsi `--apply` menghapus permanen record dengan identitas demo lama beserta BAST, riwayat, audit dan sesi database terkait dalam satu transaksi. Admin dan Unit Kerja Diskominfo dipertahankan. Relasi campuran dengan data asli atau identitas ambigu membatalkan pembersihan. Record yang telah diubah hingga identitas utamanya hilang tidak dapat dikenali otomatis; periksa manual. Jangan gunakan `migrate:fresh` pada database berisi data asli.

Tes: `php artisan test --filter=PurgeDemoDataTest`.

## Impor Excel

- **Aset:** tombol **Impor Excel** pada Inventaris. Admin dapat memilih semua Unit Kerja; pengelola hanya Unit Kerja yang menugaskannya sebagai pengelola.
- **Pengguna:** tombol **Impor Excel** pada menu Pengguna (khusus admin).
- **Unit Kerja:** tombol **Impor Excel** pada menu Unit Kerja (khusus admin). Kolom `nama_opd`, `alamat`, `telepon` (opsional, TEXT). ID otomatis. Impor Unit Kerja sebelum pengguna/aset.
- Unduh template `.xlsx` langsung dari halaman impor. Sheet **Data** disiapkan kosong; **Panduan** berisi aturan dan contoh; **Referensi Unit Kerja** mengikuti database dan hak akses akun yang mengunduh.
- Isi mulai baris 2, lalu klik **Validasi & impor**. Maksimal 500 aset atau 100 pengguna/Unit Kerja per file, ukuran maksimal 5 MB.
- Seluruh file harus valid sebelum disimpan. Laporan menampilkan nomor baris Excel, kolom, dan perbaikannya (maksimal 100 pesan per unggahan). File kosong, formula, identitas numerik yang dapat kehilangan digit, dan duplikat ditolak.
- Impor hanya menambah data, tidak memperbarui data lama. Aset masuk sebagai tersedia; penetapan pemegang tetap melalui BAST. Akun hasil impor selalu role User.
- Password pengguna wajib minimal 12 karakter, huruf besar/kecil, angka dan simbol; disimpan sebagai hash. Jangan membagikan file berisi password kepada pihak yang tidak berwenang.
- Dependency baru: `phpoffice/phpspreadsheet`. Setelah menerapkan patch, jalankan `composer install` dan `php artisan optimize:clear`. Tidak ada migrasi baru atau seeder yang perlu dijalankan.
- Panduan pemasangan: [docs/IMPORT_EXCEL.md](docs/IMPORT_EXCEL.md). Tes khusus: `php artisan test --filter=ExcelImportTest`.

## Changelog v1.2.0 — Master Data Management

- Menu Pengguna, Unit Kerja, dan Audit log dipisah. Form tambah/edit berada pada halaman tersendiri; reset password dapat diminta melalui login atau dikirim oleh admin dari menu Pengguna.
- Tabel pengguna dan Unit Kerja memiliki pencarian, sorting kolom dengan allowlist, pagination Prev/Next dan nomor halaman, serta pilihan 10/25/50/100 baris. Unit Kerja menampilkan jumlah pengguna dan aset. Sorting fungsi menggunakan nilai JSON tersimpan; aksi tidak diurutkan.
- Impor Unit Kerja menggunakan template XLSX kosong dan validasi semua baris sebelum transaksi. Nama duplikat (termasuk perbedaan kapital pada nama Unit Kerja umum) ditolak saat validasi; nama Unit Kerja lama tidak ditimpa. Aktivitas dicatat sebagai `opd.imported`.
- Tidak ada migrasi atau dependency baru. Karena tidak menambahkan unique index pada nama Unit Kerja, hindari impor/edit Unit Kerja serentak oleh beberapa admin; validasi aplikasi bukan jaminan uniqueness pada penulisan konkuren.
- Versi aplikasi/footer dan dokumentasi impor diperbarui. Tes `MasterDataManagementTest` mencakup menu, tabel, pagination, sorting, validasi impor, dan hak akses. Jalankan `php artisan test`.
- Patch lokal berbasis commit `311b008580052fbce4688c692bad18554996ab29`; backup file di luar repo, lint PHP, full test suite, rollback jika gagal, dan self-delete hanya setelah sukses. Tidak mengubah database operasional.

## v1.3.0 — Penugasan multi-Unit Kerja dan NIP opsional

- NIP boleh kosong pada form, impor pengguna, dan BAST; PDF menampilkan tanda pisah jika kosong. Jabatan tetap diperlukan untuk BAST.
- Email tetap unik. Unit Kerja utama tetap menggunakan kolom lama; Unit Kerja tambahan memiliki fungsi dan jabatan tersendiri (misalnya Plt. Camat). Tambah/ubah melalui Manajemen pengguna → Edit → Penugasan Unit Kerja tambahan.
- Impor pengguna: kolom `opd_id` dapat berisi `1,2,3` (format TEXT); ID pertama utama. Satu baris per email; semua Unit Kerja dalam baris mendapat fungsi dan jabatan yang sama, lalu sesuaikan jabatan/fungsi melalui edit. Email yang sudah ada tetap ditolak; jangan membuat akun duplikat.
- Scope inventaris dan impor aset mengikuti fungsi pada Unit Kerja pemilik; sejak v1.4.0 fungsi pengguna pada BAST mengikuti Unit Kerja pengguna yang dipilih. Satu orang tetap tidak boleh mengisi dua slot tanda tangan dalam satu BAST. Snapshot BAST lama tetap utuh.
- Penugasan yang masih diperlukan oleh pemegang aset atau BAST pending tidak dapat dicabut. Daftar pengguna menampilkan Unit Kerja tambahan dan pencarian mencakup penugasan; sorting Unit Kerja tetap berdasarkan Unit Kerja utama.
- Setelah backup database dan menghentikan server/worker, jalankan `php artisan migrate` untuk membuat tabel `user_opd_assignments`, lalu `php artisan optimize:clear`. Tidak ada reset atau seeding data. Tes: `php artisan test --filter=MultiOpdAssignmentTest`.

## v1.4.0 — BAST lintas Unit Kerja dan pemilihan stiker

- Unit Kerja pemilik (`assets.opd_id`) tetap; pengguna aset dapat berasal dari Unit Kerja lain. Pengelola dan penanggung jawab wajib dari Unit Kerja pemilik, pengguna wajib aktif dengan fungsi pengguna dan jabatan pada Unit Kerja tujuan. Satu orang tidak boleh mengisi dua slot tanda tangan.
- Pilih Unit Kerja pengguna, lalu pilih akun pengguna pada form BAST. Penugasan Plt. menggunakan jabatan sesuai Unit Kerja tujuan. Serah terima selesai setelah tiga persetujuan. Penerima hanya mendapat hak melihat aset yang dipegang, bukan akses pengelolaan seluruh aset Unit Kerja pemilik.
- Unit Kerja pengguna dibekukan di snapshot `holder_opd`; dokumen lama tetap dapat dibaca, dengan fallback Unit Kerja pemilik untuk BAST lama. Pengembalian wajib memakai pemegang dan Unit Kerja pengguna dari serah terima aktif. Pengalihan ke pengguna baru tetap melalui pengembalian lalu serah terima. Pencabutan penugasan terkait aset aktif atau BAST pending diblokir.
- Tombol Impor Excel dan Tambah aset dikelompokkan. Header tabel memiliki Pilih semua (halaman aktif), status sebagian terpilih, dan penghitung. Pilihan tidak melintasi pagination; gunakan 10/25/50/100 per halaman. Maksimal 100 stiker per request dan otorisasi tetap diperiksa server.
- Bila upgrade dari v1.2.0, migrasikan tabel penugasan multi-Unit Kerja setelah backup. Dari v1.3.0 yang sudah dimigrasikan tidak diperlukan perubahan skema tambahan. Tidak menjalankan seeder atau reset database.
- Tes: `php artisan test --filter=CrossOpdHandoverTest`.

## v1.4.1 — Validasi tanggal BAST

- Tanggal kejadian wajib `YYYY-MM-DD`, tidak melebihi hari ini (timezone aplikasi Asia/Jakarta), dan tidak mendahului tanggal perolehan maupun BAST completed terakhir pada aset yang sama. Tanggal yang sama diizinkan; BAST pending/cancelled tidak menjadi batas kronologi.
- Form menampilkan tanggal perolehan, transaksi selesai terakhir, batas minimum/maksimum tanggal, dan pesan jika tidak ada tanggal yang valid. Kesalahan tanggal dikembalikan sebagai validasi field `occurred_at`, bukan halaman HTTP 422 mentah pada request HTML. Input dan pilihan penandatangan tetap terisi. Request JSON tetap menerima respons validasi 422.
- Batas tanggal diperiksa ulang di dalam transaksi setelah penguncian aset. Tidak ada penghapusan aturan kronologi, perubahan kepemilikan, perubahan snapshot lama, atau migrasi database. Jika tanggal perolehan salah, koreksi berdasarkan bukti pengadaan melalui edit aset, bukan mengubah tanggal semata-mata untuk meloloskan BAST.
- Tes regresi: `php artisan test --filter=CrossOpdHandoverTest`, kemudian `php artisan test`. Patch lokal mem-backup file, lint PHP, menjalankan suite terisolasi, rollback bila gagal, dan self-delete setelah sukses.

## v1.5.1 — BAST dua pihak dan inventaris ringkas

- Dokumen baru: penanggung jawab aset Unit Kerja pemilik menyerahkan kepada pengguna, termasuk lintas Unit Kerja; saat pengembalian arah dibalik. Kedua pihak harus berbeda dan masing-masing menyetujui. Unit Kerja pemilik tetap, penugasan Plt. dan NIP opsional tetap didukung. Pengelola/admin/penanggung jawab Unit Kerja pemilik dapat menyiapkan BAST, tetapi bukan penandatangan otomatis.
- Snapshot baru menyimpan `approval_scheme=two_party` dan `prepared_by`. Kolom lama `manager_id` dipakai sebagai referensi pembuat untuk dokumen baru (bukan slot persetujuan). Dokumen lama tanpa penanda, termasuk pending, tetap memakai tiga pihak; tidak ada konversi/penghapusan riwayat. PDF baru mempunyai dua kolom tanda tangan dan ruang vertikal 24 mm, PDF lama tetap tiga kolom. Persetujuan aplikasi bukan TTE tersertifikasi.
- Inventaris ringkas: ID/serial, nama/merek/tipe, Unit Kerja pemilik, pengguna/status dan kondisi. Informasi lainnya tetap tersedia pada Detail dan ekspor CSV. Tombol Detail membuka dialog dengan halaman detail terotorisasi; tanpa JavaScript tautan membuka halaman biasa. Checkbox stiker tetap berlaku pada halaman aktif.
- Detail menampilkan pemegang aktif, status tersedia/digunakan/arsip, dan riwayat BAST completed berdasarkan tanggal transaksi, nama/jabatan/Unit Kerja snapshot, jenis dan nomor BAST. Admin dan pihak pengelola/penanggung jawab Unit Kerja pemilik dapat melihat riwayat seluruh pemegang; akun pemegang biasa hanya riwayat dirinya. Dokumen tetap diperiksa otorisasinya. Riwayat registrasi/perubahan data tersedia terpisah untuk pihak Unit Kerja pemilik.
- Perbaikan regresi v1.5.1: pesan kesalahan tanggal diperiksa pada session respons POST; GET berikutnya memeriksa nilai lama dan batas tanggal. Teks tombol unduh template dan pagination tidak terpecah newline agar assertion dan label konsisten. Seluruh suite tetap wajib lulus.
- Reset lokal (opsional, terpisah dari pemasangan): backup SQLite sebelum menghapus data. Seluruh lima migration tetap diperlukan; `DatabaseSeeder` hanya membuat Unit Kerja Diskominfo dan masih digunakan untuk bootstrap admin. Setelah reset total, jalankan `php artisan db:seed` dan `php artisan asetra:admin`. Unduh ulang referensi Unit Kerja sebelum impor. Jangan gunakan reset untuk produksi atau database berisi arsip resmi tanpa otorisasi dan backup.
- Validasi tanggal v1.4.1 tetap berlaku. Tidak perlu migrasi, seeder, composer update, atau build Tailwind. CSS/JS tambahan lokal. Pengujian: `php artisan test --filter=TwoPartyBastTest` dan seluruh suite. Patch mem-backup source code, rollback jika gagal, self-delete setelah sukses.

## v1.5.2 — Header checkbox inventaris

- Hapus teks visual “Pilih semua” pada header tabel aset; checkbox, label aksesibilitas, pilihan satu halaman, dan cetak stiker tetap berfungsi. Tidak ada perubahan database.

## v1.5.3 — Riwayat pengguna aset proporsional

- Styling riwayat terpisah dari tabel inventaris; tanggal BAST utuh dalam format DD-MM-YYYY, kolom pengguna dan Unit Kerja lebih luas, transaksi dan nomor BAST tetap tersedia. Pada container sempit, riwayat menjadi kartu vertikal. Berlaku untuk modal dan halaman detail. Pagination serta otorisasi dan snapshot tetap dipertahankan. Tidak ada perubahan database atau rebuild Tailwind.

## v1.5.4 — Standardisasi format PDF BAST

- Referensi format: LeaveApps commit `2a0cbf883988eeddd30aea2b23e5845fc667104e`, `resources/views/pdf/document.blade.php` dan `_permission.blade.php`. A4 portrait, margin atas/kanan/bawah 20 mm, kiri 30 mm, bidang cetak 160 mm. Isi Arial 12 pt dengan line-height 1.15 (LeaveApps memakai Bookman; Arial dipilih sesuai permintaan Asetra). Kop 12/16/9 pt, logo maksimum 18 × 20 mm, garis 3 pt dan 0.85 pt dengan sela 0.6 mm. Judul 12 pt bold underline.
- Identitas dan rincian barang menggunakan seluruh lebar cetak. Ruang tanda tangan 24 mm tetap, termasuk BAST historis tiga pihak. Dokumen panjang boleh lebih dari satu halaman; ukuran isi tidak diperkecil. Skema persetujuan, snapshot, nomor, akses dan data tidak diubah. Preview dan download memakai template yang sama. PDF lama yang telah diunduh tidak ditulis ulang; hasil render ulang akan memakai layout terbaru.
- Arial asli tidak disertakan dalam Git. Patch menyalin font reguler dan bold yang tersedia secara sah di komputer ke `storage/app/private/asetra-fonts/Arial.ttf` dan `Arial-Bold.ttf` (lokasi privat). Untuk deployment, siapkan kedua font secara terpisah sesuai lisensi, dengan izin baca proses PHP. Bila keduanya tidak tersedia, renderer memakai Arial/Helvetica fallback, bukan jaminan Arial asli. Jangan commit atau mendistribusikan font proprietary. Tidak ada dependency atau migrasi baru.
- Jalankan `php artisan test --filter=TwoPartyBastTest` dan seluruh suite. Verifikasi visual dan font PDF hasil render, terutama dokumen dengan Unit Kerja/jabatan panjang. Jika `pdffonts` tersedia, gunakan untuk memeriksa font yang tertanam.

## v1.5.5 — Perbaikan cache font Dompdf

- Menggantikan patch v1.5.4 yang gagal pada instalasi tanpa `storage/fonts`. Direktori font dan cache dibuat dari opsi aktual Dompdf sebelum render, dengan pemeriksaan izin tulis. Direktori `storage/fonts/` dikecualikan dari Git; cache dapat dibuat ulang. Font Arial tetap disiapkan secara lokal dan tidak didistribusikan.
- Tes regresi membuat direktori font dan cache terisolasi yang belum tersedia, memeriksa respons PDF, dan memeriksa file metrics Arial bila font tersedia. Tidak ada migrasi atau reset database.


## v1.6.1 — BAST lifecycle management

- Admin dapat menghapus satu BAST dari detail atau daftar, memilih beberapa BAST (maksimal 100 per operasi), dan menggunakan checkbox header untuk memilih halaman aktif.
- Konfirmasi `HAPUS BAST` dan alasan wajib. BAST selesai hanya dapat dihapus jika merupakan rangkaian terakhir transaksi selesai per aset; pending terkait harus ikut dipilih atau ditutup. Seluruh batch atomik. Pengembalian yang dihapus memulihkan pengguna sebelumnya hanya jika penugasan Unit Kerja dan fungsi masih valid; penyerahan terakhir yang dihapus mengembalikan aset menjadi tersedia. Unit Kerja pemilik tidak berubah.
- Dokumen PDF dibuat dinamis; URL record yang dihapus menjadi 404. PDF yang sudah diunduh tidak ikut terhapus. Audit penciptaan/persetujuan tetap ada; audit `bast.deleted` mencatat identitas dokumen, alasan, aktor, dan perubahan holder.
- Reset total hanya tersedia untuk Admin pada APP_ENV=local dan SQLite; konfirmasi `RESET SEMUA BAST` dan alasan wajib. Reset menghapus BAST dan riwayat pemakaian, mengosongkan holder_id, mempertahankan master aset/Unit Kerja/pengguna, riwayat administrasi, dan audit. ID tidak direset. Backup logis JSON diverifikasi sebelum penghapusan, disimpan privat di `storage/app/private/bast-reset-backups/`. Backup bukan pengganti backup database lengkap dan tidak ada fitur restore otomatis. Lindungi file tersebut sesuai retensi dan PDP.
- Jangan hapus arsip BAST resmi yang masih wajib disimpan. Lakukan backup database lengkap sebelum menghapus data operasional. Reset hanya untuk development; jangan mengubah APP_ENV produksi agar tombol reset muncul.
- Tidak ada migration, seeder, composer update, atau rebuild Tailwind. Jalankan `php artisan test --filter=BastDeletionTest` dan seluruh PHPUnit. Patch instalasi tidak menghapus data BAST.
- Fix v1.6.1: regression test reset lokal menggunakan token CSRF session yang valid. Request tanpa token tetap ditolak 419, non-admin 403, dan konfirmasi salah tetap ditolak. Proteksi aplikasi tidak diubah.

## v1.6.2 — Format surat BAST mengacu pada ST Kec Serangpanjang.docx

- A4 portrait; margin normal kiri/kanan/atas 25 mm, bawah 17.85 mm (pembulatan pengukuran DOCX). Kop floating pada halaman pertama direplikasi melalui `@page :first` dengan margin atas 10.2 mm. Halaman lanjutan menggunakan margin normal 25 mm.
- Bidang cetak 160 mm, kolom logo 25 mm dan teks kop 135 mm, logo proporsional dalam area 22.98 × 26 mm. Kop Arial 16/18.5/12 pt; isi 12 pt dengan line-height 1.08. Garis kop ganda didekati dengan CSS 2.25/0.75 pt; sela 0.45 mm. Jarak kop ke judul 12 mm. Judul normal 12 pt tanpa garis bawah mengikuti referensi Surat Tugas; nomor tetap dari BAST.
- Kop menggunakan snapshot Unit Kerja pemilik. Ruang tanda tangan 24 mm, status, persetujuan, data BAST dan akses tidak berubah; BAST historis tiga pihak tetap tiga pihak. Jika data panjang, dokumen dapat menggunakan halaman tambahan tanpa mengecilkan font. PDF hasil render ulang memakai format baru; PDF lama yang sudah diunduh tidak berubah.
- Font Arial asli tetap memakai instalasi privat v1.5.5, dengan Helvetica fallback bila font tidak tersedia. Tidak ada migrasi, seeder, perubahan database, maupun pemasangan font baru. Regression test memeriksa konfigurasi format serah terima dan pengembalian.

## v1.6.5 — Dompdf font metrics and pagination fix

- Kop tidak lagi memakai tabel fixed; logo 22.98 × 26 mm pada x≈26 mm dan y≈10.2 mm, teks memakai margin kiri 25 mm di dalam bidang cetak. Kop Arial 16/18.5/12 pt, garis ganda 2.25/0.75 pt. Margin normal A4 25/25/17.85/25 mm, margin halaman pertama 10.2 mm.
- Identitas dan 10 rincian barang memakai blok normal-flow dengan label/titik dua pada posisi eksplisit, tanpa tabel atau guide row. Nilai mulai pada x≈59.5 mm (identitas) dan 73.5 mm (barang). Spasi baris 12.96 pt (1.08), isi 12 pt, jarak antarparagraf 0,7 mm, jarak kop ke judul 7,5 mm, blok tanda tangan 24 mm dengan label/nama sejajar.
- `App\Services\BastPdf` mengatur `fontHeightRatio=1.0` hanya pada generator BAST, bukan global. Font dan ruang tanda tangan tidak diperkecil. Controller dan QA memakai renderer yang sama.
- `BastPdfGeometryTest` merender dua fixture lintas Unit Kerja normal dengan Dompdf, memeriksa dimensi kertas, jumlah halaman, posisi logo/kop, kolom nilai, baris barang tanpa tumpang tindih, dan tanda tangan; fixture panjang boleh lebih dari satu halaman. Untuk menyimpan PDF serta laporan koordinat, buat direktori privat dan set `ASETRA_PDF_QA_DIR` ke direktori tersebut saat menjalankan test. Patch menyimpan sampel di direktori backup di luar repo, termasuk hasil render sebelum kegagalan jika ada.
- Tidak mengubah workflow, BAST historis, penghapusan, audit, migration, database, font lokal atau dependency. BAST baru tetap dua pihak; BAST lama tetap skema asal. PDF yang sudah diunduh tidak berubah.

## v1.6.6 — Judul BAST dan lambang Subang

- Judul BAST serah terima dan pengembalian dicetak Arial 12 pt bold; nomor surat tetap normal.
- Kop PDF menggunakan `public/images/subang.png` (PNG asli 461 × 521 px, transparan). `public/images/subang.jpg` diperbarui sebagai kompatibilitas tautan lama dengan latar putih. Ukuran dan koordinat kotak logo tetap.
- Margin A4, fontHeightRatio, blok tanda tangan, geometri dan pengujian satu halaman tidak diubah. Tidak ada perubahan database.

## v1.6.7 — Rincian barang dan checklist kelengkapan

- Footer PDF BAST serah terima/pengembalian hanya memuat versi dan UUID dokumen. Status persetujuan, hak akses dan keterangan workflow pada halaman aplikasi tidak berubah.
- Poin 1–10 menjorok 12,7 mm (satu tab Word); lebar nilai disesuaikan agar tidak keluar margin.
- Kelengkapan dipisahkan menjadi checklist vertikal berdasarkan baris baru, titik koma, atau koma (koma di antara angka tidak dipisah). Kotak kosong untuk pemeriksaan manual, bukan bukti bahwa barang telah diverifikasi. Snapshot asli tidak diubah.
- Arial 12 pt, judul bold, logo, margin, ruang tanda tangan 24 mm dan assertion satu halaman untuk fixture normal dipertahankan. Daftar panjang dapat menghasilkan halaman tambahan.
- Geometry test memeriksa posisi kolom baru dan urutan checklist; hasil PDF sintetis disimpan pada direktori backup patch. Tidak ada migrasi atau perubahan database.

## v1.6.8 — Dua kolom kelengkapan dan paragraf BAST

- Checklist poin 9 menggunakan dua kolom sama lebar (49,4 mm) di area nilai 98,8 mm, urutan kiri–kanan per baris. Item ganjil terakhir tetap di kiri; satu item tampil seperti sebelumnya. Kotak tetap kosong untuk pemeriksaan manual. Parsing dan snapshot asli tidak berubah.
- Paragraf naratif memakai first-line indent 12,7 mm dan spacing After 1,5 pt (bukan line spacing 1,5). Judul, nomor, kop, dan label bukan paragraf naratif. Line-height tetap 12,96 pt.
- A4, Arial 12 pt, margin DOCX, logo, judul bold, indentasi poin 1–10, footer ringkas, serta ruang tanda tangan 24 mm dipertahankan.
- Geometry test tetap mensyaratkan satu halaman untuk fixture normal. Checklist panjang boleh melanjutkan halaman; test memeriksa pasangan kolom, item ganjil, pembungkusan teks dan posisi kondisi setelah checklist.
- Tidak ada migrasi, perubahan data, atau perubahan workflow.

## v1.6.9 — Ketentuan peminjaman BMD pada BAST

- BAST serah terima (`handover`) memuat ketentuan peminjaman yang diberikan pengguna setelah poin 10 identitas barang, sebelum penutup dan tanda tangan. Teks dipertahankan sesuai naskah, termasuk subpoin a–e dan paragraf TGR; frasa tidak diperbolehkan dicetak tebal.
- Ketentuan dimulai pada halaman lanjutan agar dokumen standar dua halaman tetap terbaca dengan Arial 12 pt dan ruang tanda tangan 24 mm. BAST pengembalian tetap satu halaman untuk fixture normal. Dokumen dengan rincian panjang boleh menambah halaman.
- Geometry test memeriksa A4, posisi identitas pada halaman pertama, seluruh klausul dan tanda tangan pada halaman kedua untuk handover standar, serta tidak adanya klausul pada return. Tidak ada perubahan snapshot, workflow, akses, database, atau migration.
- Template PDF dirender dinamis: BAST handover lama yang dicetak ulang juga akan memuat ketentuan baru. PDF yang sudah diunduh tidak berubah. Pertahankan arsip dokumen yang telah disahkan; jangan mengganti dokumen resmi lama tanpa prosedur koreksi yang sesuai.
- Teks menyebut Diskominfo dan komunikasi sandi secara tetap sesuai naskah yang diberikan; pastikan ketentuan cocok untuk BAST dari Unit Kerja/aset lain sebelum digunakan.

## v1.6.10 — Penyederhanaan redaksi PDF BAST

- Hapus paragraf tambahan Unit Kerja pemilik barang dan Unit Kerja pengguna barang dari PDF serah terima maupun pengembalian lintas Unit Kerja.
- Kop, identitas pihak, rincian aset, checklist, ketentuan peminjaman dan tanda tangan dipertahankan. Snapshot Unit Kerja, tampilan detail, riwayat, hak akses dan workflow tidak berubah.
- Geometry test sebelumnya dipertahankan; tambah regression test bahwa kedua jenis PDF tidak lagi memuat paragraf Unit Kerja tersebut. Tidak ada migration atau perubahan data.

## v1.6.11 — Penyederhanaan label tanda tangan BAST

- Hapus label peran di bawah Yang Menerima dan Yang Menyerahkan pada kedua jenis PDF. Nama, NIP, posisi pihak, dan jarak tanda tangan 24 mm dipertahankan.
- Untuk BAST lama tiga pihak, kolom Mengetahui/Menyetujui tetap ada tanpa label peran tambahan. Skema persetujuan dan snapshot tidak berubah.
- Perbarui regression test untuk memastikan label hilang serta posisi penerima dan penyerah tetap benar. Geometry test dua halaman penyerahan dan satu halaman pengembalian normal tetap dipertahankan. Tidak ada migration atau perubahan data.

## v1.6.12 — Tag input kelengkapan aset

- Form tambah/edit aset menampilkan setiap kelengkapan sebagai chip dengan tombol hapus. Enter/Tambah menambahkan item; paste daftar mendukung koma, titik koma dan baris baru, termasuk koma desimal.
- Draft yang belum ditambahkan disimpan saat submit. Batas tetap 1.500 karakter; pesan validasi tampil tanpa membuang draft. Tanpa JavaScript textarea asli tetap berfungsi.
- Penyimpanan tetap string: nilai lama tidak ditulis ulang jika daftar tidak diubah, perubahan diserialisasi dengan baris baru. Excel, snapshot, checklist PDF, hak akses, dan database tidak berubah.
- Tambah regression test form, penyimpanan, penghapusan seluruh item, dan batas panjang.

## v1.6.13 — Enter-only tag input kelengkapan

- Tombol Tambah dihapus. Ketik atau paste daftar lalu tekan Enter untuk membuat tag, tanpa submit form.
- Paste daftar tetap mendukung koma, titik koma dan baris baru; tag baru dibuat setelah Enter. Draft yang belum dikonfirmasi tetap ikut disimpan pada submit yang disengaja.
- Tombol hapus per item, nilai lama, validasi 1.500 karakter, fallback textarea, Excel, snapshot dan PDF BAST dipertahankan.

## v1.7.0 — Asset Lifecycle & Disposal Management

- Default inventaris dan nilai perolehan menampilkan aset aktif; filter lifecycle membuka arsip, koreksi terhapus, usulan, dimusnahkan, dan penghapusan administratif. CSV mengikuti filter, dengan kolom lifecycle_state baru; template impor Excel tetap sama.
- Pengelola dalam Unit Kerja pemilik atau admin dapat mengarsipkan, mengaktifkan kembali, dan melakukan soft delete hanya untuk kesalahan pencatatan tanpa riwayat BAST/usulan BMD. Restore menuju arsip. Admin saja dapat menghapus permanen setelah soft delete, dengan konfirmasi dan tombstone audit beserta riwayat administrasi. BAST yang pernah tercatat (termasuk kemudian dihapus/reset) memblokir penghapusan data. Jika audit reset BAST lama ditemukan, semua aset lama ditandai konservatif pernah memiliki BAST.
- Usulan pemusnahan fisik dan penghapusan administratif adalah proses berbeda. Pengelola/admin mengusulkan; penanggung jawab Unit Kerja pemilik/admin lain memverifikasi; admin berbeda dari pengusul mencatat finalisasi berdasarkan persetujuan dan BA yang sah. Pemusnahan tetap menyimpan aset dan dapat dilanjutkan dengan penghapusan administratif. Verifikasi akun bukan kewenangan hukum untuk menyetujui pemusnahan BMD.
- Finalisasi wajib PDF gabungan persetujuan dan BA, nomor dokumen, tanggal, metode, petugas, kondisi, alasan; foto JPG/PNG wajib untuk pemusnahan. Batas 2 MB per file, disimpan base64 privat di DB secara transaksional, hash SHA-256 diverifikasi saat unduh; akses sesuai Unit Kerja dan peran. Simpan backup DB terenkripsi, batasi akses DB, sesuaikan PHP upload_max_filesize/post_max_size dan ukuran paket DB. Tidak ada pemindaian antivirus bawaan; lakukan pemeriksaan dokumen di lingkungan kerja.
- Aset nonaktif tidak dapat diedit atau dibuatkan/disetujui BAST; penghapusan/reset BAST dilindungi pada aset nonaktif. QR tetap mengarah ke verifikasi publik berstatus tidak aktif kecuali data salah yang benar-benar dihapus permanen; detail internal tetap berotorisasi. Tidak ada bulk delete/pemusnahan.
- Migration additive: backup DB terlebih dahulu, jalankan `php artisan migrate` setelah source patch lulus pengujian, sebelum menggunakan aplikasi. Jangan gunakan migrate:fresh. Migration down menolak penghapusan skema bila ada riwayat lifecycle operasional; pemulihan harus melalui backup terverifikasi. Lifecycle management bukan pengganti prosedur BMD resmi.

## v1.7.1 — Arsip BAST Bertanda Tangan & Laporan Transaksi

- Menu Serah Terima (/basts, URL lama tetap kompatibel) dan Pengembalian (/pengembalian) memiliki daftar, filter tanggal kejadian, status persetujuan, status arsip, ringkasan, tren transaksi selesai 12 bulan, dan CSV masing-masing. Semua menggunakan scope akses BAST; statistik tidak mencampur kedua jenis. CSV mengikuti filter, bukan pagination.
- Arsip PDF TTE atau scan tanda tangan basah baru dapat diunggah setelah status completed dan seluruh slot persetujuan (termasuk tiga pihak legacy) benar-benar tercatat. Admin, pengelola Unit Kerja pemilik snapshot, atau penandatangan aktif dapat mengunggah. Satu foto JPG/PNG opsional dapat ditambahkan bersama PDF atau sesudahnya. File asli tidak dikonversi, disimpan privat di database (base64, maksimal 2 MB per file), hash SHA-256 diperiksa saat unduh. Unduh memerlukan akses ke BAST yang bersangkutan, dengan attachment/no-store/nosniff.
- Tidak ada validasi kriptografis TTE, pencocokan otomatis isi/nomor dokumen, atau pemindaian antivirus. Pengunggah wajib memastikan dokumen benar dan lengkap. Arsip bersifat immutable melalui UI: tidak ada overwrite/delete; koreksi arsip memerlukan prosedur terkontrol yang belum disediakan. Upload tidak mengubah workflow, holder, atau snapshot BAST. PDF sistem tetap terpisah dan bukan PDF yang telah ditandatangani.
- BAST dengan arsip dilindungi dari delete/bulk/reset/purge demo. Simpan backup DB aman; sesuaikan upload_max_filesize, post_max_size dan kapasitas DB. Migration additive `2026_12_02_000002_create_bast_evidence` diperlukan sebelum aplikasi digunakan; rollback skema menolak jika arsip sudah ada. Jangan menggunakan migrate:fresh.

## v1.8.3 — Dark Enterprise UI / Blade and whitespace regression fix

- Replacement installer for v1.7.1 after failed v1.8.0/v1.8.1/v1.8.2 installations. Normalize all prose clause presence and absence assertions, including the line-wrapped TGR clause. Preserve PDF source and all rendering/geometry checks; normalize whitespace only for formatting-sensitive CSS and BMD clause assertions in existing tests. Render the paginator range as a single escaped expression. Use block-form PHP consistently in the shared transaction chart, with regression coverage for compiled Blade PHP syntax and single/dual-series rendering.

- UI dark default follows the approved standalone preview: midnight navy (#10141f), indigo (#818cf8), compact sidebar and header, semantic status pills, mobile navigation, tables, pagination, forms, dialogs, upload controls, and tag input. Uses existing Blade/Tailwind 3.4.17 and a scoped local CSS stylesheet. No CDN, npm rebuild or database migration is required for this release.
- Dashboard KPI and donut use real scoped operational asset data; a 12-month bar chart counts completed handover/return transactions by occurred_at with the existing BastReport access scope. Both transaction pages preserve period/status/document filters, add grouped number/asset/Unit Kerja search, display actual monthly bars and archive donut, and export the same filtered data. The dashboard overview itself is not restricted by the table filters, just by authorization.
- Two-column login: official existing Kabupaten Subang crest, local abstract inventory/QR/network SVG background, right-side login. Both math CAPTCHA and existing Cloudflare Turnstile (dark theme) remain functional, with original authentication endpoint and CSRF fields. At mobile widths the columns stack. No external photography or new font is bundled.
- The standalone asset-detail iframe opts into the same dark CSS; the generated BAST PDF and printable QR label Blade templates are not changed. The displayed version footer follows config(asetra.version). RBAC, workflow, signed-document bytes, asset lifecycle, and Excel import format are preserved.
- Run vendor/bin/phpunit with the committed phpunit.xml; new DarkUiTest covers login markup/CAPTCHA, data scoping, chart metrics, transaction search and CSV. Use the existing database (the prior v1.7.0/v1.7.1 migrations must already have been applied).
## v1.8.7 — Kartu inventaris resmi 7 × 4 cm

- Desain cetak stiker diubah menjadi kartu inventaris bergaya BAST ukuran tetap 70 × 40 mm (7 × 4 cm), dengan gaya kop surat seperti BAST: lambang Subang, teks Pemerintah Kabupaten Subang dan Unit Kerja pemilik sesuai data aset, lalu satu garis pemisah (single line).
- Setelah kop ditambahkan judul tengah: "KARTU INVENTARIS BARANG MILIK DAERAH".
- Isi identitas dibatasi pada elemen inti yang proporsional dan mudah dibaca: Kode, Nama, Type, SN, dan Tahun (empat digit). Titik dua dibuat sejajar memakai tiga kolom eksplisit agar rapi.
- QR tracking tetap dipertahankan pada sisi kanan agar identitas fisik dan pelacakan sistem tetap menyatu.
- Format halaman A4 memakai dua kolom × enam baris (12 kartu per halaman). JavaScript lokal memeriksa overflow sebelum mengizinkan cetak.
- Caption tombol "Hapus terpilih" dan "Unduh template Excel" dipaksa dalam satu ekspresi Blade agar tidak pecah oleh formatter dan tetap lolos pengujian regresi.

- Perlindungan formatter v1.8.5 tetap berlaku; PHP dan Blade dikecualikan dari Prettier. Pengaturan VS Code yang sudah ada tidak ditimpa. ID inventaris dicetak di bawah QR, berbeda dari kode barang; v1.9.0 mengganti origin QR ke konfigurasi permanen.

## v1.9.0 — Permanent QR origin / public asset verification

- Configure one **permanent HTTPS hostname controlled by the institution**, e.g. `https://qr-aset.example.com` (example only, replace with a real DNS/TLS hostname). Set `ASETRA_TRACKING_URL` in each environment that prints labels (including localhost); `APP_URL` remains the actual application URL. No path, query, fragment, credentials, IP address, custom port or local hostname is accepted. A trailing slash is normalized. No third-party QR service, redirect provider, external network call, or secret is required.
- The same UUID produces the same QR URL regardless of request host or `APP_URL`. The UI refuses to generate printable labels when the permanent origin is missing/invalid. Configuration validation checks syntax, not DNS/TLS reachability. Do not print until scanning a sample from a phone against production succeeds. Keep the host short enough for QR readability.
- **Deployment:** point permanent DNS hostname to the production service, install a valid TLS certificate, and serve the application at the origin root (with `/track/{uuid}` and `/images/subang.png` accessible). Alternatively keep the permanent host online and configure a temporary HTTP 302/307 redirect of `/track/{uuid}` to the same path on the actual production application. Preserve the UUID path exactly, use a fixed administrator-configured destination (never a user-supplied target), and do not cache the redirect. At each migration keep the QR hostname reachable, update DNS/reverse proxy/redirect, retain HTTPS and preserve all asset UUIDs when moving the database. Keep `ASETRA_TRACKING_URL` unchanged. Set `APP_DEBUG=false` on public production. Apply `php artisan config:clear` (or rebuild config cache according to deployment procedure). Rate limit forwarded clients correctly at a trusted reverse proxy; avoid trusting arbitrary forwarded headers.
- Legacy QR with an old reachable hostname can continue working if that hostname still serves or redirects `/track/{uuid}`. Previously printed `localhost`/private-IP QR cannot be rewritten by an application update; reprint once, or manually extract its UUID and open the corresponding permanent URL. A lost/uncontrolled hostname cannot be rescued by code. Moving the application without moving/preserving the database UUIDs does not preserve tracking.
- Public `/track/{uuid}` is read-only, 60 requests/minute per Laravel throttle identity, returns limited fields only: name, inventory ID, goods code, brand, type, full serial number and IMEI, acquisition year, owning Unit Kerja, active/nonactive registration status, and current Unit Kerja location/map when enabled for an operational asset. No price, internal room/location, user identity (including NIP and position), history or BAST. Unknown/invalid UUID returns a generic 404. UUIDs are identifiers, not secrets or authentication credentials. Do not include confidential information in the publicly displayed master-data fields. Confirm publication approval/data classification before exposing the service. Noindex and no-store headers are defense in depth, not access control; anyone who has the URL can read the public data. Public verification confirms a registry record, not physical authenticity or proof of ownership. Private detail, exports, label printing, lifecycle, BAST and mutations retain their original access checks.
- No schema migration, UUID regeneration, DB reset or change to the 70 x 40 mm label geometry. New unit/feature cases cover host independence, invalid origin, public/private boundary, nonactive/missing records, rate limiting and legacy regression semantics. Full PHPUnit remains mandatory.

## v1.9.1 — Terminologi Unit Kerja

- Istilah OPD pada antarmuka, validasi, verifikasi QR publik, laporan BAST, dan panduan impor ditampilkan sebagai Unit Kerja. Nama resmi unit yang sudah tersimpan tidak diubah.
- Sheet referensi Excel kini bernama Referensi Unit Kerja; sheet Data beserta header teknis `opd_id` dan `nama_opd` tetap kompatibel dengan template lama. Header teknis ekspor inventaris, model, route, audit event, dan relasi database tidak berubah.
- QR permanen, UUID, otorisasi, ukuran stiker, template PDF BAST, dan arsip dokumen tetap utuh. Tidak ada migrasi database.

## v1.9.2 — Login mobile ringkas

- Pada lebar layar maksimal 900 px, identitas Pemkab Subang menjadi header ringkas, dilanjutkan pesan Selamat datang di, nama Asetra, dan form login. Slogan, deskripsi panjang, dan label Akses sistem disembunyikan pada mobile.
- Desktop dua kolom, satu form login, CSRF, pesan validasi, math CAPTCHA dan Cloudflare Turnstile tetap menggunakan implementasi asli. Tidak ada perubahan database atau autentikasi.

## v1.10.0 — Reset kata sandi melalui email

- Lupa kata sandi pada halaman login dan aksi Kirim link reset pada daftar/edit Pengguna (admin saja, akun aktif). Pengiriman tidak mengubah password sampai reset berhasil. Link 30 menit, satu kali pakai, jeda per akun 60 detik, pembatasan request per IP/akun. Link baru membatalkan token sebelumnya; token di-hash oleh Laravel.
- Gunakan APP_URL yang benar dan SMTP yang dapat mengirim ke alamat pengguna. Production wajib HTTPS, SESSION_DRIVER=database, dan mailer transport pengiriman langsung (SMTP/sendmail/SES/Postmark/Resend/Mailgun, bukan log/array/failover). Uji delivery dan konfigurasi SPF/DKIM/DMARC dengan admin email. Jangan menyimpan link reset di audit/log aplikasi; redaksi path /reset-password/* pada access log reverse proxy. Response generik tidak menjamin timing SMTP seragam.
- Lokal: MAIL_MAILER=log dapat digunakan pada lingkungan privat dengan akun uji; link muncul pada log (rahasia, jangan bagikan). Gunakan APP_URL=http://localhost:8000. Production jangan gunakan log mailer.
- Kebijakan baru: minimal 12 karakter, huruf besar/kecil, angka, simbol, maksimal 72 byte (batas bcrypt). Akun lama masih dapat login; password baru wajib memenuhi aturan. Impor Excel lama tanpa simbol pada password akan ditolak. Reset dan perubahan password membatalkan token, memutar remember_token dan mencabut sesi database. Setelah deploy dengan driver sesi selain database, bersihkan sesi lama sebelum fitur digunakan.
- Tabel password_reset_tokens dan sessions sudah tersedia di migration awal. Tidak ada migration baru atau perubahan .env aktual.

## v1.10.1 — Email reset kata sandi custom

- Notifikasi ResetPasswordLink menggunakan template HTML berbasis tabel dan inline CSS serta versi plain text, dengan identitas Pemkab Subang, Asetra dan Diskominfo. Berlaku untuk reset mandiri dan reset yang dikirim admin. Logo Subang yang sudah tersedia disematkan sebagai inline CID, tanpa permintaan gambar ke server eksternal. Identitas tetap terbaca bila email client menyembunyikan gambar.
- Link tombol dan URL cadangan memakai nilai URL reset yang sama dari PasswordResetService. Masa berlaku mengikuti konfigurasi broker. Tidak ada perubahan token, otorisasi, validasi kata sandi, session, data, konfigurasi SMTP atau .env.
- PasswordResetEmailTest memakai mailer array tanpa SMTP untuk memeriksa HTML, plain text, URL, penerima dan MIME logo. Pengujian tampilan pada Gmail, Outlook dan webmail tetap diperlukan sebelum produksi.

## v1.10.2 — Asset Detail Status Refinement

- Header detail aset (halaman penuh dan iframe modal) menggunakan grup judul dan badge terpisah dengan alignment tengah, gap desktop 16 px, badge 12 px, padding 5 × 10 px, radius 6 px. Pada viewport maksimal 640 px, badge berada di baris berikutnya dengan jarak vertikal 10 px dan sejajar teks nama aset. Nama panjang, status panjang, serta tombol aksi dapat membungkus secara responsif.
- CSS dibatasi ke header detail, bukan tabel inventaris. Partial assets.status, kondisi tombol aksi, QR, riwayat, lifecycle, RBAC, dan data tidak berubah.
- AssetDetailStatusTest memeriksa markup pada detail penuh dan modal untuk status aktif tersedia/digunakan dan semua status lifecycle, termasuk arsip yang masih dipegang pengguna; tidak memerlukan migration baru atau rebuild frontend.
