<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opds', function (Blueprint $table): void {
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
        });
        Schema::table('assets', function (Blueprint $table): void {
            $table->string('coordinate_source', 12)->default('opd');
        });
        // Data koordinat lama dianggap manual untuk menjaganya selama migrasi.
        DB::table('assets')->whereNotNull('latitude')->whereNotNull('longitude')
            ->update(['coordinate_source' => 'manual']);
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table): void {
            $table->dropColumn('coordinate_source');
        });
        Schema::table('opds', function (Blueprint $table): void {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
