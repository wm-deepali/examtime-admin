<?php

namespace App\Http\Resources;
use App\ExamCategory;
use App\TestSeriesCategory;
use Illuminate\Support\Arr;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassPackageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $categoryname = "";
        if($this->subject){
             $categoryname = $this->subjects->name ?? "";
        }else if($this->exam_subcategory_id){
            $categoryname = $this->exam_subcategory->name ?? "";
        }else if($this->exam_category_id){
            $categoryname = $this->exam_category->name ?? "";
        }else if($this->competitive_commission_id){
            $categoryname = $this->commission->name ?? "";
        }
        return [
            'id' => $this->id,
            'language' => $this->language,
            'name' => $this->name,
            'slug' => $this->slug,
            'category_name' => $categoryname,
            'short_description' => $this->short_description,
            'image' => $this->image,
            'duration' => $this->duration,
            'cost' => $this->cost,
            'discount' => $this->discount,
            'cost_after_discount' => $this->cost_after_discount,
            'batch_start' => $this->batch_start,
            'batch_end' => $this->batch_end,
            'student_enrolled' => $this->student_enrolled,
            'rating' => $this->rating,
            'no_of_classes' => $this->no_of_classes,
        ];
    }
}
