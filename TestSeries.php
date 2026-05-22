<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TestSeries extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'parent_test_series_id',
        'version_number',
        'is_current_version',
        'test_series_code',
        'language',
        'competitive_commission_id',
        'exam_category_id',
        'test_series_category_id',
        'name',
        'slug',
        'test_type',
        'cost',
        'discount',
        'cost_after_discount',
        'final_price',
        'validity',
        'show_as_popular',
        'total_number_of_tests',
        'number_of_attempt_allowed',
        'reshuffle_allowed',
        'description',
        'image',
        'video',
        'status',
        'disabled',
        'data_details',
        'testmode',
        'rating',
        'student_enrolled',
        'display_student_count'
    ];

    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function test_series_category()
    {
        return $this->belongsTo('App\TestSeriesCategory');
    }
    public function test_level()
    {
        return $this->belongsTo('App\TestLevel', 'test_level_id', 'id');
    }

    public function test_series_details()
    {
        return $this->hasMany('App\TestSeriesDetail');
    }

    public function tests()
    {
        return $this->belongsToMany('App\Test', 'test_series_details');
    }

    public function free_tests()
    {
        return $this->belongsToMany('App\Test', 'test_series_details')->where('testmode', 'free');
    }
    protected $casts = [
        'rating' => 'string',
    ];
}
