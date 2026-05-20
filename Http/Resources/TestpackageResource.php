<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TestpackageResource extends JsonResource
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
            'course' => $this->course->name,
            'name' => $this->name,
            'description' => $this->description,
            'packagemode' => $this->packagemode,
            'price' => $this->price,
        ];
    }
}
