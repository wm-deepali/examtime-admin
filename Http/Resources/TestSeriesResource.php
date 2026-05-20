<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TestSeriesResource extends JsonResource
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
            'exam_category' => ExamCategoryResource::collection($this->active_parent_exam_categories),
        ];
    }
}
