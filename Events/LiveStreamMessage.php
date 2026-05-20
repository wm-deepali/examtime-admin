<?php

namespace App\Events;

use App\StudentTeacherOnCallLiveStreamingMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LiveStreamMessage implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $chatMessage;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(StudentTeacherOnCallLiveStreamingMessage $chatMessage)
    {
        $this->chatMessage = $chatMessage;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('live-stream-chat.'.$this->chatMessage->student_teacher_on_call_live_streaming_id);
    }

    public function broadcastWith()
    {
        return [
            'chatMessage' => [
                'student_name' => $this->chatMessage->student_name,
                'message_by' => $this->chatMessage->message_by,
                'message' => $this->chatMessage->message,
                'attachment' => $this->chatMessage->attachment,
                'teacher_name' => $this->chatMessage->teacher_name,
                'created_at' => $this->chatMessage->created_at,
            ],
        ];
    }

    public function broadcastAs() {
        return 'message.new';
    }
}
