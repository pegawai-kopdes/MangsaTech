<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 1 · Tabel E: lahan dengan softDeletes (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('lahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->string('nama_lahan', 150);
            $table->text('lokasi')->nullable();
            $table->decimal('lintang', 10, 7)->nullable();
            $table->decimal('bujur', 10, 7)->nullable();
            $table->decimal('luas_lahan', 12, 2);
            $table->string('satuan_luas', 20)->default('ha');
            $table->string('jenis_tanah', 100);
            $table->decimal('ph_tanah', 4, 2)->nullable();
            $table->decimal('kelembapan_tanah', 5, 2)->nullable();
            $table->string('sumber_air', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->string('status', 30)->default('aktif');
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->softDeletes();

            $table->index(['usaha_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lahan');
    }
};
