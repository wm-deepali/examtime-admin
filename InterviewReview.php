<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InterviewReview extends Model
{
    use HasFactory;
    protected $table = 'interview_reviews';
    protected $fillable = [
        'student_teacher_on_call_live_streaming_id',
        'student_id',
        'teacher_id',
        'student_rating',
        'student_review',
        'teacher_rating',
        'teacher_review',
        'is_approved',
        'admin_review'
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }

    public function interview()
    {
        return $this->belongsTo('App\InterviewScheduleDetailTeacher', 'student_teacher_on_call_live_streaming_id', 'id');
    }
}
