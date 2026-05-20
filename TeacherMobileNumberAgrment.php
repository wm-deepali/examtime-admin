<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherMobileNumberAgrment extends Model
{
    protected $table = 'teacher_mobilenumbers_agrm';
    protected $fillable = [
        'mobile_number',
        'otp',
        'status'
    ];
}
