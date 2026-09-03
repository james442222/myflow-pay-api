<?php

namespace App\Mail;

use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientRegistered extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Client $client,
        public string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bienvenue sur MyFlowPay — vérifiez votre compte');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.client-registered');
    }
}
