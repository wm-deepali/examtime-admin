<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class InterviewTeacherPayment extends Model
{
    protected $fillable = [
        'interview_id',
        'teacher_id',
        'amount',
        'status',
        'payment_mode',
        'transaction_number',
        'payment_release_date',
    ];

    public function interview()
    {
        return $this->belongsTo(InterviewScheduleDetailTeacher::class, 'interview_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }
}