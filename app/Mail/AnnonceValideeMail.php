<?php
// app/Mail/AnnonceValideeMail.php

namespace App\Mail;

use App\Models\Annonce;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AnnonceValideeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Annonce $annonce) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre annonce est publiée — Louwass',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.annonce_validee',
        );
    }
}