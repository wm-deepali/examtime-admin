<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CouponDetail extends Model
{
    protected $fillable = [
        'coupon_id',
        'university_id',
        'exam_category_id',
        'board_id',
    ];

    public function coupon()
    {
        return $this->belongsTo('App\Coupon');
    }

    public function university()
    {
        return $this->belongsTo('App\University');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function board()
    {
        return $this->belongsTo('App\Board');
    }
}