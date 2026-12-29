<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EksekusiAgen extends Model
{
    use HasFactory, HasUsahaScope;

    protected $table = 'eksekusi_agen';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'usaha_id',
        'pengguna_id',
        'teks_permintaan',
        'pemecahan_tugas',
        'hasil_akhir',
        'status',
        'dimulai_pada',
        'selesai_pada',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'pemecahan_tugas' => 'array',
            'hasil_akhir' => 'array',
            'dimulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function pemanggilanAlat(): HasMany
    {
        return $this->hasMany(PemanggilanAlatAgen::class, 'eksekusi_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'eksekusi_agen_id');
    }
}
