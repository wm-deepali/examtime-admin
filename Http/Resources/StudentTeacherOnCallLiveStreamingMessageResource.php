<?php

namespace App\Http\Resources;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentTeacherOnCallLiveStreamingMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'student_name' => $this->student_name,
            'teacher_name' => $this->teacher_name,
            'message_by' => $this->message_by,
            'message' => $this->message,
            'attachment' => (isset($this->attachment) && Storage::exists($this->attachment)) ? URL::asset('storage/'.$this->attachment) : null,
            'created_at' => $this->created_at,
        ];
    }
}
