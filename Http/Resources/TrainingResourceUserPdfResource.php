<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainingResourceUserPdfResource extends JsonResource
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
            'created_at' => $this->created_at,
            'title' => $this->resources->title ?? "",
            'type' => $this->resources->type ?? "",
            'pdf' => $this->resources->pdf ?? "",
            'video' => $this->resources->video ?? "",
            'link' => $this->resources->link ?? "",
            'pacckage_name' => $this->order->package_name ?? "Free",
            'comission_name' => $this->resources->exam_category->competitive_commission->name ?? "",
            'exam_category_name' => $this->resources->exam_category->name ?? "",
        ];
    }
}
