<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PeriodePranataMangsa extends Model
{
    use HasFactory;

    protected $table = 'periode_pranata_mangsa';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama_wilayah',
        'nama_mangsa',
        'nomor_urut',
        'deskripsi',
        'acuan_awal',
        'acuan_akhir',
        'konteks_pertanian',
        'nama_sumber',
        'versi_sumber',
    ];

    protected function casts(): array
    {
        return [
            'nomor_urut' => 'integer',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }
}
