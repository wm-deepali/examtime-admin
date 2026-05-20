<?php

namespace App\Events;

use App\StudentTeacherOnCallLiveStreaming;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TeacherRejectAgoraCall implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $student_teacher_on_call_live_streaming;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(StudentTeacherOnCallLiveStreaming $student_teacher_on_call_live_streaming)
    {
        $this->student_teacher_on_call_live_streaming = $student_teacher_on_call_live_streaming;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('reject-agora-call.'.$this->student_teacher_on_call_live_streaming->student_id);
    }

    public function broadcastAs() {
        return 'agora.reject';
    }
}
