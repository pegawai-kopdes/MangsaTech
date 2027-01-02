<?php

namespace App\Observers;

use App\Models\EksekusiAgen;
use App\Models\Rekomendasi;
use App\Models\Tugas;
use App\Models\Usaha;
use App\Notifications\Peristiwa;

class NotifikasiObserver
{
    public function created(Tugas|Rekomendasi|EksekusiAgen $model): void
    {
        if ($model instanceof Tugas) {
            $model->pekerja()->first()?->notify(new Peristiwa(
                'tugas_baru', 'Tugas baru', "Anda mendapat tugas {$model->nama_tugas}.",
                'tugas', $model->id, $model->usaha_id, untukPekerja: true,
            ));

            return;
        }

        $this->status($model);
    }

    public function updated(Tugas|Rekomendasi|EksekusiAgen $model): void
    {
        if ($model->wasChanged('status')) {
            $this->status($model);
        }
    }

    private function status(Tugas|Rekomendasi|EksekusiAgen $model): void
    {
        $event = match (true) {
            $model instanceof Tugas && $model->status === 'selesai' => new Peristiwa(
                'tugas_selesai', 'Tugas selesai', "Tugas {$model->nama_tugas} sudah selesai.",
                'tugas', $model->id, $model->usaha_id,
            ),
            $model instanceof EksekusiAgen && $model->status === 'selesai' => new Peristiwa(
                'analisis_ai_selesai', 'Analisis AI selesai', 'Hasil analisis AI siap ditinjau.',
                'eksekusi_agen', $model->id, $model->usaha_id,
            ),
            $model instanceof Rekomendasi && ($model->status ?? 'menunggu_persetujuan') === 'menunggu_persetujuan' => new Peristiwa(
                'rekomendasi_menunggu', 'Rekomendasi menunggu persetujuan', 'Tinjau rekomendasi baru di MANGSATECH.',
                'rekomendasi', $model->id, $model->usaha_id,
            ),
            $model instanceof Rekomendasi && in_array($model->status, ['disetujui', 'ditolak'], true) => new Peristiwa(
                "rekomendasi_{$model->status}",
                $model->status === 'disetujui' ? 'Rekomendasi disetujui' : 'Rekomendasi ditolak',
                $model->status === 'disetujui'
                    ? 'Rekomendasi telah disetujui dan siap disusun menjadi rencana budidaya.'
                    : 'Rekomendasi telah ditolak oleh Owner.',
                'rekomendasi', $model->id, $model->usaha_id,
            ),
            default => null,
        };

        if ($event) {
            Usaha::withoutGlobalScope('usaha')->find($model->usaha_id)?->pemilik?->notify($event);
        }
    }
}
