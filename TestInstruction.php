<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestInstruction extends Model
{
    use HasFactory;

    protected $fillable = [
        'competitive_commission_id',
        'exam_category_id',
        'exam_type',
        'name',
        'instruction',
        'disabled',
        'status'
    ];
    
    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }
    
    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }
}
