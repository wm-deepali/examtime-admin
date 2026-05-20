<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamFeature extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'heading',
        'content',
        'title_1',
        'image_1',
        'title_2',
        'image_2',
        'title_3',
        'image_3',
        'title_4',
        'image_4',
    ];
}
