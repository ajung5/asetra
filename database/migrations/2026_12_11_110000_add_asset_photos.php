<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('assets', function (Blueprint $table) {
            $table->json('photo_ids')->nullable();
        });
        // Immutable versions survive replacement/removal and BAST archive/restore.
        Schema::create('asset_photo_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('asset_uuid')->index();
            $table->string('sha256', 64);
            $table->unsignedInteger('size');
            $table->longText('content');
            $table->timestamp('created_at');
        });
    }

    public function down(): void {
        if (DB::table('asset_photo_versions')->exists()) {
            throw new RuntimeException('Rollback ditolak: foto histori aset masih tersimpan. Gunakan backup terverifikasi.');
        }
        Schema::dropIfExists('asset_photo_versions');
        Schema::table('assets', fn (Blueprint $table) => $table->dropColumn('photo_ids'));
    }
};
