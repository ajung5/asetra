<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_key')->unique();
            $table->timestamps();
        });
        $defaults = [
            'Jaringan', 'Persandian', 'Keamanan Informasi', 'Komputer',
            'Komunikasi', 'CCTV dan Pengawasan', 'Server dan Penyimpanan',
            'Perangkat Pendukung', 'Elektronik', 'Lainnya',
        ];
        $names = collect($defaults)->merge(DB::table('assets')->distinct()->pluck('category'));
        foreach ($names as $name) {
            if (!is_string($name) || trim($name) === '') {
                continue;
            }
            DB::table('asset_categories')->insertOrIgnore([
                'name' => trim($name),
                'name_key' => mb_strtolower(trim($name)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            // Normalize case/space variants to the one shared name; leave all other data intact.
            $canonical = DB::table('asset_categories')->where('name_key', mb_strtolower(trim($name)))->value('name');
            if ($canonical !== $name) {
                DB::table('assets')->where('category', $name)->update(['category' => $canonical]);
            }
        }
    }

    public function down(): void {
        Schema::dropIfExists('asset_categories');
    }
};
