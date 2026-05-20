<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;

class VideoCallEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $live_stream_order_number;
    public $student_id;
    public $teacher_id;

    public function __construct($liveCall)
    {
        $this->live_stream_order_number = $liveCall->live_stream_order_number;
        $this->student_id = $liveCall->student_id;
        $this->teacher_id = $liveCall->teacher_id;
    }

    public function broadcastOn()
    {
        return new Channel('video-call.' . $this->live_stream_order_number);
    }

    public function broadcastAs()
    {
        return 'VideoCallEnded';
    }
}
