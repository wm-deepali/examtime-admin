<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentWelcomeBonus extends Model
{
    protected $fillable = ['amount', 'is_active'];
}
