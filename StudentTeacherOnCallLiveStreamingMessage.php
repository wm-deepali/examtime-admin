<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentTeacherOnCallLiveStreamingMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_teacher_on_call_live_streaming_id',
        'student_id',
        'teacher_id',
        'student_name',
        'teacher_name',
        'message_by',
        'message',
        'attachment',
    ];
}