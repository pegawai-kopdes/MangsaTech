<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 1 · Tabel F: aset_benih (PRD Bab 10.2)
     *
     * Catatan urutan FK: foreign key tanaman_id -> referensi_tanaman.id
     * ditambahkan pada migrasi create_referensi_tanaman_table setelah tabel
     * induknya dibuat.
     */
    public function up(): void
    {
        Schema::create('aset_benih', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('tanaman_id');
            $table->string('nama_benih', 150);
            $table->string('varietas', 150)->nullable();
            $table->decimal('jumlah_stok', 12, 2)->default(0);
            $table->string('satuan', 30);
            $table->string('kondisi', 100)->nullable();
            $table->date('tanggal_kedaluwarsa')->nullable();
            $table->text('info_penyimpanan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index('usaha_id');
            $table->index('tanaman_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aset_benih');
    }
};
