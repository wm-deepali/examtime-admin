<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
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
            'id'=>$this->id,
            'name'=>$this->name,
            'email'=>$this->email,
            'contact'=>$this->contact,
            'dob'=>$this->dob,
            'image'=>$this->image,
            'imagethumbnail'=>$this->imagethumbnail,
            'gender'=>$this->gender,
            'country'=>$this->country_id,
            'country_name'=>$this->countries->name ?? "",
            'state_name'=>$this->state->name ?? "",
            'city_name'=>$this->city->name ?? "",
            'state'=>$this->state_id,
            'city'=>$this->city_id,
            'address'=>$this->address,
            'wallet_amount'=> (string)round($this->wallet_amount,2),
            'referral_code'=>$this->referral_code,
            'referral_path' => '/signup?ref=' . $this->referral_code . '&name=' . urlencode($this->name),
            'pincode'=>$this->pincode,
            'email_verified'=>$this->email_verified,
            'mobile_verified'=>$this->mobile_verified,
            'resource_status'=>$this->trainingmembership->where('status','active')->where('validity_till','>=',date('Y-m-d'))->count() > 0 ? "yes":"no",
            'resource_upgrade'=>$this->trainingmembership->where('status','active')->where('time_period','yearly')->count() > 0 ? "yes" :"no",
            'resource_upgrade_id'=>$this->trainingmembership->where('status','active')->where('time_period','yearly')->count() > 0 ? $this->trainingmembership->where('status','active')->where('time_period','yearly')->first()->membership_id :"",
            'test_series_data'=>'yes',
            'live_classes_data'=>'yes',
            'interview_data'=>'yes',
            'order_list_data'=>'yes',
        ];
    }

}
