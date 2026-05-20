<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InterviewPackageResource extends JsonResource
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
            'package_name' => $this->package_title,
            'language' => $this->package->language ?? "",
            'no_of_interview' => $this->package->no_of_interview ?? "",
            'comission_name' => $this->competitive_commission->name ?? "",
            'package_cost' => $this->package_price,
            'package_discount_amount' => $this->discount_ammount,
            'package_cost_after_discount' => $this->package_price - $this->discount_ammount,
            // 'package_expiry_date' => $this->validity_till,
            
        ];
    }
}
