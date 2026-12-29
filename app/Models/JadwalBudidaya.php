<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalBudidaya extends Model
{
    use HasFactory, HasUsahaScope;

    protected string $indukUsaha = 'rencanaBudidaya';

    protected $table = 'jadwal_budidaya';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'rencana_id',
        'nama_kegiatan',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function rencanaBudidaya(): BelongsTo
    {
        return $this->belongsTo(RencanaBudidaya::class, 'rencana_id');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'jadwal_id');
    }
}
