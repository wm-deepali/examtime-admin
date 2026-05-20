<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Introduction extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'title',
        'video_code',
        'content',
        'image',
        'button_name',
        'button_link',
    ];
}
