<?php
// app/Mail/NouvelleVisiteMail.php

namespace App\Mail;

use App\Models\Visite;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NouvelleVisiteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Visite $visite) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nouvelle demande de visite — Louwass',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.nouvelle_visite',
        );
    }
}