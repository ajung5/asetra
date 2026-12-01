<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('assets', function (Blueprint $t) {
            $t->string('lifecycle_state', 32)->default('active')->index();
            $t->boolean('ever_bast')->default(false);
            $t->unsignedBigInteger('lifecycle_revision')->default(0);
        });
        DB::table('assets')
            ->where('archived', true)
            ->update(['lifecycle_state' => 'archived']);
        DB::table('assets')
            ->whereIn('id', DB::table('basts')->select('asset_id'))
            ->update(['ever_bast' => true]);
        DB::table('assets')
            ->whereIn(
                'id',
                DB::table('asset_histories')
                    ->where(fn($q) => $q->whereNotNull('bast_id')->orWhereIn('event', ['handover', 'return']))
                    ->select('asset_id')
            )
            ->update(['ever_bast' => true]);
        // A prior global BAST reset cannot prove which asset never had a BAST.
        if (DB::table('audits')->where('action', 'bast.reset')->exists()) {
            DB::table('assets')->update(['ever_bast' => true]);
        } else {
            DB::table('audits')
                ->where('action', 'bast.deleted')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $id = json_decode($row->data, true)['asset'] ?? null;
                        if (is_numeric($id)) {
                            DB::table('assets')
                                ->where('id', (int) $id)
                                ->update(['ever_bast' => true]);
                        }
                    }
                });
        }
        Schema::create('asset_disposals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained();
            $t->string('kind', 16);
            $t->string('status', 16)->index();
            $t->string('previous_state', 32);
            $t->text('reason');
            $t->foreignId('proposed_by')->constrained('users');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_note')->nullable();
            $t->foreignId('finalized_by')->nullable()->constrained('users');
            $t->timestamp('finalized_at')->nullable();
            $t->json('record')->nullable();
            $t->timestamps();
        });
        Schema::create('asset_disposal_evidence', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_disposal_id')->constrained('asset_disposals');
            $t->string('kind', 16);
            $t->string('mime', 80);
            $t->unsignedInteger('size');
            $t->string('sha256', 64);
            // Small bounded files in the database: no public paths, atomic with finalization.
            $t->longText('content');
            $t->timestamps();
            $t->unique(['asset_disposal_id', 'kind']);
        });
    }

    public function down(): void {
        // Do not silently drop operational lifecycle evidence during a rollback.
        if (
            DB::table('asset_disposals')->exists() ||
            DB::table('assets')
                ->whereNotIn('lifecycle_state', ['active', 'archived'])
                ->exists() ||
            DB::table('audits')->where('action', 'like', 'asset.lifecycle.%')->exists()
        ) {
            throw new RuntimeException(
                'Rollback skema lifecycle ditolak: ada riwayat operasional. Gunakan backup terverifikasi.'
            );
        }
        Schema::dropIfExists('asset_disposal_evidence');
        Schema::dropIfExists('asset_disposals');
        Schema::table('assets', function (Blueprint $t) {
            $t->dropIndex(['lifecycle_state']);
            $t->dropColumn(['lifecycle_state', 'ever_bast', 'lifecycle_revision']);
        });
    }
};
