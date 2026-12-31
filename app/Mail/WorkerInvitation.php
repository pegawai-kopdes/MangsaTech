<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WorkerInvitation extends Mailable
{
    public function __construct(
        public string $nama,
        public string $usaha,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aktifkan akun Pekerja MANGSATECH');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.undangan');
    }
}
