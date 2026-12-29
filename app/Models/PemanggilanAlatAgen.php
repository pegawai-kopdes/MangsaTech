<?php

namespace App\Models;

use App\Models\Concerns\HasUsahaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemanggilanAlatAgen extends Model
{
    use HasFactory, HasUsahaScope;

    protected string $indukUsaha = 'eksekusiAgen';

    protected $table = 'pemanggilan_alat_agen';

    public $timestamps = false;

    protected $fillable = [
        'eksekusi_id',
        'nama_alat',
        'data_masukan',
        'data_keluaran',
        'status',
        'pesan_error',
        'dijalankan_pada',
    ];

    protected function casts(): array
    {
        return [
            'data_masukan' => 'array',
            'data_keluaran' => 'array',
            'dijalankan_pada' => 'datetime',
        ];
    }

    public function eksekusiAgen(): BelongsTo
    {
        return $this->belongsTo(EksekusiAgen::class, 'eksekusi_id');
    }
}
