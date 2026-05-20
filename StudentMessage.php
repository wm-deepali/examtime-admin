<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentMessage extends Model
{
    protected $fillable = [
        'student_id',
        'title',
        'content',
        'attachment',
        'delivery_report',
        'is_read'
    ];
}
