<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Testimonial extends Model
{
    use SoftDeletes;
    
    protected $fillable=[
        'name',
        'content',
        'image',
        'title',
        'status',
        'rating',
        'designation',
        'email',
        'mobile_number',
    ];
}
