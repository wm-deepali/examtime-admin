<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhyUs extends Model
{
    use HasFactory;
    protected $table = 'why_us';
    protected $fillable=[
        'data'
    ];
     protected $casts = [
        'data' => 'array', // Ensure the data attribute is cast to an array
    ];
}
