<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestLevel extends Model
{
    use HasFactory;

    protected $fillable=[
        'exam_type',
        'name',
        'disabled',
        'status',
    ];
}
