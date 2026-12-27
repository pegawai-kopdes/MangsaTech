<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 3 · Tabel N: rencana_budidaya (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('rencana_budidaya', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->foreignId('rekomendasi_id')
                ->constrained('rekomendasi')
                ->restrictOnDelete();
            $table->foreignId('lahan_id')
                ->constrained('lahan')
                ->restrictOnDelete();
            $table->foreignId('tanaman_id')
                ->constrained('referensi_tanaman')
                ->restrictOnDelete();
            $table->foreignId('aset_benih_id')
                ->nullable()
                ->constrained('aset_benih')
                ->nullOnDelete();
            $table->string('nama_rencana', 150);
            $table->date('tanggal_mulai');
            $table->date('target_selesai')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('status', 30)->default('aktif');
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['usaha_id', 'status']);
            $table->index('rekomendasi_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rencana_budidaya');
    }
};
