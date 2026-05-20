<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentTestAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_type',
        'student_id',
        'package_id',
        'test_id',
        're_attempt_allowed',
        're_attempt_number',
        'attempted_number',
        'is_free_limit_use',
    ];

    
}