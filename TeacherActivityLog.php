<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherActivityLog extends Model
{
    protected $fillable = [
        'teacher_id',
        'activity',
        'description',
        'ip_address',
        'busy_reason',
        'status',
        'student_id',
    ];
    
    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }
    public function student()
    {
        return $this->belongsTo('App\Student');
    }
}