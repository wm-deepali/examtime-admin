<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpCentre extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'image',
        'address',
        'mobile_number',
        'email',
        'status',
    ];
}
