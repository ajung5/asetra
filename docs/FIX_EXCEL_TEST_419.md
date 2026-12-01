# Perbaikan HTTP 419 pada ExcelImportTest

## Temuan

Log pengguna menunjukkan 12 tes gagal dan 2 lulus. Request POST mendapat 419 sebelum controller impor dijalankan; akibatnya import_report tidak ada dan pemeriksaan berikutnya memunculkan null atau TypeError array_column.

Hasil yang sama berhasil direproduksi dengan APP_ENV=local diwariskan dari terminal. phpunit.xml sebelumnya tidak memakai force=true, sehingga nilai lingkungan yang sudah ada dapat mengalahkan APP_ENV=testing. Laravel melewati validasi CSRF dalam unit test hanya ketika mengenali lingkungan testing. Cache konfigurasi aplikasi juga dapat memuat kembali pengaturan lokal/produksi.

Log saja tidak membuktikan konfigurasi terminal pengguna; patch mengatasi kedua sumber kontaminasi tersebut, bukan menonaktifkan CSRF aplikasi.

## Perubahan

- phpunit.xml memaksa environment pengujian dan menjalankan tests/bootstrap.php.
- Bootstrap menyelaraskan variabel PHPUnit dengan $_SERVER/$_ENV, serta mengisolasi path cache konfigurasi dan route setiap proses. Cache aplikasi tidak dibaca, dihapus atau ditimpa.
- Tests/TestCase.php menghentikan tes sebelum RefreshDatabase apabila environment bukan testing atau database bukan SQLite :memory:.
- Helper upload pada ExcelImportTest memeriksa HTTP 302 terlebih dahulu. Kesalahan HTTP tidak lagi tersamarkan oleh assertion nilai 0 atau error lanjutan karena laporan kosong.
- TestEnvironmentTest memverifikasi konfigurasi test dan memastikan CSRF tetap menolak POST tanpa token di luar testing; POST dengan token yang sesuai tetap diterima.
- Tidak mengubah controller/service impor, middleware aplikasi, .env, dependency, atau database pengguna.

## Pemasangan

Gunakan setelah patch impor Excel. Letakkan file sejajar artisan:

```sh
python3 patch_asetra_excel_test_419.py
php artisan test --filter=ExcelImportTest
php artisan test
```

Tidak perlu composer update, migrasi, seeder, atau mengubah APP_ENV pada .env aplikasi. Installer membuat backup dan menolak file lokal yang berbeda dari baseline. Jangan commit folder .asetra-patch-backups.

Alternatif menjalankan PHPUnit langsung (misalnya pengaturan shell mengganggu bootstrap perintah Artisan):

```sh
php vendor/bin/phpunit -c phpunit.xml --filter=ExcelImportTest
```

Patch tidak mengatasi error 419 browser akibat sesi kedaluwarsa; lampiran yang diperiksa adalah hasil pengujian otomatis.

## Verifikasi

Diuji pada PHP 8.4.27, Laravel 13.44.1, PHPUnit 11.5.58 dan SQLite. Sebelum perbaikan, APP_ENV=local menghasilkan 12 gagal / 2 lulus seperti log pengguna. Setelah perbaikan, diuji pula dengan APP_ENV=production, database/session/cache dari lingkungan luar, cache config aplikasi yang sudah ada, serta route cache yang tidak boleh dimuat. Database sentinel dan file cache tetap identik. Suite gabungan mencakup patch BAST, ikon/preview dan impor Excel. PHP 8.5.10 di mesin pengguna belum diuji langsung.
