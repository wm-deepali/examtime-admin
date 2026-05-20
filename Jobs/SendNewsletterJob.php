<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

// 👉 ADD THESE
use Illuminate\Support\Facades\Mail;
use App\Mail\NewsLetterMail;
use App\NewsletterSubscriber;

class SendNewsletterJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    protected $newsletter;

    public function __construct($newsletter)
    {
        $this->newsletter = $newsletter;
    }

    public function handle()
    {
        $subscribers = NewsletterSubscriber::latest()->get();

        foreach ($subscribers as $subscriber) {
            Mail::to($subscriber->email)
                ->queue(new NewsLetterMail($this->newsletter));
        }
    }
}