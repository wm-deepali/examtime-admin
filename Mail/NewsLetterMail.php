<?php
  
namespace App\Mail;
  
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Newsletterimage;
class NewsLetterMail extends Mailable
{
    use Queueable, SerializesModels;
  
    public $data;
  
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }
  
    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $pdfs = Newsletterimage::where('newsletter_id',$this->data->id)->get();
        $mail = $this->subject("News Letter")
                    ->view('emails.newsletter');
            foreach ($pdfs as $pdf) {
    if (!empty($pdf->image)) {
        $mail->attach(public_path('storage/' . $pdf->image));
    }
}  
                    return $mail;
    }
}