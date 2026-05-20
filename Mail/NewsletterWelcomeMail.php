<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Bus\Queueable;

class NewsletterWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct()
    {
        // no data needed for now
    }

    public function build()
    {
        return $this->subject('Welcome to Our Newsletter 🎉')
                    ->view('emails.newsletter_welcome');
    }
}