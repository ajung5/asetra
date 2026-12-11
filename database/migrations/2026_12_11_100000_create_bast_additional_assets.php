<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bast_additional_assets', function (Blueprint $t) {
            $t->foreignId('bast_id')->constrained()->cascadeOnDelete();
            $t->foreignId('asset_id')->constrained()->restrictOnDelete();
            $t->primary(['bast_id', 'asset_id']);
            $t->index('asset_id');
        });
    }

    public function down(): void {
        if (\Illuminate\Support\Facades\DB::table('bast_additional_assets')->exists()) {
            throw new \RuntimeException('Rollback ditolak: masih ada dokumen multi-aset.');
        }
        Schema::dropIfExists('bast_additional_assets');
    }
};
