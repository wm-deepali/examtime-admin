<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PreviousYearTestSeries extends Model
{
    protected $fillable = [
        'test_series_code',
        'language',
        'exam_type',
        'competitive_commission_id',
        'exam_category_id',
        'test_series_category_id',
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
        'description',
        'status',
        'disabled',
        'previous_year',
    ];

    public function package_details()
    {
        return $this->hasMany('App\PreviousYearTestSeriesDetail');
    }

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
    public function test_series_details()
    {
        return $this->hasMany('App\PreviousYearTestSeriesDetail','previous_year_test_series_id','id');
    }

}