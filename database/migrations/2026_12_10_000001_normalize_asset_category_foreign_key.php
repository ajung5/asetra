<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Validate before DDL (especially on MySQL). Never silently replace an invalid label.
        DB::table('assets')->select('id', 'category')->chunkById(500, function ($assets) {
            foreach ($assets as $asset) {
                if (!is_string($asset->category) || trim($asset->category) === '') {
                    throw new RuntimeException('Kategori kosong pada aset ID '.$asset->id.'. Perbaiki data sebelum migrasi.');
                }
            }
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable();
        });

        DB::table('assets')->select('id', 'category')->chunkById(500, function ($assets) {
            foreach ($assets as $asset) {
                $name = trim($asset->category);
                $key = mb_strtolower($name);
                $categoryId = DB::table('asset_categories')->where('name_key', $key)->value('id');
                if ($categoryId === null) {
                    DB::table('asset_categories')->insertOrIgnore([
                        'name' => $name, 'name_key' => $key,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $categoryId = DB::table('asset_categories')->where('name_key', $key)->value('id');
                }
                if ($categoryId === null) {
                    throw new RuntimeException('Master kategori tidak dapat dipetakan pada aset ID '.$asset->id);
                }
                // Preserve the original label and updated_at for legacy archive fingerprints.
                DB::table('assets')->where('id', $asset->id)->update(['category_id' => $categoryId]);
            }
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable(false)->change();
            $table->index('category_id');
            $table->foreign('category_id')->references('id')->on('asset_categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['category_id']);
            $table->dropColumn('category_id');
        });
    }
};
