<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Blog extends Model
{
    use SoftDeletes;
    protected $fillable=[
        'title',
        'posted_by',
        'short_description',
        'long_description',
        'slug',
        'image',
        'status',
        'meta_title',
        'meta_keyword',
        'meta_description',
        'canonical_url',
    ];
    
    
    public function comments()
    {
        return $this->hasMany(BlogComment::class)->where('status', 'active');
    }
}
