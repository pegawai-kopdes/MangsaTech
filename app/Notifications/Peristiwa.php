<?php

namespace App\Notifications;

use App\Models\AnggotaUsaha;
use App\Models\Tugas;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class Peristiwa extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(
        public string $jenis,
        public string $judul,
        public string $pesan,
        public string $referensi,
        public int $idReferensi,
        public int $usahaId,
        public ?string $hari = null,
        public bool $untukPekerja = false,
        public ?string $tenggat = null,
    ) {
        $this->afterCommit();
    }

    public function via(User $user): array
    {
        return [KanalPeristiwa::class];
    }

    public function kunci(User $user): string
    {
        return implode(':', [$user->id, $this->jenis, $this->referensi, $this->idReferensi, $this->hari]);
    }

    public function middleware(User $user): array
    {
        return [(new WithoutOverlapping($this->kunci($user)))->expireAfter(90)->dontRelease()];
    }

    public function shouldSend(User $user, string $channel): bool
    {
        if ($user->status !== 'aktif') {
            return false;
        }

        $usaha = Usaha::withoutGlobalScope('usaha')->find($this->usahaId);
        if (! $usaha) {
            return false;
        }

        $pemilik = (int) $usaha->pemilik_id === $user->id;
        if ($pemilik === $this->untukPekerja) {
            return false;
        }

        if (! $pemilik && ! AnggotaUsaha::withoutGlobalScope('usaha')
            ->where('usaha_id', $this->usahaId)->where('pengguna_id', $user->id)
            ->where('peran', 'pekerja')->where('status', 'aktif')->exists()) {
            return false;
        }

        if ($this->referensi !== 'tugas') {
            return $pemilik || $this->jenis === 'undangan_worker';
        }

        $tugas = Tugas::withoutGlobalScope('usaha')->where('usaha_id', $this->usahaId)->find($this->idReferensi);
        if (! $tugas || (! $pemilik && $tugas->ditugaskan_kepada !== $user->id)) {
            return false;
        }

        if ($this->jenis === 'tugas_selesai') {
            return $pemilik && $tugas->status === 'selesai';
        }

        return in_array($tugas->status, ['belum_dikerjakan', 'sedang_dikerjakan'], true)
            && (! $this->hari || ($this->hari === now('Asia/Jakarta')->toDateString()
                && $tugas->tenggat->toDateString() === $this->tenggat));
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)->subject($this->judul)->greeting('Halo, '.$user->nama)
            ->line($this->pesan)->action('Buka MANGSATECH', url($this->untukPekerja ? '/worker/dashboard' : '/dashboard'));
    }
}
