<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TeacherOnCallHistoryResorce extends JsonResource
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
            'created_at' => $this->created_at,
            'order_number' => $this->student_teacher_on_call_package->order_number ?? "",
            'package_name' => $this->student_teacher_on_call_package->name ?? "",
            'full_name' => $this->teacher->full_name ?? "",
            'total_in_minutes' => $this->total_in_minutes ?? "",
            'remaining_minutes' => $this->remaining_minutes ?? "",
            'student_review' => $this->teacher_on_call_review->student_review ?? "",
            'student_rating' => $this->teacher_on_call_review->student_rating ?? "",
           'teacher_review' => $this->teacher_on_call_review->teacher_review ?? "",
            'teacher_rating' => $this->teacher_on_call_review->teacher_rating ?? "",
            'call_status' => $this->call_status ?? "",
            'live_stream_order_number' => $this->live_stream_order_number ?? "",
        ];
    }
}
