<?php

namespace App\Listeners;

use App\Events\TeacherCallTokenUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendAgoraTokenGeneratedNotification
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
     * @param  TeacherCallTokenUpdated  $event
     * @return void
     */
    public function handle(TeacherCallTokenUpdated $event)
    {
        //
    }
}
