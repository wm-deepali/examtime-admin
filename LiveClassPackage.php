<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Str;
class LiveClassPackage extends Model
{
    protected $table = 'live_class_packages';
    protected $fillable = [
        'package_code',
        'exam_subcategory_id',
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
        'no_of_classes',
        'description',
        'what_you_will_learn',
        'demo_class_limit',
        'status',
        'image',
        'slug',
        'short_description',
        'short_term',
        'batch_start',
        'batch_end',
        'demo_link',
        'inclusions',
        'key_highlights',
        'subject_details',
        'subject',
        'meta_title',
        'meta_keyword',
        'meta_description',
        'canonical_url',
        'class_type',
        'show_on_home_page',
        'display_student_count'
    ];
     protected $casts = [
        'subject_details' => 'array', 
    ];
    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }
     public function exam_subcategory()
    {
        return $this->belongsTo('App\ExamCategory','exam_subcategory_id');
    }
    public function subjects()
    {
        return $this->belongsTo('App\CompetitiveTopic','subject');
    }
    
    public function commission()
    {
        return $this->belongsTo('App\CompetitiveCommission','competitive_commission_id');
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
