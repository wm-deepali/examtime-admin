<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Newsletterimage extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'newsletter_id',
        'image',
    ];
}
