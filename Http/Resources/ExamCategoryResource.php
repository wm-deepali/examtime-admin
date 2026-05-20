<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ExamCategoryResource extends JsonResource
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
            'childrens_count' => $this->active_childs->count(),
            'childrens' => ExamCategoryResource::collection($this->active_childs),
            'image' => $this->image ? $this->image : null,
        ];
    }
}
