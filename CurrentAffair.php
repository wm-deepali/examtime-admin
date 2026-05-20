<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CurrentAffair extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'title',
        'image',
        'short_description',
        'long_description',
        'link_url',
        'slug',
        'status',
        'date',
        'meta_title',
        'meta_keyword',
        'meta_description',
        'canonical_url',
    ];
}
