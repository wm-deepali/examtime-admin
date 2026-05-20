<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallAccepted implements ShouldBroadcast
{
    public $session;

    public function __construct($session)
    {
        $this->session = $session;
    }

    public function broadcastOn()
    {
        return new Channel('agora-token-generated.' . $this->session->student_id);
    }

    public function broadcastAs()
    {
        return 'call.accepted';
    }

    public function broadcastWith()
    {
        return [
            'live_stream_order_number' => $this->session->live_stream_order_number,
        ];
    }
}

