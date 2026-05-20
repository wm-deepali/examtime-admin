<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassOrderResource extends JsonResource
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
            
           
            'order_cost'=> $this->package_price,

            'order_discount_amount'=> $this->discount_ammount,
            'order_cost_after_discount'=> $this->package_price - $this->discount_ammount,
            'order_cost_after_gst'=> $this->total_amount_paid,
            'payment_method'=> $this->payment_method,
            'payment_approved'=> $this->payment_approved,
            'online_payment_mode'=> $this->online_payment_mode,
            'order_status'=> $this->order_status,
            'transaction_number'=> $this->transaction_number,
            
            'registration_number' => $this->student->registration_number ?? "",
            'name' => $this->student->name ?? "",
            'email' => $this->student->email ?? "",
            'contact' => $this->student->contact ?? "",
            'id' => $this->id,
            'package_title' => $this->package_title,
            'package_price' => $this->package_price,
            'discount_ammount' => $this->discount_ammount,
            'total_gst' => $this->total_gst,
            'total_amount_paid' => $this->total_amount_paid,
            'payment_status' => $this->payment_status,
            'validity_till' => $this->validity_till,
            'no_of_classes' => $this->no_of_classes,
            'invoice_url' => $this->invoice_url ?? "",
            'duration' => !empty($this->duration)
    ? $this->duration . ' Month'
    : (
        optional($this->package)->duration
            ? $this->package->duration . ' Month'
            : null
    ),

            'competitive_commission_name' => $this->competitive_commission->name ?? "",
            'exam_category_name' => $this->examcategory->name ?? "",
            'batch_start' => $this->package->batch_start ?? "",
            'batch_end' => $this->package->batch_end ?? "",
            'class_room_booked_status' => ($this->classroombooked ? "yes" : "no") ?? "",
        ];
    }
}
