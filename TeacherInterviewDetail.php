<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherInterviewDetail extends Model
{
    protected $table = 'teacher_interview_details';
    protected $fillable = [
        'teacher_id',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'subject_id',
        'parent_exam_category_id',
        'competitive_commission_id',
        'exam_category_id',
    ];

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }

    public function board()
    {
        return $this->belongsTo('App\Board');
    }

    public function grade()
    {
        return $this->belongsTo('App\Grade');
    }

    public function university()
    {
        return $this->belongsTo('App\University');
    }

    public function course()
    {
        return $this->belongsTo('App\Course');
    }

    public function semester()
    {
        return $this->belongsTo('App\Semester');
    }

    public function subject()
    {
        return $this->belongsTo('App\Subject');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function parent_exam_category()
    {
        return $this->belongsTo('App\ExamCategory','parent_exam_category_id');
    }
}