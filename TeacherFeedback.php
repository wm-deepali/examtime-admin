<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TeacherFeedback extends Model
{
    use HasFactory;

 protected $table = 'teacher_feedbacks';
    protected $fillable = [
        'teacher_id',
        'rating',
        'feedback',
        'status',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
