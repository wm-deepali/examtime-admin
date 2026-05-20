<?php

namespace App\Listeners;

use App\Events\TeacherRejectAgoraCall;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTeacherRejectAgoraCallNotification
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  TeacherRejectAgoraCall  $event
     * @return void
     */
    public function handle(TeacherRejectAgoraCall $event)
    {
        //
    }
}
