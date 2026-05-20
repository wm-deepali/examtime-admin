<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TestPaperResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $testtypes="Test";
        return [
            'id' => $this->id,
            'name' => $this->name,
             'testmode' => $this->testmode,
             'testtypes_name' => $testtypes,
            'language' => $this->language,
             'test_type' => $this->test_type,
             'has_negative_marks' => $this->has_negative_marks,
            'slug' => $this->slug,
            'image' => $this->image,
            'total_number_of_tests' => $this->total_number_of_tests,
            'free_tests' => $this->free_tests->count(),
            'cost' => $this->cost,
            'discount' => $this->discount,
            'final_price' => $this->final_price,
            'validity' => $this->validity,
        ];
    }
}
