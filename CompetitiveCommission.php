<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitiveCommission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'title',
        'slug',
        'short_description',
        'image',
        'meta_title',
        'meta_keyword',
        'meta_description',
        'canonical_url',
        'status',
        'interview',
        'overview',
        'detail',
        'key_highlights',
        'show_as_premium',
        'button_txt',
        'button_pdf',
        'button_type',
        'button_link',
        'features1_button_name',
        'features1_button_type',
        'features1_button_pdf',
        'features1_button_link',
        'features1_heading',
        'features1_short_description',
        'features2_short_description',
        'features3_button_name',
        'features3_button_type',
        'features3_button_pdf',
        'features3_button_link',
        'features3_detail_content',
        'features3_image',
        'features_title1',
        'features_title2',
        'features_title3',
        'order',
        'interview_max_marks',
        'interview_min_marks'
    ];

    public function active_parent_exam_categories()
    {
        return $this->hasMany('App\ExamCategory')->whereNull('parent_id')->where('status','active');
    }
    
    public function live_class_packages()
    {
        return $this->hasMany('App\LiveClassPackage','competitive_commission_id','id')->where('status','active')->where('show_on_home_page','yes');
    }

    public function exam_categories()
    {
        return $this->hasMany('App\ExamCategory');
    }
    
    public function competitive_comission_tab()
    {
        return $this->hasMany('App\CompetitiveCommissionTab','competitive_comission_id','id');
    }
    
    public function test_series()
    {
        return $this->hasMany('App\TestSeries','competitive_commission_id','id')->where('status','active')->inRandomOrder();
    }
}
