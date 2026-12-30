<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsetBenih extends Model
{
    use HasFactory, HasUsahaScope;

    protected $table = 'aset_benih';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'usaha_id',
        'tanaman_id',
        'nama_benih',
        'varietas',
        'jumlah_stok',
        'satuan',
        'kondisi',
        'tanggal_kedaluwarsa',
        'info_penyimpanan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'decimal:2',
            'tanggal_kedaluwarsa' => 'date:Y-m-d',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_id');
    }

    public function referensiTanaman(): BelongsTo
    {
        return $this->belongsTo(ReferensiTanaman::class, 'tanaman_id');
    }

    public function rencanaBudidaya(): HasMany
    {
        return $this->hasMany(RencanaBudidaya::class, 'aset_benih_id');
    }
}
