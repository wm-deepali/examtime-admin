<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InstituteFeatureDetail extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'title',
        'url',
        'image',
        'status',
    ];
}
