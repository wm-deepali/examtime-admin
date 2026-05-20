<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UpcomingExamState extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'upcoming_exam_id',
        'state_id',
    ];
}
