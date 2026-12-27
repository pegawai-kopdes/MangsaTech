<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KebutuhanTanaman extends Model
{
    use HasFactory;

    protected $table = 'kebutuhan_tanaman';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'tanaman_id',
        'ph_minimum',
        'ph_maksimum',
        'kebutuhan_tanah',
        'kebutuhan_air',
        'suhu_minimum',
        'suhu_maksimum',
        'kebutuhan_curah_hujan',
        'lama_tumbuh_hari',
        'nama_sumber',
        'versi_sumber',
    ];

    protected function casts(): array
    {
        return [
            'ph_minimum' => 'decimal:2',
            'ph_maksimum' => 'decimal:2',
            'suhu_minimum' => 'decimal:2',
            'suhu_maksimum' => 'decimal:2',
            'lama_tumbuh_hari' => 'integer',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function referensiTanaman(): BelongsTo
    {
        return $this->belongsTo(ReferensiTanaman::class, 'tanaman_id');
    }
}
