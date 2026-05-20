<?php

namespace App\Listeners;

use App\Events\TeacherLiveClassStatusUpdate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTeacherLiveClassStatusUpdateNotification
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
     * @param  TeacherLiveClassStatusUpdate  $event
     * @return void
     */
    public function handle(TeacherLiveClassStatusUpdate $event)
    {
        //
    }
}
