<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Usaha extends Model
{
    use HasFactory, HasUsahaScope, SoftDeletes;

    protected $table = 'usaha';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'pemilik_id',
        'nama_usaha',
        'deskripsi',
        'alamat',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemilik_id');
    }

    public function anggotaUsaha(): HasMany
    {
        return $this->hasMany(AnggotaUsaha::class, 'usaha_id');
    }

    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'anggota_usaha', 'usaha_id', 'pengguna_id')
            ->withPivot(['peran', 'status', 'bergabung_pada']);
    }

    public function undanganPekerja(): HasMany
    {
        return $this->hasMany(UndanganPekerja::class, 'usaha_id');
    }

    public function lahan(): HasMany
    {
        return $this->hasMany(Lahan::class, 'usaha_id');
    }

    public function asetBenih(): HasMany
    {
        return $this->hasMany(AsetBenih::class, 'usaha_id');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'usaha_id');
    }

    public function rencanaBudidaya(): HasMany
    {
        return $this->hasMany(RencanaBudidaya::class, 'usaha_id');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'usaha_id');
    }

    public function eksekusiAgen(): HasMany
    {
        return $this->hasMany(EksekusiAgen::class, 'usaha_id');
    }

    public function logAudit(): HasMany
    {
        return $this->hasMany(LogAudit::class, 'usaha_id');
    }
}
