<?php

namespace App\Events;

use App\StudentSupportTicketMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;


class NewChatMessage implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $chatMessage;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(StudentSupportTicketMessage $chatMessage)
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
        return new PrivateChannel('chat.'.$this->chatMessage->student_support_ticket_id);
    }

    public function broadcastWith()
    {
        return [
            'chatMessage' => [
                'student_name' => $this->chatMessage->student_name,
                'message_by' => $this->chatMessage->message_by,
                'message' => $this->chatMessage->message,
                'attachment' => $this->chatMessage->attachment,
                'support_staff_name' => $this->chatMessage->support_staff_name,
                'support_staff_role' => $this->chatMessage->support_staff_role,
                'created_at' => $this->chatMessage->created_at,
                'support_ticket_status' => $this->chatMessage->student_support_ticket->status,
            ],
        ];
    }

    public function broadcastAs() {
        return 'message.new';
    }
}