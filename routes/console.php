<?php

use App\Models\Opd;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('asetra:admin', function () {
    $email = $this->ask('Email admin');
    $name = $this->ask('Nama admin');
    $password = $this->secret('Kata sandi (12+ karakter, huruf besar/kecil, angka, simbol; maks. 72 byte)');
    $v = validator(['email' => $email, 'name' => $name, 'password' => $password], ['email' => 'required|email|unique:users', 'name' => 'required|string|max:150', 'password' => \App\Services\PasswordPolicy::rules()]);
    if ($v->fails()) {
        foreach ($v->errors()->all() as $e) {
            $this->error($e);
        }

return 1;
    } $opd = Opd::first();
    if (! $opd) {
        $this->error('Jalankan migrate --seed dahulu.');

        return 1;
    }User::create(['name' => $name, 'email' => $email, 'password' => \Illuminate\Support\Facades\Hash::make($password), 'role' => 'admin', 'functions' => [], 'active' => true, 'opd_id' => $opd->id]);
    $this->info('Admin dibuat. Tidak ada password default.');
})->purpose('Buat admin pertama secara interaktif');

Artisan::command('asetra:document-storage {--verify : Verifikasi hash dokumen dan payload arsip} {--warn-mib=256 : Ambang peringatan payload total (MiB)}', function () {
    $threshold = filter_var($this->option('warn-mib'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1048576]]);
    if ($threshold === false) {
        $this->error('Ambang harus berupa bilangan bulat positif (MiB).');
        return 1;
    }
    $verify = (bool) $this->option('verify');
    $rows = \App\Services\DocumentStorageHealth::inspect($verify);
    $this->table(['Tabel', 'Record', 'Bytes asli', 'Bytes payload', 'Rusak'], array_map(
        fn ($row) => [$row['table'], $row['count'], $row['original_bytes'] ?? '-', $row['stored_bytes'], $row['invalid'] ?? 'Belum diperiksa'],
        $rows
    ));
    $total = array_sum(array_column($rows, 'stored_bytes'));
    $this->info(sprintf('Total payload logis: %.2f MiB. Tidak termasuk indeks, halaman database dan backup.', $total / 1048576));
    if ($verify && array_sum(array_column($rows, 'invalid')) > 0) {
        $this->error('Integritas dokumen/arsip bermasalah. Pertahankan data dan investigasi dari backup terverifikasi.');
        return 1;
    }
    if ($total >= $threshold * 1048576) {
        $this->warn('Ambang kapasitas tercapai. Evaluasi ruang DB, retensi resmi dan backup.');
        return 2;
    }
    return 0;
})->purpose('Pantau kapasitas payload dan integritas arsip dokumen secara read-only');
