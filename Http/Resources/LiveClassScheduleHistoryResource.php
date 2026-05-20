<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassScheduleHistoryResource extends JsonResource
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
            'date' => date('d-M-Y',strtotime($this->liveclass->date)) ?? "",
            'join_at' => date('h:i A',strtotime($this->join_at)),
            'leave_at' => date('h:i A',strtotime($this->leave_at)),
            'teacher_first_name'=> $this->teacher->first_name ?? "",
            'teacher_last_name'=> $this->teacher->last_name ?? "",
            // 'teacher_qualification'=> $this->teacher->qualification ?? "",
            'day_name'=> $this->liveclass->day_name ?? "",
            'topic_name'=> $this->liveclass->topic_name ?? "",
            'watch_time'=> $this->watch_time." Min" ?? "",
            'package_name'=> $this->packages->name ?? "",
            'classroom_name'=> $this->liveclass->schedulemain->classroom_name ?? "",
            'order_number'=> $this->studentorder->order_number ?? "",
            // 'maximum_join_reached'=> $this->no_of_students_allowed >= $this->no_of_students_joined ? "no" :"yes"
            
        ];
    }
}
