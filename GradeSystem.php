<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeSystem extends Model
{
    use HasFactory;

    protected $fillable=[
        'grade',
        'from_percentage',
        'to_percentage',
        'status',
        'board_type',
    ];
}
