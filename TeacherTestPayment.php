<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherTestPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'total_billed_tests',
        'total_billed_amount',
        'student_test_ids',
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