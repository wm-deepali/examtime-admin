<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class StudentLiveClassBooking extends Model
{
   
    protected $table='student_live_class_booking';
    protected $fillable=[
        'student_id',
        'class_id',
        'order_id',
       
        
    ];
        public function studentorder(){
        return $this->belongsTo(LiveClassMembershipStudent::class,'order_id','id');
    }
    public function student()
    {
        return $this->belongsTo('App\Student');
    }
    public function liveclass()
    {
        return $this->belongsTo('App\LiveClassScheduleMain','class_id','id');
    }
    
}
