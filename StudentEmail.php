<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentEmail extends Model
{
    protected $fillable = [
        'student_id',
        'subject',
        'message',
        'delivery_report',
    ];
}
