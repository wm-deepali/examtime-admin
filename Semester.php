<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'code',
        'status',
    ];

    public function subjects()
    {
        return $this->hasMany('App\Subject');
    }

    public function subjectsByCourse($course)
    {
        return $this->subjects()->where('course_id',$course)->get();
    }

    public function courses() {
        return $this->belongsToMany('App\Course', 'course_semesters');
    }
}
