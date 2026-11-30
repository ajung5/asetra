# Dummy inventory

Seeder opsional untuk pengujian lokal. Tidak membuat atau mengubah admin, tidak dipanggil oleh `DatabaseSeeder`, dan ditolak di luar `APP_ENV=local/testing`.

## Jalankan

Pada checkout yang sudah diinstal (`composer install`, `.env`, APP_KEY, koneksi database sudah siap):

```bash
php artisan migrate --seed
php artisan db:seed --class=DemoInventorySeeder
```

Jangan gunakan `migrate:fresh` pada database yang berisi data penting. Seeder menambahkan data dalam satu transaksi dan dapat dijalankan ulang: data yang sudah dibuat tidak direset, password tidak diganti, BAST dan riwayat tidak digandakan. Benturan ID/email dengan data lain membuat transaksi dibatalkan, bukan menimpa data tersebut. Jalankan seeder satu proses pada satu waktu.

## Jumlah

| OPD | Slug | Pengguna | Pengelola | Penanggung jawab | Aset | BAST |
|---|---|---:|---:|---:|---:|---:|
| Dinas Komunikasi dan Informatika | diskominfo | 6 | 3 | 3 | 10 | 10 |
| Badan Pendapatan Daerah (Demo) | bapenda | 6 | 3 | 3 | 10 | 10 |
| Badan Penanggulangan Bencana Daerah (Demo) | bpbd | 6 | 3 | 3 | 10 | 10 |
| **Total** | | **18** | **9** | **9** | **30** | **30** |

Total 36 akun non-admin. Diskominfo bawaan dipakai ulang; kop, alamat, dan telepon yang sudah ada tidak diubah. OPD lain yang sudah ada tidak dihapus, sehingga total database dapat melebihi tiga jika sebelumnya berisi OPD lain.

## Login dummy

Password awal seluruh akun dummy: `AsetraDemo!2026`.

| Fungsi | Pola email per OPD |
|---|---|
| Pengguna | `pengguna01.{slug}@asetra.example.test` sampai `pengguna06.{slug}@asetra.example.test` |
| Pengelola | `pengelola01.{slug}@asetra.example.test` sampai `pengelola03.{slug}@asetra.example.test` |
| Penanggung jawab | `penanggungjawab01.{slug}@asetra.example.test` sampai `penanggungjawab03.{slug}@asetra.example.test` |

Contoh: `pengguna01.diskominfo@asetra.example.test`, `pengelola02.bapenda@asetra.example.test`, `penanggungjawab03.bpbd@asetra.example.test`. Semua akun ber-role `user` dengan satu fungsi masing-masing. Email `.test`, NIP `DUMMY-*`, kode barang, nominal, identitas dan alamat contoh bukan data pegawai/pengadaan resmi. Akun ini hanya untuk database pengujian; jangan gunakan password demo pada deployment nyata.

## Aset dan BAST

Masing-masing OPD memiliki laptop, PC, printer, monitor, handy talky, router, switch, UPS, proyektor, dan kursi. ID menggunakan `DEMO-{SLUG}-001` sampai `010`; serial dan UUID unik.

Satu aset mendapatkan satu BAST serah terima `completed` dengan tiga persetujuan simulasi dari akun dummy yang berbeda dan berada di OPD yang sama. Seeder menggunakan `BastWorkflow` agar snapshot, pergantian pengguna, audit dan riwayat mengikuti aturan aplikasi. Seluruh 30 aset langsung berstatus digunakan. Keenam pengguna di setiap OPD mendapat aset (4 pengguna memegang 2 aset, 2 pengguna memegang 1 aset).

Tanggal perolehan: 1 Januari tahun sebelum seeder pertama dijalankan. Tanggal BAST: 1 Februari tahun tersebut. Waktu pembuatan/persetujuan mencatat waktu seeding; nomor dokumen diawali `DEMO/BAST/` untuk membedakannya dari dokumen resmi. Pada pengulangan, tanggal dan snapshot lama tetap dipertahankan.

BAST pengembalian tidak dibuat otomatis agar tepat 30 BAST. Untuk mencoba pengembalian, login pengelola, buka aset, buat BAST Pengembalian, lalu setujui menggunakan ketiga akun yang tercantum. Mengulang seeder tidak akan mengembalikan aset tersebut ke pengguna lamanya.

## Tes

```bash
php artisan test --filter=DemoInventorySeederTest
```

Mengukur jumlah dan relasi data, login/PDF, snapshot/approvals, tidak adanya perubahan admin, idempotensi, penolakan collision admin, dan penolakan environment produksi.
