<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel I: catatan_cuaca (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('catatan_cuaca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lahan_id')
                ->constrained('lahan')
                ->cascadeOnDelete();
            $table->string('nama_sumber', 100);
            $table->string('jenis_data', 30); // observasi atau prakiraan
            $table->timestamp('diamati_pada')->nullable();
            $table->timestamp('diprakirakan_pada')->nullable();
            $table->decimal('suhu', 5, 2)->nullable();
            $table->decimal('kelembapan_udara', 5, 2)->nullable();
            $table->decimal('curah_hujan', 8, 2)->nullable();
            $table->decimal('kecepatan_angin', 8, 2)->nullable();
            $table->jsonb('data_mentah')->nullable();
            $table->timestamp('diambil_pada');
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['lahan_id', 'jenis_data']);
            $table->index('diambil_pada');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catatan_cuaca');
    }
};
