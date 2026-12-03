<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TwoFactorCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public string $userName,
        public string $userEmail,
        public string $ipAddress = '127.0.0.1',
        public int $validMinutes = 10,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Seu Código de Acesso GTEM: ' . $this->code . ' (Válido por 10 min)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.two-factor-code',
            with: [
                'code' => $this->code,
                'userName' => $this->userName,
                'userEmail' => $this->userEmail,
                'ipAddress' => $this->ipAddress,
                'validMinutes' => $this->validMinutes,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
