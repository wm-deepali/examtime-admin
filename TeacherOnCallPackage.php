<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherOnCallPackage extends Model
{
    protected $fillable = [
        'package_code',
        'language',
        'exam_type',
        'exam_category_id',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'name',
        'cost_per_minute',
        'cost',
        'discount',
        'cost_after_discount',
        'gst_enabled',
        'total_minutes',
        'description',
        'has_live_chat',
        'has_live_streaming',
        'status',
    ];

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function board()
    {
        return $this->belongsTo('App\Board');
    }

    public function grade()
    {
        return $this->belongsTo('App\Grade');
    }

    public function university()
    {
        return $this->belongsTo('App\University');
    }

    public function course()
    {
        return $this->belongsTo('App\Course');
    }

    public function semester()
    {
        return $this->belongsTo('App\Semester');
    }
}
