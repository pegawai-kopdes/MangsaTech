<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 3 · Tabel R: notifikasi (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')
                ->constrained('pengguna')
                ->cascadeOnDelete();
            $table->string('kanal', 30); // aplikasi atau email
            $table->string('jenis_notifikasi', 100);
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('jenis_referensi', 100)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->string('status', 30)->default('terkirim');
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['pengguna_id', 'dibaca_pada']);
            $table->index(['jenis_referensi', 'referensi_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
