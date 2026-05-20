<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Newsletter extends Model
{
    use SoftDeletes;
    
    protected $fillable=[
        'title',
        'description',
        'status',
    ];

    public function images()
    {
        return $this->hasMany('App\Newsletterimage');
    }
}