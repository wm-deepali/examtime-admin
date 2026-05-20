<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Disclaimer extends Model
{
    use SoftDeletes;
    
    protected $fillable=[
        'content',
    ];
}
