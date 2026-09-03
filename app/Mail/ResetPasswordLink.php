<?php

namespace App\Mail;

use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Client $client,
        public string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Réinitialisation de votre mot de passe MyFlowPay');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reset-password', with: [
            'resetUrl' => rtrim((string) config('myflowpay.frontend_url'), '/')
                .'/reset-password?token='.urlencode($this->token)
                .'&email='.urlencode($this->client->email),
            'ttl' => (int) config('myflowpay.password_reset_ttl'),
        ]);
    }
}
