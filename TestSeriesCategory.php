<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TestSeriesCategory extends Model
{
    use SoftDeletes , HasFactory;
    
    protected $fillable = [
        'competitive_commission_id',
        'exam_category_id',
        'name',
        'slug',
        'image',
        'remark',
        'show_as_popular',
        'meta_title',
        'meta_keyword',
        'meta_description',
        'disabled',
        'status',
    ];

    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function test_series()
    {
        return $this->hasMany('App\TestSeries');
    }

    public function active_test_series()
    {
        return $this->hasMany('App\TestSeries')->where('status','active');
    }
}
