# Validasi Asetra 1.0.0

Lingkungan pengujian: PHP 8.4.28, Laravel 13.44.1, SQLite, dompdf 3.1.6, Tailwind 3.4.17.

- Instalasi dependensi dari Composer dan npm berhasil.
- Migrasi dan seeder berhasil pada database SQLite baru.
- Kompilasi Blade serta build Tailwind berhasil.
- Feature tests mencakup pembatasan OPD, CRUD aset, riwayat, BAST serah terima/pengembalian, persetujuan terpisah, pending ganda, snapshot, captcha, QR labels dan sorting seluruh kolom aset.
- Dua contoh PDF dirender dan diperiksa secara visual. Contoh serah terima dan pengembalian masing-masing satu halaman A4 dengan tiga kolom tanda tangan.
- Belum menguji Turnstile dengan key/domain produksi, hasil cetak printer fisik, TTE, dan beban/konkurensi MySQL. TTE bukan fitur versi ini.
- Pengujian HTML dilakukan melalui response server dan kompilasi Blade; belum dilakukan pengujian visual browser menyeluruh untuk versi Laravel ini.

Hasil akhir: 8 tests passed, 79 assertions (SQLite).
