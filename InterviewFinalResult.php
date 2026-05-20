<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class InterviewFinalResult extends Model
{
    protected $table = 'interview_final_results';

    protected $fillable = [
        'interview_id',
        'student_id',
        'average_marks',
        'admin_remarks',
        'status'
    ];

    /* ================= RELATIONSHIPS ================= */

    public function interview()
    {
        return $this->belongsTo(InterviewScheduleDetailTeacher::class, 'interview_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}