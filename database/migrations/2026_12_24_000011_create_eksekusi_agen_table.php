<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel S: eksekusi_agen (PRD Bab 10.2)
     * Dibuat sebelum rekomendasi karena rekomendasi.eksekusi_agen_id merujuk ke tabel ini.
     */
    public function up(): void
    {
        Schema::create('eksekusi_agen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->foreignId('pengguna_id')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->text('teks_permintaan');
            $table->jsonb('pemecahan_tugas')->nullable();
            $table->jsonb('hasil_akhir')->nullable();
            $table->string('status', 30)->default('berjalan'); // berjalan, selesai, gagal
            $table->timestamp('dimulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->text('pesan_error')->nullable();
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['usaha_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eksekusi_agen');
    }
};
