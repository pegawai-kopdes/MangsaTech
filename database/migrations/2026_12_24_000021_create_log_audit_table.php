<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Kelompok 3 · Tabel U: log_audit (PRD Bab 10.2)
     */
    public function up(): void
    {
        Schema::create('log_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')
                ->constrained('usaha')
                ->cascadeOnDelete();
            $table->foreignId('pengguna_id')
                ->constrained('pengguna')
                ->restrictOnDelete();
            $table->string('aksi', 150);
            $table->string('jenis_entitas', 100);
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->jsonb('nilai_lama')->nullable();
            $table->jsonb('nilai_baru')->nullable();
            $table->string('alamat_ip', 45)->nullable();
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['usaha_id', 'dibuat_pada']);
            $table->index(['jenis_entitas', 'entitas_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_audit');
    }
};
