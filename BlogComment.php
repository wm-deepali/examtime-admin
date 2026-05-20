<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BlogComment extends Model
{
    protected $fillable=[
        'user_id',
        'blog_id',
        'comment',
        'status'
    ];
    
    public function user()
    {
        return $this->belongsTo('App\Student', 'user_id');
    }
    
    public function blog()
    {
        return $this->belongsTo('App\Blog','blog_id');
    }

}