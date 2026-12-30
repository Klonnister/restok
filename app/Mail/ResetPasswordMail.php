<?php

namespace App\Mail;

use App\Models\CompanyMeta;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $resetUrl,
        public readonly string $userName,
        public readonly int $expiryMinutes,
    ) {}

    public function envelope(): Envelope
    {
        $companyName = CompanyMeta::getValue('name', config('app.name'));

        return new Envelope(
            subject: "Recupera tu contraseña — {$companyName}",
        );
    }

    public function content(): Content
    {
        $logoValue = CompanyMeta::getValue('logo');

        return new Content(
            view: 'emails.reset-password',
            with: [
                'companyName' => CompanyMeta::getValue('name', config('app.name')),
                'logoUrl' => $logoValue ?: url('/images/logos/logo-color.png'),
                'resetUrl' => $this->resetUrl,
                'userName' => $this->userName,
                'expiryMinutes' => $this->expiryMinutes,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
