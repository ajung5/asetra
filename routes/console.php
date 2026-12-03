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
