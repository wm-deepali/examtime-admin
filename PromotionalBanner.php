<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionalBanner extends Model
{
    use HasFactory;
        
        protected $table = 'promotional_banners';
        protected $fillable = [
            'heading',
            'text',
            'image',
            'link'
        ];
    
    
}