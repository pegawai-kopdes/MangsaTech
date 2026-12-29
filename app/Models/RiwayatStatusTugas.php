<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusTugas extends Model
{
    use HasFactory, HasUsahaScope;

    protected string $indukUsaha = 'tugas';

    protected $table = 'riwayat_status_tugas';

    public $timestamps = false;

    protected $fillable = [
        'tugas_id',
        'diubah_oleh',
        'status_lama',
        'status_baru',
        'diubah_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'diubah_pada' => 'datetime',
        ];
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'tugas_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
