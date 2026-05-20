<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaPressRelease extends Model
{
    protected $fillable = [
        'title','content','image','status'
    ];
}