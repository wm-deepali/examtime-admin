<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CookiePolicy extends Model
{
    use HasFactory;
    protected $table = 'cookie_policies';
    protected $fillable=[
        'content',
    ];
}
