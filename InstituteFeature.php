<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InstituteFeature extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'heading',
        'content',
        'image',
    ];
}
