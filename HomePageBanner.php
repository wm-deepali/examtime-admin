<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomePageBanner extends Model
{
    use HasFactory;
        
        protected $table = 'homepage_banners';
    protected $fillable = [
        'heading',
        'short_description',
        'image',
        'button_name',
        'button_link',
    ];
    
    
}
