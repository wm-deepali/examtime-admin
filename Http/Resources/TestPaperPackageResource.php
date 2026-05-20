<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TestPaperPackageResource extends JsonResource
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
            'category_name' => $this->name,
            'slug' => $this->slug,
            'test_paper_count' => $this->test_series->where('show_as_popular','yes')->count(),
            'test_paper' => TestPaperDetailResource::collection($this->test_series->where('show_as_popular','yes')),
        ];
    }
}
