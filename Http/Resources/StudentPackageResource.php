<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentPackageResource extends JsonResource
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
            'package_name' => $this->package_name,
            'comission_name' => $this->competitive_commission->name ?? "",
            'package_cost' => $this->package_cost,
            'package_discount_amount' => $this->package_discount_amount,
            'package_cost_after_discount' => $this->package_cost_after_discount,
            'package_validity' => $this->package_validity,
            'package_expiry_date' => $this->package_expiry_date,
            'total_number_of_tests' => $this->total_number_of_tests,
            'number_of_attempt_allowed' => $this->number_of_attempt_allowed,
            'exam_category_name' => $this->eaxamcategory->name ?? "",
            // 'package_maximum_use' => $this->package_maximum_use,
            // 'package_per_day_max' => $this->package_per_day_max,
        ];
    }
}
