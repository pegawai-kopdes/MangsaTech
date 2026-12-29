<?php

namespace App\Models\Concerns;

use App\Models\Tugas;
use App\Models\Usaha;
use Illuminate\Database\Eloquent\Builder;

trait HasUsahaScope
{
    protected static function bootHasUsahaScope(): void
    {
        static::addGlobalScope('usaha', function (Builder $query): void {
            if (isset($query->getModel()->indukUsaha)) {
                $query->whereHas($query->getModel()->indukUsaha);

                return;
            }

            $anggota = auth()->user()?->keanggotaanAktif();
            if (! $anggota) {
                $query->whereRaw('1 = 0');

                return;
            }

            $kolom = $query->getModel() instanceof Usaha ? 'id' : 'usaha_id';
            $query->where($query->qualifyColumn($kolom), $anggota->usaha_id);

            if ($query->getModel() instanceof Tugas && $anggota->peran === 'pekerja') {
                $query->where($query->qualifyColumn('ditugaskan_kepada'), $anggota->pengguna_id);
            }
        });
    }
}
