<?php

namespace App\Notifications;

use App\Mail\WorkerInvitation;
use App\Models\UndanganPekerja;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;

class UndanganWorker extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(public int $undanganId, private string $token)
    {
        $this->afterCommit();
    }

    public function via(AnonymousNotifiable $recipient): array
    {
        return ['mail'];
    }

    public function shouldSend(AnonymousNotifiable $recipient, string $channel): bool
    {
        return UndanganPekerja::withoutGlobalScope('usaha')->whereKey($this->undanganId)
            ->where('email', $recipient->routeNotificationFor('mail'))
            ->where('hash_token', hash('sha256', $this->token))
            ->where('status', 'menunggu')->where('kedaluwarsa_pada', '>', now())
            ->whereHas('usaha', fn ($q) => $q->withoutGlobalScope('usaha'))->exists();
    }

    public function toMail(AnonymousNotifiable $recipient): WorkerInvitation
    {
        $invitation = UndanganPekerja::withoutGlobalScope('usaha')->findOrFail($this->undanganId);
        $usaha = $invitation->usaha()->withoutGlobalScope('usaha')->firstOrFail();
        $url = rtrim(config('app.url'), '/').route('undangan.show', $this->token, false);

        return (new WorkerInvitation($invitation->nama, $usaha->nama_usaha, $url))
            ->to($recipient->routeNotificationFor('mail'));
    }
}
