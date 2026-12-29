<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lahan extends Model
{
    use HasFactory, HasUsahaScope, SoftDeletes;

    protected $table = 'lahan';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'usaha_id',
        'nama_lahan',
        'lokasi',
        'lintang',
        'bujur',
        'luas_lahan',
        'satuan_luas',
        'jenis_tanah',
        'ph_tanah',
        'kelembapan_tanah',
        'sumber_air',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'lintang' => 'decimal:7',
            'bujur' => 'decimal:7',
            'luas_lahan' => 'decimal:2',
            'ph_tanah' => 'decimal:2',
            'kelembapan_tanah' => 'decimal:2',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_id');
    }

    public function catatanCuaca(): HasMany
    {
        return $this->hasMany(CatatanCuaca::class, 'lahan_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'lahan_id');
    }

    public function rencanaBudidaya(): HasMany
    {
        return $this->hasMany(RencanaBudidaya::class, 'lahan_id');
    }
}
