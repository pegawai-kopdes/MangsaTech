<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RencanaBudidaya extends Model
{
    use HasFactory, HasUsahaScope;

    protected $table = 'rencana_budidaya';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'usaha_id',
        'rekomendasi_id',
        'lahan_id',
        'tanaman_id',
        'aset_benih_id',
        'nama_rencana',
        'tanggal_mulai',
        'target_selesai',
        'deskripsi',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'target_selesai' => 'date',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_id');
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(Rekomendasi::class, 'rekomendasi_id');
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class, 'lahan_id');
    }

    public function referensiTanaman(): BelongsTo
    {
        return $this->belongsTo(ReferensiTanaman::class, 'tanaman_id');
    }

    public function asetBenih(): BelongsTo
    {
        return $this->belongsTo(AsetBenih::class, 'aset_benih_id');
    }

    public function jadwalBudidaya(): HasMany
    {
        return $this->hasMany(JadwalBudidaya::class, 'rencana_id');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'rencana_id');
    }
}
