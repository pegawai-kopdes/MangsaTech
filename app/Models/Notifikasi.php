<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

    protected $table = 'notifikasi';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'kunci_peristiwa',
        'pengguna_id',
        'kanal',
        'jenis_notifikasi',
        'judul',
        'pesan',
        'jenis_referensi',
        'referensi_id',
        'status',
        'dibaca_pada',
        'dikirim_pada',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('penerima', function (\Illuminate\Database\Eloquent\Builder $query): void {
            $query->where($query->qualifyColumn('pengguna_id'), auth()->id());
        });
    }

    protected function casts(): array
    {
        return [
            'referensi_id' => 'integer',
            'dibaca_pada' => 'datetime',
            'dikirim_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }
}
