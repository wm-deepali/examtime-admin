<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherOnCallReview extends Model
{
    use HasFactory;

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
        return $this->belongsTo('App\Student');
    }

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }

    public function student_teacher_on_call_live_streaming()
    {
        return $this->belongsTo('App\StudentTeacherOnCallLiveStreaming');
    }
}
