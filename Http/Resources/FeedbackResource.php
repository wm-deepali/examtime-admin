<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FeedbackResource extends JsonResource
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
            'student_name' => $this->student->name ?? "Guest",
            'student_contact' => $this->student->contact ?? "",
            'student_email' => $this->student->email ?? "",
            'student_image' => $this->student->image ?? "",
            'rating' => $this->rating,
            'rated_for' => $this->rated_for,
            'content' => $this->content,
            'date' => $this->created_at,
        ];
    }
}
