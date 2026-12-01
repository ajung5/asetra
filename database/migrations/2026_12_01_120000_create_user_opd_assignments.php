<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_opd_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opd_id')->constrained()->restrictOnDelete();
            $table->string('position', 150);
            $table->json('functions');
            $table->timestamps();
            $table->unique(['user_id', 'opd_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_opd_assignments');
    }
};
