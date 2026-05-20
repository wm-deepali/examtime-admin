<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class VideoCallMethod extends Model
{
    protected $table = 'video_call_method';
    protected $fillable = [
        'type',
        'agora',
        'zoom',
        
    ];

  
}