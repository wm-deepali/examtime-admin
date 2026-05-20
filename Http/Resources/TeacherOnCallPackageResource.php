<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TeacherOnCallPackageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
       $addonminute = \App\StudentTeacherOnCallPackageExtraMinute::where('student_teacher_on_call_package_id',$this->id)->where('payment_status','paid')->sum('total_minutes');
        return [
            'id' => $this->id,
            'teacher_name' => ($this->teacher->first_name." ".$this->teacher->last_name) ?? "NA",
            'comission_name' => $this->exam_category->competitive_commission->name ?? "",
            // 'language' => $this->language,
            'package_cost' => $this->cost,
            'package_discount_amount' => $this->discount,
             'package_cost_after_discount' => $this->cost - $this->discount ,
            'total_minutes' => $this->total_minutes - $addonminute,
            'total_minutes_used' => $this->total_minutes_used,
            'total_minutes_remaining' => $this->total_minutes_remaining - $addonminute,
           
            'exam_category_name' => $this->exam_category->name ?? "",
            'add_on_min' => $addonminute ?? 0,
            
        ];
    }
}
