<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class StudentSupportTicketMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'student_name' => $this->student_name,
            'message_by' => $this->message_by,
            'message' => $this->message,
            'attachment' => (isset($this->attachment) && Storage::exists($this->attachment)) ? URL::asset('storage/'.$this->attachment) : null,
            'support_staff_name' => $this->support_staff_name,
            'support_staff_role' => $this->support_staff_role,
            'created_at' => $this->created_at,
            'support_ticket_status' => $this->student_support_ticket->status,
        ];
    }
}
