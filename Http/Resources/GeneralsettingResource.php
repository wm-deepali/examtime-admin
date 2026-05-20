<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GeneralsettingResource extends JsonResource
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
            'contact'=>$this->contact,
            'email'=>$this->email,
            'address'=>$this->address,
            'map'=>$this->map,
            'facebook'=>$this->facebook,
            'twitter'=>$this->twitter,
            'instagram'=>$this->instagram,
            'linkedin'=>$this->linkedin,
            'youtube'=>$this->youtube,
            'logo'=>$this->logo,
        ];
    }
}
