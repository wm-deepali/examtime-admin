<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'rated_for',
        'rating',
        'content',
        'status',
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }
}
