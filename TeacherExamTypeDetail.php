<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherExamTypeDetail extends Model
{
    protected $fillable = [
        'teacher_id',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'subject_id',
        'parent_exam_category_id',
        'exam_category_id',
    ];
    public function teacher()
    {
        return $this->belongsTo('App\Teacher','teacher_id','id');
    }
}
