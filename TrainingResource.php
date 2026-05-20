<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TrainingResource extends Model
{
    protected $fillable = [
        'exam_type',
        'exam_category_id',
        'board_id',
        'grade_id',
        'university_id',
        'short_description',
        'content',
        'course_id',
        'title',
        'type',
        'pdf',
        'video',
        'link',
        'disabled',
        'status',
        'mode',
    ];
     public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory','exam_category_id','id');
    }
}
