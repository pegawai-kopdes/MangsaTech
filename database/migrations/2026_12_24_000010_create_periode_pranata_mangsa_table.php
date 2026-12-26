<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel J: periode_pranata_mangsa (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('periode_pranata_mangsa', function (Blueprint $table) {
            $table->id();
            $table->string('nama_wilayah', 150);
            $table->string('nama_mangsa', 100);
            $table->integer('nomor_urut');
            $table->text('deskripsi')->nullable();
            $table->string('acuan_awal', 100);
            $table->string('acuan_akhir', 100);
            $table->text('konteks_pertanian')->nullable();
            $table->string('nama_sumber', 255);
            $table->string('versi_sumber', 100);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['nama_wilayah', 'nomor_urut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('periode_pranata_mangsa');
    }
};
