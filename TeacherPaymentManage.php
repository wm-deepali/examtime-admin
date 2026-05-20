<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherPaymentManage extends Model
{
    use HasFactory;
    protected $table = 'teacher_payment_manages';
    protected $fillable = [
        'teacher_id',
        'question_id',
        'testpaper_id',
        'liveclass_id',
        'oncall_id',
        'interview_id',
        'payment_status',
        'payment_date',
        'payment_method',
        'payment_for_start_date',
        'payment_for_end_date',
        'transaction_id',
        'remarks',
        'status',
        'amount',
    ];

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }
}