<?php

namespace Database\Seeders;

use App\Models\Opd;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        Opd::firstOrCreate(
            ['name' => 'Dinas Komunikasi dan Informatika'],
            [
                'address' => 'Jalan Mayjen Soetoyo Nomor 46, Subang, Jawa Barat 41211',
                'phone' => 'Telepon (0260) 411318, Faksimile (0260) 411318'
            ]
        );
    }
}
