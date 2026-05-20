<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PreviousYearTestPackage extends Model
{
    protected $fillable = [
        'test_package_code',
        'language',
        'exam_type',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'name',
        'test_type',
        'cost',
        'discount',
        'cost_after_discount',
        'final_cost',
        'validity',
        'total_number_of_tests',
        'number_of_attempt_allowed',
        'reshuffle_allowed',
        'show_as_featured',
        'image',
        'video',
        'show_as_popular',
        'feature',
        'status',
        'disabled',
        'previous_year',
    ];

    public function package_details()
    {
        return $this->hasMany('App\PreviousYearTestPackageDetail');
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
}
