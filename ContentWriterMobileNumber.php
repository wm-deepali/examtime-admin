<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ContentWriterMobileNumber extends Model
{
    protected $table = 'contentwriter_mobilenumbers';
    protected $fillable = [
        'mobile_number',
        'otp',
        'status'
    ];
}
