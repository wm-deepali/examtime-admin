<?php

namespace App\Http\Resources;
use App\ExamCategory;
use App\TestSeriesCategory;
use Illuminate\Support\Arr;
use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassCommissionResourcce extends JsonResource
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
            'comission_name' => $this->name,
            'slug' => $this->slug,
            'packge' => LiveClassPackageResource::collection($this->live_class_packages),
        ];
    }
}
