<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class HeaderCategoryResource extends JsonResource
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
            '_name' => $this->name,
            'slug' => $this->slug,
            'show_as_premium' => $this->show_as_premium,
            'childrens_count' => $this->active_parent_exam_categories->count(),
            'childrens' => ExamCategoryResource::collection($this->active_parent_exam_categories),
        ];
        
        
        //  return [
        //     'id'               => $this->id,
        //     'name'             => $this->name,
        //     'slug'             => $this->slug,
        //     'childrens_count'  => $this->active_parent_exam_categories->count(),
        //     'childrens'        => ExamCategoryResource::collection(
        //         $this->whenLoaded('active_parent_exam_categories')
        //     ),
        // ];
        
    }
}
