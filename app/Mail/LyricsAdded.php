<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LyricsAdded extends Mailable
{
    public function __construct(public string $title, public string $artist, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Lyrics added: '.$this->title);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.lyrics-added');
    }
}
