<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use SoftDeletes;
    
    protected $fillable=[
        'coupon_for',
        'coupon_code',
        'discount_type',
        'discount',
        'max_discount',
        'max_discount',
        'status',
        'remark',
        'active_from',
        'active_till',
        'subtotal_range_begin',
        'subtotal_range_end',
        'limit_number_of_use',
        'max_number_of_use',
        'number_of_use_remaining',
        'number_used',
        'max_number_of_use_per_user',
        'exam_type',
        'university_ids',
        'exam_category_ids',
        'board_ids',
    ];

    public function coupon_details()
    {
        return $this->hasMany('App\CouponDetail');
    }
}
