<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentTestCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'test_code',
    ];
}
