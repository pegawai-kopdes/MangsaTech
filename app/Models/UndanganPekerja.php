<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UndanganPekerja extends Model
{
    use HasFactory, HasUsahaScope;

    protected $table = 'undangan_pekerja';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'usaha_id',
        'diundang_oleh',
        'nama',
        'email',
        'hash_token',
        'status',
        'kedaluwarsa_pada',
        'diterima_pada',
    ];

    protected $hidden = [
        'hash_token',
    ];

    protected function casts(): array
    {
        return [
            'kedaluwarsa_pada' => 'datetime',
            'diterima_pada' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_id');
    }

    public function pengundang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diundang_oleh');
    }
}
