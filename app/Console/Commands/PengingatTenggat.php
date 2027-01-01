<?php

namespace App\Console\Commands;

use App\Models\Tugas;
use App\Notifications\Peristiwa;
use Illuminate\Console\Command;

class PengingatTenggat extends Command
{
    protected $signature = 'tugas:ingatkan';

    protected $description = 'Ingatkan pekerja dan pemilik untuk tugas H-1, hari ini, atau terlambat';

    public function handle(): int
    {
        $hari = today('Asia/Jakarta');
        $tanggal = $hari->toDateString();

        // Scheduler berjalan tanpa sesi. Ambil penerima dari relasi tiap tugas.
        Tugas::withoutGlobalScope('usaha')
            ->whereIn('status', ['belum_dikerjakan', 'sedang_dikerjakan'])
            ->where('tenggat', '<', $hari->copy()->addDays(2)->toDateString())
            ->with(['pekerja', 'usaha' => fn ($q) => $q->withoutGlobalScope('usaha')->with('pemilik')])
            ->eachById(function (Tugas $tugas) use ($tanggal) {
                if (! $tugas->usaha) {
                    return;
                }

                $batas = $tugas->tenggat->toDateString();
                $terlambat = $batas < $tanggal;
                $judul = $terlambat ? 'Tugas terlambat' : ($batas === $tanggal ? 'Tenggat hari ini' : 'Tenggat besok');
                foreach ([$tugas->pekerja, $tugas->usaha->pemilik] as $user) {
                    $user?->notify(new Peristiwa(
                        $terlambat ? 'tugas_terlambat' : 'tenggat_mendekat',
                        $judul, "{$tugas->nama_tugas} jatuh tempo pada {$batas}.",
                        'tugas', $tugas->id, $tugas->usaha_id, hari: $tanggal,
                        untukPekerja: $user->id === $tugas->ditugaskan_kepada, tenggat: $batas,
                    ));
                }
            }, 100);

        return self::SUCCESS;
    }
}
