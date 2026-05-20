<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherExamCategoryDetail extends Model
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
}
