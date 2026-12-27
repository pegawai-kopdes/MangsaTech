<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 1 · Tabel D: undangan_pekerja (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('undangan_pekerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->foreignId('diundang_oleh')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->string('email', 255);
            $table->string('hash_token', 255)->unique();
            $table->string('status', 30)->default('menunggu'); // menunggu, diterima, kedaluwarsa
            $table->timestamp('kedaluwarsa_pada');
            $table->timestamp('diterima_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['usaha_id', 'email']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undangan_pekerja');
    }
};
