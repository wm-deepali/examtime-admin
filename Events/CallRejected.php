<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallRejected implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $session;

    public function __construct($session)
    {
        $this->session = $session;
    }

    public function broadcastOn()
    {
        // PUBLIC channel (no auth required)
        return new Channel('reject-agora-call.' . $this->session->student_id);
    }

    public function broadcastAs()
    {
        return 'call.rejected';
    }

    public function broadcastWith()
    {
        return [
            'session_id' => $this->session->id,
            'message' => 'Teacher rejected the call',
        ];
    }
}