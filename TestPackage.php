<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_code',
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
        'data_details',
    ];

    public function test_package_details()
    {
        return $this->hasMany('App\TestPackageDetail');
    }

    public function free_tests()
    {
        return $this->belongsToMany('App\Test','test_package_details')->where('test_mode','free');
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
