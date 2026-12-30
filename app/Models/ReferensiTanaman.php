<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReferensiTanaman extends Model
{
    use HasFactory;

    protected $table = 'referensi_tanaman';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama_tanaman',
        'nama_varietas',
        'nama_ilmiah',
        'deskripsi',
        'nama_sumber',
        'versi_sumber',
        'url_sumber',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function scopeUntukBenih(Builder $query): Builder
    {
        return $query->where('aktif', true)->has('kebutuhanTanaman');
    }

    public function kebutuhanTanaman(): HasOne
    {
        return $this->hasOne(KebutuhanTanaman::class, 'tanaman_id');
    }

    public function asetBenih(): HasMany
    {
        return $this->hasMany(AsetBenih::class, 'tanaman_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'tanaman_id');
    }

    public function rencanaBudidaya(): HasMany
    {
        return $this->hasMany(RencanaBudidaya::class, 'tanaman_id');
    }
}
