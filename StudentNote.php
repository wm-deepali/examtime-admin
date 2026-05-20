<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentNote extends Model
{
    protected $table = 'student_notes';
    protected $fillable = [
        'student_id',
        'resource_id',
        'title',
        'content'
    ];
}
