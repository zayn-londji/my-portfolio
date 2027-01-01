<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminSecurityAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $admin,
        public string $alertType,
        public string $ipAddress,
        public string $deviceSummary,
        public string $requestPath,
        public string $occurredAt,
        public int $failedAttempts = 0,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->alertType === 'failed_attempts'
            ? '[Sécurité Admin] '.$this->failedAttempts.' tentatives échouées — '.$this->admin->email
            : '[Sécurité Admin] Connexion détectée — '.$this->admin->name;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-security-alert',
        );
    }
}
