<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassRoomResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */  
    public function toArray($request)
    {
        $teachers = \App\Teacher::select([
        'id',
        'first_name',
        'last_name',
        'photograph',
        'experience',
        'experience_in_month',
        'experience_in_year',
        'qualification',
        'teacher_bio',
    ])
    ->withAvg('rating as rating', 'teacher_rating')
    ->whereIn('id', $this->liveclassschedule->pluck('teacher_id'))
    ->get();
        return [
             'id'=> $this->id ?? "",
            'batch_start' => date('d-M-Y',strtotime($this->batch_start)),
            'batch_end' => date('d-M-Y',strtotime($this->batch_end)),
            'class_start_time' => date('h:i A',strtotime($this->class_start_time)),
            'class_end_time' => date('h:i A',strtotime($this->class_end_time)),
            'classroom_name'=> $this->classroom_name ?? "",
            'description'=> $this->description ?? "",
            'competitive_commission_name'=> $this->exam_comission->name ?? "",
            'exam_category_name'=> $this->exam_category->name ?? "",
            'exam_subcategory_name'=> $this->exam_subcategory->name ?? "",
            'subject_name'=> $this->subjects->name ?? "",
            'class_type'=> $this->class_type ?? "",
            'teachers'=> $teachers ?? "",
            
        ];
    }
}
