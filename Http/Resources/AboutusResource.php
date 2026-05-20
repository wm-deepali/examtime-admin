<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AboutusResource extends JsonResource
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
            'heading1'=>$this->heading1,
            'content1'=>$this->content1,
            'image1'=>$this->image1,
            'image1thumbnail'=>$this->image1thumbnail,
            'heading2'=>$this->heading2,
            'content2'=>$this->content2,
            'image2'=>$this->image2,
            'image2thumbnail'=>$this->image2thumbnail,
            'heading3'=>$this->heading3,
            'content3'=>$this->content3,
            'image3'=>$this->image3,
            'image3thumbnail'=>$this->image3thumbnail,
        ];
    }
}
