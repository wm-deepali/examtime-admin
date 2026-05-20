<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LiveClassConsultation extends Model
{
    protected $fillable = [
        'heading',
        'sub_heading',
        'image',
        'content',
        'video',
    ];
}
