<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DemoClass extends Model
{
    protected $table='demo_class';
    protected $fillable=[
        'competitive_comission_id',
        'exam_category_id',
        'title',
        'image',
        'duration',
        'youtube_url',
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
