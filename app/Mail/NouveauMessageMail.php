<?php
// app/Mail/NouveauMessageMail.php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NouveauMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Message $message,
        public string  $nomExpediteur
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nouveau message — Louwass',
        );
    }

    public function content(): Content
{
    return new Content(
        view: 'emails.nouveau_message',
        with: [
            'msg' => $this->message,
            'nomExpediteur' => $this->nomExpediteur,
        ],
    );
}
}
