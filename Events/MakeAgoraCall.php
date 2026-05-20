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

class MakeAgoraCall implements ShouldBroadcast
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
        return new PrivateChannel('agora-online-channel.'.$this->studentTeacherOnCallLiveStreaming->teacher_id);
    }

   public function broadcastWith()
{
    $call = $this->studentTeacherOnCallLiveStreaming
        ->load(['student', 'student_teacher_on_call_package']);

    return [
        'studentTeacherOnCallLiveStreaming' => [
            'id' => $call->id,
            'student_id' => $call->student_id,
            'student_name' => optional($call->student)->name,
            'live_stream_order_number' => $call->live_stream_order_number,

            // 🔥 FROM PACKAGE
            'student_query' => $call->student_query ?? null,
            'query_image' => $call->query_image ?? null,
        ],
    ];
}


    public function broadcastAs() {
        return 'video.call';
    }
}
