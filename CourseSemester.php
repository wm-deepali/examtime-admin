<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CourseSemester extends Model
{
    protected $fillable = [
        'university_id',
        'course_id',
        'semester_id',
    ];
}
