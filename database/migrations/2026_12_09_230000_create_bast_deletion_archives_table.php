<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bast_deletion_archives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id');
            $table->string('reason', 1000);
            $table->unsignedInteger('document_count');
            $table->longText('document_refs');
            $table->longText('payload');
            $table->timestamp('created_at');
            $table->timestamp('restored_at')->nullable();
            $table->unsignedBigInteger('restored_by')->nullable();
        });
    }

    public function down(): void {
        // Do not silently destroy archives during migration rollback.
        if (\Illuminate\Support\Facades\DB::table('bast_deletion_archives')->exists()) {
            throw new \RuntimeException('Arsip BAST/BAP masih berisi data. Cadangkan dan evaluasi sebelum rollback.');
        }
        Schema::dropIfExists('bast_deletion_archives');
    }
};
