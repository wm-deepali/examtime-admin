<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MembershipOrderResource extends JsonResource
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
            'created_at' => $this->created_at,
            'order_number' => $this->order_number,
            'registration_number' => $this->student->registration_number ?? "",
            'name' => $this->student->name ?? "",
            'email' => $this->student->email ?? "",
            'contact' => $this->student->contact ?? "",
            'id' => $this->id,
            'package_title' => $this->package_title,
            'package_price' => (string)$this->package_price,
            'discount_ammount' => $this->discount_ammount,
            'total_gst' => (string)$this->total_gst,
            'total_amount_paid' => (string)$this->total_amount_paid,
            'payment_status' => $this->payment_status,
            'total_downloads' => $this->package_maximum_use,
            'total_use' => $this->total_use,
            'balance' => $this->package_maximum_use - $this->total_use,
            'validity_till' => $this->validity_till,
            'per_day_max_use' => $this->package_per_day_max,
            'status' => $this->status,
            'invoice_url' => $this->invoice_url ?? "",
        ];
    }
}
