<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 3 · Tabel Q: riwayat_status_tugas (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('riwayat_status_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_id')
                ->constrained('tugas')
                ->cascadeOnDelete();
            $table->foreignId('diubah_oleh')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->string('status_lama', 30)->nullable();
            $table->string('status_baru', 30);
            $table->timestamp('diubah_pada');
            $table->text('catatan')->nullable();

            $table->index('tugas_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_tugas');
    }
};
