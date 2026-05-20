<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceMembershipResorce extends JsonResource
{
    public function toArray($request)
    {
        $admin = $this['admin'];
        $student_package = $this['student_package'];
        $student = $this['student'];
        return [
            'company_name'=>$admin->company_name,
            'company_address'=>$admin->address,
            'company_state_name'=>$admin->state->name ?? "",
           // 'company_city_name'=>$admin->city->name ?? "",
            'company_email'=>$admin->email,
            'student_name'=>$student->name,
            'student_address'=>$student->address,
            'student_email'=>$student->email,
            'student_state_name'=>$student->state->name ?? "",
            'student_city_name'=>$student->city->name ?? "",
            "package_price"=>$student_package->package_price,
            "coupon_code"=>$student_package->coupon_code,
            "coupon_discount"=>$student_package->coupon_discount,
            "total_gst"=>$student_package->total_gst,
            "total_amount_paid"=>$student_package->total_amount_paid,
        ];
    }

}
