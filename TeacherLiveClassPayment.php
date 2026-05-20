<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherLiveClassPayment extends Model
{
    protected $fillable = [
        'teacher_id',
        'total_billed_live_classes',
        'total_billed_amount',
        'live_class_ids',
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