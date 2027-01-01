<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tugas extends Model
{
    use HasFactory, HasUsahaScope;

    protected $table = 'tugas';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'usaha_id',
        'rencana_id',
        'jadwal_id',
        'ditugaskan_kepada',
        'dibuat_oleh',
        'nama_tugas',
        'deskripsi',
        'tanggal_mulai',
        'tenggat',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'ditugaskan_kepada' => 'integer',
            'usaha_id' => 'integer',
            'tanggal_mulai' => 'date',
            'tenggat' => 'date',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (Tugas $tugas): void {
            if ($tugas->wasChanged('status')) {
                $tugas->riwayatStatus()->create([
                    'diubah_oleh' => auth()->id(),
                    'status_lama' => $tugas->getOriginal('status'),
                    'status_baru' => $tugas->status,
                    'diubah_pada' => now(),
                ]);
            }
        });
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_id');
    }

    public function rencanaBudidaya(): BelongsTo
    {
        return $this->belongsTo(RencanaBudidaya::class, 'rencana_id');
    }

    public function jadwalBudidaya(): BelongsTo
    {
        return $this->belongsTo(JadwalBudidaya::class, 'jadwal_id');
    }

    public function pekerja(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditugaskan_kepada');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusTugas::class, 'tugas_id');
    }
}
