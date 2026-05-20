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

class TeacherCallTokenUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $studentTeacherOnCallLiveStreaming;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(StudentTeacherOnCallLiveStreaming $studentTeacherOnCallLiveStreaming)
    {
        $this->studentTeacherOnCallLiveStreaming = $studentTeacherOnCallLiveStreaming;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('agora-token-generated.'.$this->studentTeacherOnCallLiveStreaming->student_id);
    }

    public function broadcastAs() {
        return 'agora.start';
    }
}
