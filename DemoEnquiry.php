<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DemoEnquiry extends Model
{
    protected $table='demo_enquiries';
    protected $fillable=[
        'competitive_comission_id',
        'full_name',
        'mobile_number',
        'email',
        'demo_for',
        'detail',
    ];
    
    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission','competitive_comission_id','id');
    }
    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory','exam_category_id','id');
    }
}
