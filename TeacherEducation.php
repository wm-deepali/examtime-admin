<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherEducation extends Model
{
    protected $table = 'teacher_education';
    protected $fillable = [
        'teacher_id',
        'qualification',
        'passing_year',
        'college_name',
        'education_document',
    ];
}
