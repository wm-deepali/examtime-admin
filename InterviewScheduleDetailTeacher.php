<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class InterviewScheduleDetailTeacher extends Model
{
    protected $table = 'interview_schedules_teacher_detail';
    protected $fillable = [
        'commision_id',
        'schedule_id',
        'interview_schedules_detail',
        'start_time',
        'end_time',
        'date',
        'no_of_teacher_in_pannel',
        'teacher_id',
        'live_stream_order_number',
        'room_uuid',
        'teacher_uid',
        'teacher_screen_share_uid',
        'call_status',
        'student_id',
        'booking_status',
        'package_id',
        'order_id',
        'total_in_minutes',
        'teacher_remuneration_amount_payable',
        'call_started_at',
        
        // ✅ NEW FIELDS (student tracking)
    'student_join_at',
    'student_last_join_at',
    'student_leave_at',
    'student_watch_time',
    'student_total_joins',
    'student_ip',
    'student_device',
    'is_screen_sharing',
    'screen_sharing_by'
    ];
    
    protected $casts = [
    'student_join_at' => 'datetime:H:i:s',
    'student_last_join_at' => 'datetime:H:i:s',
    'student_leave_at' => 'datetime:H:i:s',
    'call_started_at' => 'datetime',
    'is_screen_sharing' => 'boolean',
];

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }
    public function exam_comission()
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
    public function student()
    {
        return $this->belongsTo('App\Student','student_id','id');
    }
    public function package()
    {
        return $this->belongsTo('App\InterviewPackage','package_id','id');
    }
    
    public function studentpackage(){
        return $this->hasMany(InterviewMembershipStudent::class,'package_id','package_id');
    }
    public function studentorder(){
        return $this->belongsTo(InterviewMembershipStudent::class,'order_id','id');
    }
    public function interviewschedule()
    {
        return $this->belongsTo('App\InterviewSchedule','schedule_id');
    }
    
    public function reviews()
{
    return $this->hasMany(
        \App\InterviewReview::class,
        'student_teacher_on_call_live_streaming_id',
        'id'
    );
}

public function teacherMarks()
{
    return $this->hasMany(\App\InterviewTeacherMark::class, 'interview_id');
}

public function finalResult()
{
    return $this->hasOne(\App\InterviewFinalResult::class, 'interview_id');
}

public function teacherPayments()
{
    return $this->hasMany(\App\InterviewTeacherPayment::class, 'interview_id');
}

}
