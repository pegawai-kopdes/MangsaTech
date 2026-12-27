<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel M: persetujuan_rekomendasi (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('persetujuan_rekomendasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekomendasi_id')
                ->constrained('rekomendasi')
                ->cascadeOnDelete();
            $table->foreignId('penyetuju_id')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->string('keputusan', 30); // disetujui atau ditolak
            $table->text('catatan')->nullable();
            $table->timestamp('diputuskan_pada');
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['rekomendasi_id', 'keputusan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('persetujuan_rekomendasi');
    }
};
