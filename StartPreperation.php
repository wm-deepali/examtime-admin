<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StartPreperation extends Model
{ 
    protected $table = 'start_preparations';
    protected $fillable = [
        'background_color',
        'heading',
        'short_description',
        'button_name',
        'button_link',
        'icon',
        'status',
    ];
}
