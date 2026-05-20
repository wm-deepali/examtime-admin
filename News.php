<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class News extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'news_type',
        'image',
        'short_description',
        'long_description',
        'link_url',
        'pdf_file',
        'slug',
        'status',
    ];
}
