<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel K: rekomendasi dengan kolom JSONB (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('rekomendasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->foreignId('lahan_id')
                ->constrained('lahan')
                ->restrictOnDelete();
            $table->foreignId('tanaman_id')
                ->constrained('referensi_tanaman')
                ->restrictOnDelete();
            $table->foreignId('eksekusi_agen_id')
                ->constrained('eksekusi_agen')
                ->restrictOnDelete();
            $table->foreignId('diminta_oleh')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->string('status_kesesuaian', 50);
            $table->text('periode_disarankan')->nullable();
            $table->jsonb('hasil_analisis')->nullable();
            $table->jsonb('faktor_pendukung')->nullable();
            $table->jsonb('faktor_pembatas')->nullable();
            $table->jsonb('alternatif')->nullable();
            $table->jsonb('risiko')->nullable();
            $table->text('keterbatasan')->nullable();
            $table->string('status', 30)->default('menunggu_persetujuan');
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['usaha_id', 'status']);
            $table->index('lahan_id');
            $table->index('eksekusi_agen_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekomendasi');
    }
};
