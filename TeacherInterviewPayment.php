<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherInterviewPayment extends Model
{
    protected $fillable = [
        'teacher_id',
        'total_interviews',
        'total_billed_amount',
        'interview_ids',
        'payment_mode',
        'transaction_number',
        'payment_release_date',
        'payment_for_week_start',
        'payment_for_week_end',
        'teacher_payment_status',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}