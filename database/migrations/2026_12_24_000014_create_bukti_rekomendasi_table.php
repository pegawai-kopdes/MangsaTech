<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel L: bukti_rekomendasi (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('bukti_rekomendasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekomendasi_id')
                ->constrained('rekomendasi')
                ->cascadeOnDelete();
            $table->string('jenis_sumber', 50); // BMKG, agronomi, Pranata Mangsa, lahan
            $table->string('nama_sumber', 255);
            $table->string('versi_sumber', 100)->nullable();
            $table->text('url_sumber')->nullable();
            $table->jsonb('data_bukti')->nullable();
            $table->timestamp('diambil_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['rekomendasi_id', 'jenis_sumber']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bukti_rekomendasi');
    }
};
