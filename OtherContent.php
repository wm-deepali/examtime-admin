<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtherContent extends Model
{
    use HasFactory;
    protected $table = 'other_contents';
    protected $fillable=[
        'data'
    ];
     protected $casts = [
        'data' => 'array', // Ensure the data attribute is cast to an array
    ];
}
