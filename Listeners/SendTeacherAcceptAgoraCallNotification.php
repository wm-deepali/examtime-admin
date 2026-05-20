<?php

namespace App\Listeners;

use App\Events\TeacherAcceptAgoraCall;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTeacherAcceptAgoraCallNotification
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
     * @param  TeacherAcceptAgoraCall  $event
     * @return void
     */
    public function handle(TeacherAcceptAgoraCall $event)
    {
        //
    }
}
