<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel H: kebutuhan_tanaman (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('kebutuhan_tanaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tanaman_id')
                ->constrained('referensi_tanaman')
                ->cascadeOnDelete();
            $table->decimal('ph_minimum', 4, 2)->nullable();
            $table->decimal('ph_maksimum', 4, 2)->nullable();
            $table->text('kebutuhan_tanah')->nullable();
            $table->text('kebutuhan_air')->nullable();
            $table->decimal('suhu_minimum', 5, 2)->nullable();
            $table->decimal('suhu_maksimum', 5, 2)->nullable();
            $table->text('kebutuhan_curah_hujan')->nullable();
            $table->integer('lama_tumbuh_hari')->nullable();
            $table->string('nama_sumber', 255);
            $table->string('versi_sumber', 100);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index('tanaman_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kebutuhan_tanaman');
    }
};
