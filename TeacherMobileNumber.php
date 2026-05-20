<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherMobileNumber extends Model
{
    protected $table = 'teacher_mobilenumbers';
    protected $fillable = [
        'mobile_number',
        'otp',
        'status'
    ];
}
