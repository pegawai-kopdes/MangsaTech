<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 2 · Tabel G: referensi_tanaman (PRD Bab 10.2)
     * Sekaligus melengkapi foreign key aset_benih.tanaman_id -> referensi_tanaman.id.
     */
    public function up(): void
    {
        Schema::create('referensi_tanaman', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tanaman', 150);
            $table->string('nama_varietas', 150)->nullable();
            $table->string('nama_ilmiah', 150)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('nama_sumber', 255);
            $table->string('versi_sumber', 100);
            $table->text('url_sumber')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['nama_tanaman', 'aktif']);
        });

        Schema::table('aset_benih', function (Blueprint $table) {
            $table->foreign('tanaman_id')
                ->references('id')
                ->on('referensi_tanaman')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aset_benih', function (Blueprint $table) {
            $table->dropForeign(['tanaman_id']);
        });

        Schema::dropIfExists('referensi_tanaman');
    }
};
