<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;


class StudentOtp extends Model
{
    protected $fillable = [
        'input',
        'otp',
        'expires_at',
    ];

    protected $dates = ['expires_at'];
}
