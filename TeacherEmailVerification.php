<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherEmailVerification extends Model {
    protected $fillable = ['email','otp','status'];
}
