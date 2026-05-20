<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InterviewOrderResource extends JsonResource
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
            'no_of_interview' => $this->no_of_interview,
            'no_of_interview_completed' => $this->no_of_interview_completed ?? 0,
            'no_of_interview_pending' => $this->no_of_interview_pending ?? 0,
            'booked_schedules_count' => \App\InterviewScheduleDetailTeacher::where('package_id', $this->package_id)
    ->where('student_id', $this->student_id)
    ->count(),
            'competitive_commission_name' => $this->competitive_commission->name ??"",
            'status' => $this->status,
            'invoice_url' => $this->invoice_url ?? "",
            'cv' => $this->cv ?? "",
            'teacher_interview_status' => $this->no_of_interview_pending == 0  ?  "completed" : "pending",
        ];
    }
}
