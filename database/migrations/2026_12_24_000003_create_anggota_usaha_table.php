<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 1 · Tabel C: anggota_usaha (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('anggota_usaha', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->foreignId('pengguna_id')
                ->constrained('pengguna')
                ->cascadeOnDelete();
            $table->string('peran', 30); // pemilik atau pekerja
            $table->string('status', 30)->default('aktif');
            $table->timestamp('bergabung_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->unique(['usaha_id', 'pengguna_id']);
            $table->index('pengguna_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggota_usaha');
    }
};
