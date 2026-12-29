<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersetujuanRekomendasi extends Model
{
    use HasFactory, HasUsahaScope;

    protected string $indukUsaha = 'rekomendasi';

    protected $table = 'persetujuan_rekomendasi';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'rekomendasi_id',
        'penyetuju_id',
        'keputusan',
        'catatan',
        'diputuskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'diputuskan_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function rekomendasi(): BelongsTo
    {
        return $this->belongsTo(Rekomendasi::class, 'rekomendasi_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyetuju_id');
    }
}
