<?php

namespace App\Listeners;

use App\Events\LiveStreamMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendLiveStreamMessageNotification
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
     * @param  LiveStreamMessage  $event
     * @return void
     */
    public function handle(LiveStreamMessage $event)
    {
        //
    }
}
