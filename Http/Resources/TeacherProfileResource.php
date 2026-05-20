<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TeacherProfileResource extends JsonResource
{
    public function toArray($request)
    {
        // Only approved student ratings
        $approvedReviews = $this->rating
            ->where('is_approved', 'yes')
            ->whereNotNull('student_rating');


        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'language' => $this->language,
            'profile_image' => $this->photograph,
            'experience_in_month' => $this->experience_in_month,
            'experience_in_year' => $this->experience_in_year,
            'experience' => $this->experience,
            'code' => $this->code,
            'teacher_bio' => $this->teacher_bio,

            'qualification' => $this->teacher_educations
                ? $this->teacher_educations->pluck('qualification')
                : [],

            'live_counselling' => $this->live_counselling,
            'teacher_on_call_status' => $this->teacher_on_call_status,
            'call_status' => $this->call_status,
            'price_per_minute' => $this->remuneration_amount_for_counseling_student,

            // ⭐ Rating system
            'rating' => round($approvedReviews->avg('student_rating') ?? 0, 1),
            'total_reviews' => $approvedReviews->count(),
        ];
    }
}
