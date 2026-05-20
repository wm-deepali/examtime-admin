<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LiveClassAssignmentSubmission extends Model
{
    protected $fillable = [
        'live_class_id',
        'student_id',
        'file',
        'remarks',
        'teacher_pdf'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function liveclass()
    {
        return $this->belongsTo(LiveClassSchedule::class,'live_class_id');
    }
}
