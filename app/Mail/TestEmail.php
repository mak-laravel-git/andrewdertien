<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent from the dashboard so an admin can see that the site's email arrives.
 */
class TestEmail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Email is working on Ask Upon A Pond');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.test-email');
    }
}
