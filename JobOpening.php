<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobOpening extends Model
{
    protected $table='job_openings';
   protected $fillable = [
        'post_name',
        'number_of_openings',
        'job_location',
        'job_type',
        'opening_at',
        'min_salary',
        'max_salary',
        'interview_method',
        'educational_qualification',
        'min_experience',
        'job_description',
        'status',
    ];
    
    
}
