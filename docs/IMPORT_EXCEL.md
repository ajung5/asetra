# Asetra v1.3.0 — Impor aset, pengguna dan Unit Kerja dari Excel

Dasar patch: commit 3bed583a291e6f2c2b37d333536a9a901077f22d (main), diperiksa 1 Desember 2026.

## Pemasangan

Letakkan `patch_asetra_excel_import.py` di root project, sejajar `artisan`.

```sh
python3 patch_asetra_excel_import.py
composer install
php artisan optimize:clear
php artisan test --filter=ExcelImportTest
```

Dependency dan lock file disertakan; jangan menjalankan composer update. PHP memerlukan ekstensi dom, fileinfo, gd, iconv, mbstring, SimpleXML, xml, xmlreader, xmlwriter, dan zip selain kebutuhan Laravel yang sudah ada. Composer akan memeriksa kebutuhan ekstensi.

Patch hanya membawa file baru/berubah. File lama diperiksa hash-nya dan dibackup. Jika file berbeda dari baseline, patch berhenti sebelum menulis. Tidak menjalankan migrasi, seeder, reset database, atau perubahan akun secara otomatis. Folder `.asetra-patch-backups` jangan di-commit. CSS hasil build sudah disertakan.

Patch ini tidak mengubah BastWorkflow, formulir BAST, atau tes pengajuan BAST dari patch sebelumnya. Perbaikan pengajuan BAST sebelumnya belum ada di commit dasar ini, sehingga tetap pasang patch tersebut jika belum diterapkan.

## Penggunaan

1. Siapkan Unit Kerja melalui menu Unit Kerja → Tambah Unit Kerja atau Impor Excel.
2. Untuk pengguna, buka Pengguna → Impor Excel. Untuk Unit Kerja, buka Unit Kerja → Impor Excel. Untuk aset, buka Inventaris → Impor Excel.
3. Unduh template dari sistem, agar ID Unit Kerja pada Referensi Unit Kerja sesuai database Anda.
4. Isi sheet Data mulai baris 2. Jangan hapus, menambah, atau mengganti nama header/sheet. Kolom boleh diurutkan ulang. Contoh hanya ditaruh di Panduan agar tidak ikut tersimpan.
5. Unggah `.xlsx` dan klik Validasi & impor.
6. Jika gagal, baca baris dan kolom pada laporan; perbaiki file lalu unggah ulang. Tidak ada baris yang disimpan saat ada kesalahan.

| Jenis | Akses | Batas baris | Hasil |
| --- | --- | --- | --- |
| Aset | Admin / pengelola Unit Kerja terkait | 500 | Aset tersedia, UUID otomatis, riwayat registered, audit impor |
| Pengguna | Admin | 100 | Role user, fungsi sesuai file, password di-hash, audit impor |
| Unit Kerja | Admin | 100 | ID otomatis, nama, alamat, telepon/faks, audit impor |

Batas ukuran file 5 MB. File lama `.xls` dan CSV tidak diterima; simpan sebagai `.xlsx`. Untuk batch lebih besar, pecah menjadi beberapa file. Batas PHP `upload_max_filesize` dan `post_max_size` server harus mencukupi bila ingin mengunggah sampai 5 MB.

Kolom fungsi pengguna menerima `pengelola`, `pengguna`, `penanggung_jawab`; beberapa fungsi dipisahkan koma. `aktif` wajib 1 atau 0. NIP opsional, jabatan wajib agar akun siap menjadi penandatangan BAST. Tidak dapat mengimpor role admin.

ID inventaris, kode barang, serial, IMEI, dan NIP (jika diisi) harus TEXT. Mengubah format sel ke Text setelah Excel membulatkan NIP tidak memulihkan digit yang hilang: isi ulang dari sumber asli. Harga berupa angka tanpa Rp/titik ribuan; desimal maksimal 2 digit. Tanggal menerima tanggal Excel (kalender 1900/1904) atau teks YYYY-MM-DD.

Impor hanya menambah data. Duplikat ID inventaris, serial atau email dalam file maupun database ditolak tanpa menimpa data. Gunakan form edit untuk koreksi data lama. Pengembalian/perpindahan pemegang aset tetap melalui BAST.

## Perilaku teknis

- Backend memeriksa otorisasi pada halaman, unduhan template, dan upload; referensi Unit Kerja dibatasi server.
- Reader khusus Xlsx, hanya sheet Data. Formula tidak dievaluasi dan ditolak. Arsip dibatasi jumlah entri dan ukuran hasil dekompresi; makro, embedded files, dan external links ditolak.
- Semua baris divalidasi sebelum satu transaksi database; kegagalan penyimpanan membatalkan seluruh perubahan aset/pengguna, riwayat, dan audit.
- Unggahan sementara tidak disalin ke penyimpanan aplikasi. Session hanya menyimpan ringkasan serta pesan kesalahan, bukan isi baris atau password. Setelah respons, unggahan sementara dikelola/dibersihkan PHP.
- Permintaan impor dibatasi 10 per menit per akun. Password tidak dicatat di audit.
- Template dibuat oleh aplikasi Laravel menggunakan PhpSpreadsheet, sehingga daftar Unit Kerja selalu sesuai dengan lingkungan pengguna.

## Verifikasi

Pengujian dijalankan dengan PHP 8.4.27, Laravel 13.44.1, PhpSpreadsheet 5.12.0 dan SQLite. PHP 8.5.10/MySQL pada mesin pengguna belum diuji langsung. Suite mencakup otorisasi, template, keberhasilan impor, presisi identitas, password, duplikat, error per baris, kalender Excel, format salah, batas ukuran/baris, serta rollback transaksi.

## Tambahan v1.2.0

Template Unit Kerja: `nama_opd` (wajib, maks 150), `alamat` (wajib, maks 400), `telepon` (opsional, maks 100, format TEXT). Nama Unit Kerja yang sama ditolak tanpa menimpa data, termasuk duplikat dalam file. Lakukan impor Unit Kerja terlebih dahulu, kemudian unduh ulang template pengguna/aset untuk memperoleh ID terbaru. Jangan jalankan beberapa impor/edit Unit Kerja secara bersamaan karena database lama tidak mempunyai unique index nama Unit Kerja. Tidak diperlukan migrasi atau dependency baru. Validasi patch lokal: `php artisan test --filter=MasterDataManagementTest`, kemudian full suite.

## Pembaruan v1.3.0

NIP pengguna opsional; jika diisi, tetap TEXT. Kolom `opd_id` pada template pengguna menerima satu ID atau daftar ID unik dipisahkan koma (contoh `1,2,3`), dengan ID pertama sebagai Unit Kerja utama. Gunakan TEXT dan ID dari Referensi Unit Kerja. Satu baris per email. Fungsi dan jabatan diterapkan ke seluruh Unit Kerja saat impor; atur jabatan/fungsi Plt. yang berbeda melalui edit akun. Impor tidak mengubah akun yang sudah terdaftar. ID Unit Kerja pada template aset tetap satu ID numerik.
