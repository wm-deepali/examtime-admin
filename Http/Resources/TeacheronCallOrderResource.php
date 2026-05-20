<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TeacheronCallOrderResource extends JsonResource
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
            
            'cost_per_minute'=> $this->cost_per_minute,
            'order_cost'=> $this->cost,
            'order_discount'=> $this->discount,
            'total_gst_percentage'=> $this->total_gst_percentage,
            'order_discount_amount'=> $this->cost - $this->cost_after_discount,
            'order_cost_after_discount'=> $this->cost_after_discount,
            'order_cost_after_gst'=> $this->order_cost_after_gst,
            'payment_method'=> $this->online_payment_mode !="" ? "online": 'wallet',
            'payment_status'=> $this->payment_status,
            'payment_approved'=> $this->payment_approved,
            'online_payment_mode'=> $this->online_payment_mode,
            'order_status'=> $this->order_status,
            'transaction_number'=> $this->transaction_number,
            'invoice_url' => $this->invoice_url ?? "",
            
            'registration_number' => $this->student->registration_number ?? "",
            'name' => $this->student->name ?? "",
            'email' => $this->student->email ?? "",
            'contact' => $this->student->contact ?? "",
            'id' => $this->id,
            // 'package_code' => $this->package_code,
            // 'package_name' => $this->name,
            'exam_category_name' => $this->exam_category->name ?? "",
            'exam_sub_category_name' => $this->exam_sub_category->name ?? "",
            'teacher_name' => $this->teacher->full_name ?? "",
            'teacher_id' => $this->teacher_id ?? "",
            'total_minutes_used' => $this->total_minutes_used,
            'total_minutes' => $this->total_minutes,
             'code' => $this->teacher->code ?? "",
            'qualification' => $this->teacher->teacher_educations->pluck('qualification') ?? "",
            'teacher_on_call_status' => $this->teacher->teacher_on_call_status ?? "",
            'call_status' => $this->teacher->call_status ?? "",
            
            
        ];
    }
}
