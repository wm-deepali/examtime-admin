<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class StudentLiveClassScheduleBooking extends Model
{
   
    protected $table='student_live_class_schedule_bookings';
    protected $fillable=[
        'student_id',
        'live_class_id',
        'status',
        // 'booking_status',
        'order_id',
        'package_id',
        'join_at',
        'next_join_at',
        'leave_at',
        'total_time_joined',
        'location',
        'device_name',
        'ip',
        'watch_time',
        'total_live_class_time',
        'teacher_id',
       
        
    ];
        public function studentorder(){
        return $this->belongsTo(LiveClassMembershipStudent::class,'order_id','id');
    }
    public function liveclass(){
        return $this->belongsTo(LiveClassSchedule::class,'live_class_id','id');
    }
    public function packages(){
        return $this->belongsTo(LiveClassPackage::class,'package_id','id');
    }
    public function student()
    {
        return $this->belongsTo('App\Student');
    }
    public function teacher()
    {
        return $this->belongsTo('App\Teacher','teacher_id','id');
    }
    
}
