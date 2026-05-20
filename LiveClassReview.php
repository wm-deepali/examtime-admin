<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiveClassReview extends Model
{
    use HasFactory;
    protected $table = 'live_class_reviews';
    protected $fillable = [
        'student_teacher_on_call_live_streaming_id',
        'student_id',
        'teacher_id',
        'student_rating',
        'student_review',
        'teacher_rating',
        'teacher_review',
        'is_approved',
    ];


    public function student()
{
    return $this->belongsTo(Student::class);
}

public function teacher()
{
    return $this->belongsTo(Teacher::class);
}

public function liveClass()
{
    return $this->belongsTo(LiveClassSchedule::class,
        'student_teacher_on_call_live_streaming_id');
}

}
