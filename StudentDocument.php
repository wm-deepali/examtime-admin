<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    protected $fillable = [
        'student_id',
        'name',
        'document',
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }
}
