<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PreviousyearTestSeriesResource extends JsonResource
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
            'name' => $this->name,
           // 'slug' => $this->slug,
            'image' => $this->image,
            'total_number_of_tests' => $this->total_number_of_tests,
             'previous_year' => $this->previous_year,
          //  'free_tests' => $this->free_tests->count(),
            'cost' => $this->cost,
            'discount' => $this->discount,
            'final_price' => $this->final_price,
            'validity' => $this->validity,
        ];
    }
}
