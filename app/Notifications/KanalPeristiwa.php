<?php

namespace App\Notifications;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Notifications\Channels\MailChannel;
use Throwable;

class KanalPeristiwa
{
    public function __construct(private MailChannel $mail) {}

    public function send(User $user, Peristiwa $event): void
    {
        // Worker queue tidak memiliki sesi. Kunci selalu memuat ID penerima.
        $data = [
            'pengguna_id' => $user->id,
            'jenis_notifikasi' => $event->jenis,
            'judul' => $event->judul,
            'pesan' => $event->pesan,
            'jenis_referensi' => $event->referensi,
            'referensi_id' => $event->idReferensi,
        ];
        $key = $event->kunci($user);
        Notifikasi::withoutGlobalScope('penerima')->firstOrCreate(
            ['kunci_peristiwa' => $key.':aplikasi'],
            $data + ['kanal' => 'aplikasi', 'status' => 'terkirim', 'dikirim_pada' => now()],
        );

        // Email aktivasi sudah dikirim sebelum akun dibuat.
        if ($event->jenis === 'undangan_worker') {
            return;
        }

        $email = Notifikasi::withoutGlobalScope('penerima')->firstOrCreate(
            ['kunci_peristiwa' => $key.':email'],
            $data + ['kanal' => 'email', 'status' => 'menunggu'],
        );
        if ($email->status === 'terkirim') {
            return;
        }

        try {
            $this->mail->send($user, $event);
        } catch (Throwable $e) {
            $email->update(['status' => 'gagal']);
            throw $e;
        }

        $email->update(['status' => 'terkirim', 'dikirim_pada' => now()]);
    }
}
