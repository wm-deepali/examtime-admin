<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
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
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'code' => $this->code,
            'qualification' => $this->qualification,
            'live_counselling' => $this->live_counselling,
            'teacher_on_call_status' => $this->teacher_on_call_status,
            'call_status' => $this->call_status,
            'total_in_minutes' => $this->total_in_minutes,
            'subject_name' => $this->subject_name,
            'rating' => round($this->rating->avg('student_rating'),2),
        ];
    }
}
