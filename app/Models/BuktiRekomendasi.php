<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuktiRekomendasi extends Model
{
    use HasFactory, HasUsahaScope;

    protected string $indukUsaha = 'rekomendasi';

    protected $table = 'bukti_rekomendasi';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'rekomendasi_id',
        'jenis_sumber',
        'nama_sumber',
        'versi_sumber',
        'url_sumber',
        'data_bukti',
        'diambil_pada',
    ];

    protected function casts(): array
    {
        return [
            'data_bukti' => 'array',
            'diambil_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(Rekomendasi::class, 'rekomendasi_id');
    }
}
