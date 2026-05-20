<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassScheduleResource extends JsonResource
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
            'title'=> $this->title ?? "",
            'description'=> $this->description ?? "",
            'call_status'=> $this->call_status ?? "",
            'maximum_join_reached'=> $this->no_of_students_allowed >= $this->no_of_students_joined ? "no" :"yes"
            
        ];
    }
}
