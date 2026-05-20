<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingPageWidget extends Model
{
    use HasFactory;
protected $table = 'landing_page_widgets';
    protected $fillable = [
        'heading',
        'content',
        'image',
    ];
    
   
}
