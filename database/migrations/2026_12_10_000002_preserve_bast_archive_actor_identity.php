<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bast_deletion_archives', function (Blueprint $table) {
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('restored_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('actor_snapshot')->nullable();
            $table->json('restored_actor_snapshot')->nullable();
        });
        // Do not infer an historical identity from a mutable or reused user ID.
        // The existing actor_id/restored_by remain intact; legacy rows are identified by null snapshots.
    }

    public function down(): void
    {
        if (DB::table('bast_deletion_archives')->whereNotNull('actor_snapshot')
            ->orWhereNotNull('restored_actor_snapshot')->exists()) {
            throw new RuntimeException('Rollback ditolak: arsip identitas pelaku sudah digunakan. Pulihkan backup terverifikasi.');
        }
        Schema::table('bast_deletion_archives', function (Blueprint $table) {
            $table->dropConstrainedForeignId('actor_user_id');
            $table->dropConstrainedForeignId('restored_user_id');
            $table->dropColumn(['actor_snapshot', 'restored_actor_snapshot']);
        });
    }
};
