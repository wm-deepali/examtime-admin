<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class InterviewSchedule extends Model
{
    protected $table = 'interview_schedules';
    protected $fillable = [
        'commision_id',
        'teacher_id',
        // 'start_time',
        // 'end_time',
        // 'date',
        'status',
        'title',
        'package_id',
        // 'image',
        // 'description',
        // 'exam_type',
        // 'live_stream_order_number',
        // 'room_uuid',
        // 'teacher_uid',
        // 'teacher_screen_share_uid',
        // 'call_status',
        // 'student_id',
        // 'booking_status',
    ];

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }
    public function competitive_comission()
    {
        return $this->belongsTo('App\CompetitiveCommission','commision_id','id');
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
    public function teacher()
    {
        return $this->belongsTo('App\Teacher','teacher_id','id');
    }
    public function package()
    {
        return $this->belongsTo('App\InterviewPackage','package_id','id');
    }
    public function interviewscheduledetailteacher()
    {
        return $this->hasMany('App\InterviewScheduleDetailTeacher','schedule_id','id');
    }
    public function studentpackage(){
        return $this->hasMany(LiveClassMembershipStudent::class,'package_id','package_id');
    }
}
