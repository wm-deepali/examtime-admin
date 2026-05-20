<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeoSetting extends Model
{
    use HasFactory;
    protected $table = 'seo_settings';
    protected $fillable=[
        'data'
    ];
     protected $casts = [
        'data' => 'array', // Ensure the data attribute is cast to an array
    ];
}
