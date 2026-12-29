<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAudit extends Model
{
    use HasFactory, HasUsahaScope;

    protected $table = 'log_audit';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'usaha_id',
        'pengguna_id',
        'aksi',
        'jenis_entitas',
        'entitas_id',
        'nilai_lama',
        'nilai_baru',
        'alamat_ip',
    ];

    protected function casts(): array
    {
        return [
            'entitas_id' => 'integer',
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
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
}
