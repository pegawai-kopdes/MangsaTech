<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 3 · Tabel P: tugas (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->foreignId('rencana_id')
                ->constrained('rencana_budidaya')
                ->cascadeOnDelete();
            $table->foreignId('jadwal_id')
                ->nullable()
                ->constrained('jadwal_budidaya')
                ->nullOnDelete();
            $table->foreignId('ditugaskan_kepada')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->foreignId('dibuat_oleh')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->string('nama_tugas', 150);
            $table->text('deskripsi')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tenggat');
            $table->string('status', 30)->default('belum_dikerjakan');
            $table->text('catatan')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['usaha_id', 'status']);
            $table->index(['ditugaskan_kepada', 'status']);
            $table->index('tenggat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};
