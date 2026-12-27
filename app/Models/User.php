<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'email',
        'kata_sandi',
        'email_diverifikasi_pada',
        'status',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'kata_sandi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_diverifikasi_pada' => 'datetime',
            'kata_sandi' => 'hashed',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->kata_sandi;
    }

    public function getAuthPasswordName(): string
    {
        return 'kata_sandi';
    }

    public function usahaDimiliki(): HasMany
    {
        return $this->hasMany(Usaha::class, 'pemilik_id');
    }

    public function keanggotaanUsaha(): HasMany
    {
        return $this->hasMany(AnggotaUsaha::class, 'pengguna_id');
    }

    public function daftarUsaha(): BelongsToMany
    {
        return $this->belongsToMany(Usaha::class, 'anggota_usaha', 'pengguna_id', 'usaha_id')
            ->withPivot(['peran', 'status', 'bergabung_pada']);
    }

    public function undanganDikirim(): HasMany
    {
        return $this->hasMany(UndanganPekerja::class, 'diundang_oleh');
    }

    public function rekomendasiDiminta(): HasMany
    {
        return $this->hasMany(Rekomendasi::class, 'diminta_oleh');
    }

    public function persetujuanDiberikan(): HasMany
    {
        return $this->hasMany(PersetujuanRekomendasi::class, 'penyetuju_id');
    }

    public function tugasDitugaskan(): HasMany
    {
        return $this->hasMany(Tugas::class, 'ditugaskan_kepada');
    }

    public function tugasDibuat(): HasMany
    {
        return $this->hasMany(Tugas::class, 'dibuat_oleh');
    }

    public function riwayatStatusTugas(): HasMany
    {
        return $this->hasMany(RiwayatStatusTugas::class, 'diubah_oleh');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'pengguna_id');
    }

    public function eksekusiAgen(): HasMany
    {
        return $this->hasMany(EksekusiAgen::class, 'pengguna_id');
    }

    public function logAudit(): HasMany
    {
        return $this->hasMany(LogAudit::class, 'pengguna_id');
    }
}
