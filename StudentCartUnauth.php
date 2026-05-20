<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentCartUnauth extends Model
{
    protected $table = 'student_carts_unauth';
    protected $fillable = [
        'device_id',
        'type',
        'name',
        'image',
        'description',
        'validity',
        'testpackage_id',
        'test_series_id',
        'test_id',
        'university_id',
        'course_id',
        'semester_id',
        'board_id',
        'grade_id',
        'competitive_commission_id',
        'exam_category_id',
        'test_series_category_id',
        'previous_year_test_package_id',
        'previous_year_test_series_id',
        'cost',
        'discount',
        'cost_after_discount',
        'previous_year',
        'data_details',
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }
}