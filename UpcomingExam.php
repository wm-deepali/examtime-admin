<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UpcomingExam extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
         'competitive_commission_id',
        'exam_category_id',
        'name',
        'start_date',
        'exam_date',
        'end_date',
        'detail',
        'link_url',
        'link_text',
        'examination_level',
        'status',
        'short_description',
        'all_time_open',
    ];

    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function states() {
        return $this->belongsToMany('App\State', 'upcoming_exam_states');
    }

}