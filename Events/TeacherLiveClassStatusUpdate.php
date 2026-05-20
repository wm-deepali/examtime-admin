<?php

namespace App\Events;

use App\Teacher;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TeacherLiveClassStatusUpdate implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $teacher;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(Teacher $teacher)
    {
        $this->teacher = $teacher;
    }

    /**
     * Get the channels the event should broadcast on.
     *+
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('teacher-live-class');
    }

    public function broadcastWith()
    {
        return [
            'teacher' => [
                'id' => $this->teacher->id,
                'first_name' => $this->teacher->first_name,
                'last_name' => $this->teacher->last_name,
                'code' => $this->teacher->code,
                'qualification' => $this->teacher->qualification,
                'live_counselling' => $this->teacher->live_counselling,
                'teacher_on_call_status' => $this->teacher->teacher_on_call_status,
            ],
        ];
    }

    public function broadcastAs() {
        return 'teacher.update';
    }
}
