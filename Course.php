<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;

    protected $fillable=[
        'university_id',
        'name',
        'slug',
        'code',
        'logo',
        'description',
        'status',
    ];

    public function subjects()
    {
        return $this->hasMany('App\Subject');
    }

    public function university()
    {
        return $this->belongsTo('App\University');
    }

    public function semesters() {
        return $this->belongsToMany('App\Semester', 'course_semesters');
    }

    public function package_contents() {
        return $this->hasMany('App\PackagePageContent');
    }
}