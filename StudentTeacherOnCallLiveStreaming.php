<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentTeacherOnCallLiveStreaming extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'teacher_id',
        'student_teacher_on_call_package_id',
        'live_stream_order_number',
        'start_time',
        'end_time',
        'total_in_seconds',
        'total_in_minutes',
        'remaining_minutes',
        'room_uuid',
        'teacher_uid',
        'teacher_screen_share_uid',
        'call_status',
        'teacher_remuneration_type',
        'teacher_remuneration_amount',
        'teacher_remuneration_amount_payable',
        'payment_mode',
        'payment_release_date',
        'teacher_payment_status',
        'student_query',
        'query_image',
        'exam_category_id',
        'exam_subcategory_id',
        'deducted_minutes',
        'billing_paused',
        'billing_paused_at',
        'total_paused_seconds',
    ];

protected $casts = [
        'billing_paused' => 'boolean',
        'billing_paused_at' => 'datetime',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];
    
    public function student()
    {
        return $this->belongsTo('App\Student');
    }

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }

    public function student_teacher_on_call_package()
    {
        return $this->belongsTo('App\StudentTeacherOnCallPackage');
    }

    public function teacher_on_call_review()
    {
        return $this->hasOne('App\TeacherOnCallReview');
    }
}
