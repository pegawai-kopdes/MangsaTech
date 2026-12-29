<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanCuaca extends Model
{
    use HasFactory, HasUsahaScope;

    protected string $indukUsaha = 'lahan';

    protected $table = 'catatan_cuaca';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'lahan_id',
        'nama_sumber',
        'jenis_data',
        'diamati_pada',
        'diprakirakan_pada',
        'suhu',
        'kelembapan_udara',
        'curah_hujan',
        'kecepatan_angin',
        'data_mentah',
        'diambil_pada',
    ];

    protected function casts(): array
    {
        return [
            'diamati_pada' => 'datetime',
            'diprakirakan_pada' => 'datetime',
            'suhu' => 'decimal:2',
            'kelembapan_udara' => 'decimal:2',
            'curah_hujan' => 'decimal:2',
            'kecepatan_angin' => 'decimal:2',
            'data_mentah' => 'array',
            'diambil_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class, 'lahan_id');
    }
}
