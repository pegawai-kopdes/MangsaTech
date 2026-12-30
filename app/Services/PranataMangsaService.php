<?php

namespace App\Services;

use App\Models\PeriodePranataMangsa;
use DateTimeInterface;

class PranataMangsaService
{
    public function aktif(string $wilayah, ?DateTimeInterface $tanggal = null): ?PeriodePranataMangsa
    {
        $wilayah = trim($wilayah);
        if ($wilayah === '') {
            return null;
        }

        $hari = ($tanggal ?? now('Asia/Jakarta'))->format('m-d');

        return PeriodePranataMangsa::where('nama_wilayah', $wilayah)
            ->orderBy('nomor_urut')
            ->get()
            ->first(function (PeriodePranataMangsa $periode) use ($hari) {
                $awal = $periode->acuan_awal;
                $akhir = $periode->acuan_akhir;

                // MM-DD inklusif. Kapitu melewati pergantian tahun.
                return $awal <= $akhir
                    ? $hari >= $awal && $hari <= $akhir
                    : $hari >= $awal || $hari <= $akhir;
            });
    }
}
