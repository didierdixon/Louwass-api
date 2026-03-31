<?php
// app/Mail/AnnonceRejeteedMail.php

namespace App\Mail;

use App\Models\Annonce;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AnnonceRejeteedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Annonce $annonce,
        public string  $motif
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Annonce rejetée — Louwass',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.annonce_rejetee',
        );
    }
}