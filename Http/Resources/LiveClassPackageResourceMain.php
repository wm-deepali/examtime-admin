<?php

namespace App\Http\Resources;
use App\ExamCategory;
use App\TestSeriesCategory;
use Illuminate\Support\Arr;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassPackageResourceMain extends JsonResource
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
            'language' => $this->language,
            'package_title' => $this->package_title,
            'comission_name' => $this->competitive_commission->name ?? "",
            'exam_category_name' => $this->eaxamcategory->name ?? "",
            'duration' => ($this->package->duration ." months") ?? "",
            'package_cost' => $this->package_price,
            'package_discount_amount' => $this->discount_ammount,
            'package_cost_after_discount' => $this->total_amount_paid - $this->total_gst,
            'batch_start' => $this->package->batch_start ?? "",
            'batch_end' => $this->package->batch_end ?? "",
            'no_of_classes' => $this->no_of_classes,
        ];
    }
}
