<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InterviewScheduleResource extends JsonResource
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
            'id'=> $this->id ?? "",
            'date' => date('d-M-Y',strtotime($this->date)),
            'start_time' => date('h:i A',strtotime($this->start_time)),
            'end_time' => date('h:i A',strtotime($this->end_time)),
            'teacher_first_name'=> $this->teacher->first_name ?? "",
            'teacher_last_name'=> $this->teacher->last_name ?? "",
            'teacher_qualification'=> $this->teacher->qualification ?? "",
            'title'=> $this->interviewschedule->title ?? "",
            'description'=> $this->interviewschedule->description ?? "",
            'package_name'=> $this->package->name ?? "",
            'booking_status'=> $this->booking_status ?? "not booked"
            
        ];
    }
}
