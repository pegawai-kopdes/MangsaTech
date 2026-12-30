<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rekomendasi extends Model
{
    use HasFactory, HasUsahaScope;

    protected $table = 'rekomendasi';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'usaha_id',
        'lahan_id',
        'tanaman_id',
        'eksekusi_agen_id',
        'diminta_oleh',
        'status_kesesuaian',
        'periode_disarankan',
        'hasil_analisis',
        'faktor_pendukung',
        'faktor_pembatas',
        'alternatif',
        'risiko',
        'keterbatasan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'hasil_analisis' => 'array',
            'faktor_pendukung' => 'array',
            'faktor_pembatas' => 'array',
            'alternatif' => 'array',
            'risiko' => 'array',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_id');
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class, 'lahan_id')->withTrashed();
    }

    public function referensiTanaman(): BelongsTo
    {
        return $this->belongsTo(ReferensiTanaman::class, 'tanaman_id');
    }

    public function eksekusiAgen(): BelongsTo
    {
        return $this->belongsTo(EksekusiAgen::class, 'eksekusi_agen_id');
    }

    public function peminta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diminta_oleh');
    }

    public function bukti(): HasMany
    {
        return $this->hasMany(BuktiRekomendasi::class, 'rekomendasi_id');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(PersetujuanRekomendasi::class, 'rekomendasi_id');
    }

    public function persetujuanTerbaru(): HasOne
    {
        return $this->hasOne(PersetujuanRekomendasi::class, 'rekomendasi_id')
            ->latestOfMany('diputuskan_pada');
    }

    public function rencanaBudidaya(): HasMany
    {
        return $this->hasMany(RencanaBudidaya::class, 'rekomendasi_id');
    }
}
