<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentTestSeriesPackageResource extends JsonResource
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
            'created_at' => $this->created_at,
            'comission_name' => $this->competitive_commission->name ?? "",
            // 'package_cost' => $this->package_cost,
            // 'package_discount_amount' => $this->package_discount_amount,
            // 'package_cost_after_discount' => $this->package_cost_after_discount,
            'package_validity' => $this->package_validity,
            'package_expiry_date' => $this->package_expiry_date,
             // ✅ NEW FIELD
    'is_expired' => $this->package_expiry_date 
        ? now()->greaterThan($this->package_expiry_date) 
        : false,
        
            'total_number_of_tests' => $this->total_number_of_tests,
            'number_of_attempt_allowed' => $this->number_of_attempt_allowed,
            'exam_category_name' => $this->eaxamcategory->name ?? "",
            'language' => $this->package_language ?? "",
            'total_paper' => $this->total_number_of_tests ?? "",
            'free_paper' => $this->studentpackagetests->where('testmode','free')->count() ?? "0",
            'order_number' => $this->student_package->order_number ?? "",
        ];
    }
}
