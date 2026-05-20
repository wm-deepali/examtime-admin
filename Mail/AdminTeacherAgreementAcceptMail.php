<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminTeacherAgreementAcceptMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
     public $data;
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    

    /**
     * Get the attachments for the message.
     *
     * @return array
     */
    public function attachments()
    {
        return [
            Attachment::fromStorage($this->data->pdf_url)
                ->as('aggrement.pdf')
                ->withMime('application/pdf'),
            ];
    }
    
     public function build()
    {
        $this->subject($this->data['first_name']." ". $this->data['last_name'].' Agreemnet Accepted');
        $this->attach($this->data['pdf_url']);
        return $this->markdown('emails.adminteacheracceptaggrementmail')->attach($this->data['pdf_url']);
    }
}
