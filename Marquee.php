<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Marquee extends Model
{

    protected $table ='marquee';
    
    protected $fillable = [
        'title',
        'type',
        'content',
        'pdf', 
        'link',
        'status',
    ];
}
