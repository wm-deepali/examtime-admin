<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ScreenShareEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $session;
    public $type; // start / stop

    public function __construct($session, $type)
    {
        $this->session = $session;
        $this->type = $type;
    }

    public function broadcastOn()
    {
        return new Channel('screen-share.' . $this->session->student_id);
    }

    public function broadcastAs()
    {
        return 'screen.share';
    }

    public function broadcastWith()
    {
        return [
            'live_stream_order_number' => $this->session->live_stream_order_number,
            'type' => $this->type, // start / stop
        ];
    }
}