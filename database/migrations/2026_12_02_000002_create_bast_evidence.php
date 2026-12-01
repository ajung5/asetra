<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bast_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_id')->constrained('basts');
            $table->string('kind', 16);
            $table->string('signature_type', 16)->nullable();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('mime', 80);
            $table->unsignedInteger('size');
            $table->string('sha256', 64);
            $table->longText('content');
            $table->timestamps();
            $table->unique(['bast_id', 'kind']);
        });
    }

    public function down(): void {
        if (DB::table('bast_evidence')->exists()) {
            throw new RuntimeException(
                'Rollback skema ditolak: arsip dokumen BAST sudah ada. Gunakan backup terverifikasi.'
            );
        }
        Schema::dropIfExists('bast_evidence');
    }
};
