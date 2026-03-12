<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetPasswordLink extends Mailable
{
    use Queueable, SerializesModels;

    public $client;
    public $token;

    public function __construct($client, $token)
    {
        $this->client = $client;
        $this->token = $token;
    }

    public function build()
    {
        return $this->subject('Réinitialisation de votre mot de passe - MyFlowPay')
                    ->view('emails.reset_password');
    }
}
