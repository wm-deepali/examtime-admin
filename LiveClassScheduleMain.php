<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LiveClassScheduleMain extends Model
{
    protected $table = 'live_class_schedule_main';
    protected $fillable = [
        'competitive_commission_id',
        'exam_category_id',
        'exam_subcategory_id',
        'subject',
        'package_id',
        'classroom_name',
        'description',
        'class_start_time',
        'class_end_time',
        'no_of_students_allowed',
        'no_of_students_joined',
        'status',
        'batch_start',
        'batch_end',
        'class_type',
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
    public function exam_subcategory()
    {
        return $this->belongsTo('App\ExamCategory','exam_subcategory_id','id');
    }
public function exam_comission()
    {
        return $this->belongsTo('App\CompetitiveCommission','competitive_commission_id','id');
    }
    public function semester()
    {
        return $this->belongsTo('App\Semester');
    }
    public function teacher()
    {
        return $this->belongsTo('App\Teacher','teacher_id','id');
    }
    public function package()
    {
        return $this->belongsTo('App\LiveClassPackage','package_id','id');
    }
    
    public function studentpackage(){
        return $this->hasMany(LiveClassMembershipStudent::class,'package_id','package_id');
    }
    public function liveclassschedule(){
        return $this->hasMany(LiveClassSchedule::class,'schedule_id','id');
    }
    public function subjects()
    {
        return $this->belongsTo('App\CompetitiveTopic','subject','id');
    }
    public function studentbooked(){
        return $this->hasMany(StudentLiveClassBooking::class,'class_id','id');
    }
}
