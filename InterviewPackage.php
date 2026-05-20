<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Str;
class InterviewPackage extends Model
{
    protected $table = 'interview_packages';
    protected $fillable = [
        'package_code',
        'language',
        'exam_type',
        'exam_category_id',
        'competitive_commission_id',
        'competitive_topic_ids',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'name',
        'duration',
        'cost',
        'discount',
        'cost_after_discount',
        'gst_enabled',
        'total_hour',
        'no_of_interview',
        'description',
        'status',
        'image',
        'slug',
        'what_you_will_learn',
        'inclusions',
    'highlights',
    'features',
    'display_student_count'
    ];

protected $casts = [
    'features' => 'array',
];

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }
    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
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
    public function setNameAttribute($value)
{
    $this->attributes['name'] = $value; // Set the title as is
    $this->attributes['slug'] = Str::slug($value); // Set the slug
}
}
