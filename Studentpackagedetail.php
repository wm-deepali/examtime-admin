<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Studenttest;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Studentpackagedetail extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'student_id',
        'studentpackage_id',
        'test_series_id',
        'testpackage_id',
        'package_type',
        'package_language',
        'exam_type',
        'university_id',
        'course_id',
        'semester_id',
        'board_id',
        'grade_id',
        'competitive_commission_id',
        'exam_category_id',
        'test_series_category_id',
        'package_name',
        'package_image',
        'package_description',
        'package_cost',
        'package_discount',
        'package_discount_amount',
        'package_cost_after_discount',
        'total_number_of_tests',
        'number_of_attempt_allowed',
        'reshuffle_allowed',
        'package_validity',
        'package_activation_date',
        'package_expiry_date',
        'package_status',
        'data_details',
    ];

    public function student_package_tests()
    { 
        return $this->belongsTo('App\StudentPackageTest');
    }
    public function studentpackagetests()
    {
        return $this->hasMany('App\StudentPackageTest','studentpackagedetail_id','id');
    }
    public function student_package()
    {
        return $this->belongsTo('App\Studentpackage','studentpackage_id','id');
    }

    public function test()
    {
        return $this->belongsTo('App\Test');
    }
    public function eaxamcategory()
    {
        return $this->belongsTo('App\ExamCategory','exam_category_id','id');
    }
    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission','competitive_commission_id','id');
    }

    public function checktestgiven($studentpackage_id,$test_id)
    {
        return Studenttest::where('student_id',Auth::guard('student')->user()->id)->where('studentpackage_id',$studentpackage_id)->where('test_id',$test_id)->where('teststatus','submitted')->first() ? True : False;
    }

    public function checktestrunning($studentpackage_id,$test_id)
    {
        return Studenttest::where('student_id',Auth::guard('student')->user()->id)->where('studentpackage_id',$studentpackage_id)->where('test_id',$test_id)->where('teststatus','!=','submitted')->first();
    }
}