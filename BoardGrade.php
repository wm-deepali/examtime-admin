<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class BoardGrade extends Model
{
    protected $fillable = [
        'board_id',
        'grade_id',
    ];
}
