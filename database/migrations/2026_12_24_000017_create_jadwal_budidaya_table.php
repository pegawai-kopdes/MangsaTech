<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 3 · Tabel O: jadwal_budidaya (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('jadwal_budidaya', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rencana_id')
                ->constrained('rencana_budidaya')
                ->cascadeOnDelete();
            $table->string('nama_kegiatan', 150);
            $table->text('deskripsi')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 30)->default('terjadwal');
            $table->text('catatan')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['rencana_id', 'tanggal_mulai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_budidaya');
    }
};
