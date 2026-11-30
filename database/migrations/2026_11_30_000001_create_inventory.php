<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opds', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('address');
            $t->string('phone')->nullable();
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('opd_id')->nullable()->constrained();
            $t->string('role')->default('user');
            $t->json('functions')->nullable();
            $t->string('nip')->nullable();
            $t->string('position')->nullable();
            $t->boolean('active')->default(true);
        });
        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('inventory_id')->unique();
            $t->string('code');
            $t->string('name');
            $t->string('category');
            $t->string('brand');
            $t->string('model')->nullable();
            $t->string('serial')->nullable()->unique();
            $t->string('imei')->nullable();
            $t->date('acquired_at');
            $t->decimal('price', 18, 2)->default(0);
            $t->string('source')->nullable();
            $t->string('vendor')->nullable();
            $t->string('document')->nullable();
            $t->text('accessories')->nullable();
            $t->string('condition');
            $t->string('location');
            $t->string('unit')->default('Unit');
            $t->text('note')->nullable();
            $t->foreignId('opd_id')->constrained();
            $t->foreignId('holder_id')->nullable()->constrained('users');
            $t->boolean('archived')->default(false);
            $t->timestamps();
        });
        Schema::create('basts', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('number')->unique();
            $t->string('type');
            $t->date('occurred_at');
            $t->foreignId('asset_id')->constrained();
            $t->foreignId('pending_asset_id')->nullable()->unique()->constrained('assets');
            $t->foreignId('manager_id')->constrained('users');
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('responsible_id')->constrained('users');
            $t->string('status')->default('pending');
            $t->json('snapshot');
            $t->json('approvals');
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('asset_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained();
            $t->foreignId('bast_id')->nullable()->constrained('basts');
            $t->string('event');
            $t->json('snapshot');
            $t->timestamps();
        });
        Schema::create('audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->string('action');
            $t->json('data');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audits', 'asset_histories', 'basts', 'assets'] as $s) {
            Schema::dropIfExists($s);
        }Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('opd_id'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'functions', 'nip', 'position', 'active']));
        Schema::dropIfExists('opds');
    }
};
