<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bast_presets', function (Blueprint $table) {
            $table->string('asset_scope', 10)->default('single');
            $table->index(['type', 'asset_scope', 'active']);
        });

        // Preserve previous availability in both categories without altering document snapshots.
        DB::table('bast_presets')->where('asset_scope', 'single')->chunkById(100, function ($presets) {
            foreach ($presets as $preset) {
                $copy = (array) $preset;
                unset($copy['id']);
                DB::table('bast_presets')->insert([...$copy, 'asset_scope' => 'multiple']);
            }
        });
    }

    public function down(): void
    {
        // Keep both sets of edited presets rather than deleting user-authored content.
        Schema::table('bast_presets', function (Blueprint $table) {
            $table->dropIndex(['type', 'asset_scope', 'active']);
            $table->dropColumn('asset_scope');
        });
    }
};
