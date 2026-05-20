<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LiveClassSchedule extends Model
{
    protected $table = 'live_class_schedules';

    protected $fillable = [
        'teacher_id',
        'start_time',
        'end_time',
        'date',
        'status',
        'schedule_id',
        'live_stream_order_number',
        'room_uuid',
        'teacher_uid',
        'teacher_screen_share_uid',
        'call_status',
        'day_name',
        'topic_name',
        'reason',
        'whiteboard_room_uuid',
        'assignment_file',
        'live_started_at',
         'total_in_minutes',
    'teacher_remuneration_amount_payable',
    'teacher_payment_status',
    'payment_release_date',
    'teacher_remuneration_type',
    'teacher_remuneration_amount',
    ];

    protected $casts = [
    'live_started_at' => 'datetime',
];

    /*
    |--------------------------------------------------------------------------
    | BASIC RELATIONS
    |--------------------------------------------------------------------------
    */

    public function teacher()
    {
        return $this->belongsTo('App\Teacher','teacher_id','id');
    }

    public function course()
    {
        return $this->belongsTo('App\Course');
    }

    public function semester()
    {
        return $this->belongsTo('App\Semester');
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

    /*
    |--------------------------------------------------------------------------
    | EXAM STRUCTURE
    |--------------------------------------------------------------------------
    */

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory','exam_category_id','id');
    }

    public function exam_subcategory()
    {
        return $this->belongsTo('App\ExamCategory','exam_subcategory_id','id');
    }

    public function exam_comission()
    {
        return $this->belongsTo('App\CompetitiveCommission','competitive_commission_id','id');
    }

    public function subjects()
    {
        return $this->belongsTo('App\CompetitiveTopic','subject','id');
    }

    /*
    |--------------------------------------------------------------------------
    | CLASSROOM & SCHEDULE
    |--------------------------------------------------------------------------
    */

    // Classroom info (Schedule Main)
    public function schedulemain()
    {
        return $this->belongsTo('App\LiveClassScheduleMain','schedule_id','id');
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENTS
    |--------------------------------------------------------------------------
    */

    /**
     * Students ENROLLED in this classroom
     * (enrollment stored via package_id)
     */
    /**
 * Students ENROLLED in this classroom
 */
public function studentpackage()
{
    return $this->hasManyThrough(
        LiveClassMembershipStudent::class,
        LiveClassScheduleMain::class,
        'id',          // schedule main PK
        'package_id',  // FK in membership table
        'schedule_id', // FK in schedules table
        'package_id'   // package_id in schedule main
    )
    ->whereNull('live_class_membership_student.deleted_at') // ignore soft deleted
    ->where('live_class_membership_student.status', 'active') // active memberships
    ->where(function ($q) {
        $q->where('live_class_membership_student.payment_status', 'paid')
          ->orWhereNull('live_class_membership_student.payment_status');
    })
    ->groupBy('live_class_membership_student.student_id'); // remove duplicates
}


    /**
     * Students who ATTENDED this session
     */
    public function studentjoined()
    {
        return $this->hasMany(
            StudentLiveClassScheduleBooking::class,
            'live_class_id',
            'id'
        );
    }
    
    public function submissions()
{
    return $this->hasMany(
        LiveClassAssignmentSubmission::class,
        'live_class_id'
    );
}

}
