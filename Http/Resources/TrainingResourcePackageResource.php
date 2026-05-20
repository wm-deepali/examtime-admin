<?php

namespace App\Http\Resources;
use App\ExamCategory;
use App\TestSeriesCategory;
use Illuminate\Support\Arr;
use Illuminate\Http\Resources\Json\JsonResource;

class TrainingResourcePackageResource extends JsonResource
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
            // 'language' => $this->language,
            'package_title' => $this->package_title,
            'package_cost' => $this->package_price,
            'package_discount_amount' => $this->discount_ammount,
            'package_cost_after_discount' => $this->total_amount_paid  - $this->total_gst,
            'package_expiry_date' => $this->validity_till,
            'package_maximum_use' => $this->package_maximum_use,
            'package_per_day_max' => $this->package_per_day_max,
            'total_use' => $this->total_use,
        ];
    }
}
