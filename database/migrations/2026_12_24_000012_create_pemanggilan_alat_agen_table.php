<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel T: pemanggilan_alat_agen (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('pemanggilan_alat_agen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eksekusi_id')
                ->constrained('eksekusi_agen')
                ->cascadeOnDelete();
            $table->string('nama_alat', 150);
            $table->jsonb('data_masukan')->nullable();
            $table->jsonb('data_keluaran')->nullable();
            $table->string('status', 30);
            $table->text('pesan_error')->nullable();
            $table->timestamp('dijalankan_pada');

            $table->index(['eksekusi_id', 'nama_alat']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemanggilan_alat_agen');
    }
};
