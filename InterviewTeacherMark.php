<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class InterviewTeacherMark extends Model
{
    protected $table = 'interview_teacher_marks';

    protected $fillable = [
        'interview_id',
        'student_id',
        'teacher_id',
        'marks',
        'remarks'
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

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }
}