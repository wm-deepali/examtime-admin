<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentTeacherOnCallLiveStreamingPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'total_billed_minutes',
        'total_billed_amount',
        'student_teacher_on_call_live_streaming_ids',
        'total_calls',
        'payment_mode',
        'transaction_number',
        'payment_release_date',
        'payment_for_week_start',
        'payment_for_week_end',
        'teacher_payment_status',
    ];

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }
}
