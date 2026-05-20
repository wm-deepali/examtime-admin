<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookDemoContent extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'title',
        'sub_title',
        'feature_title',
        'feature_sub_title',
        'feature_1_title',
        'feature_1_content',
        'feature_2_title',
        'feature_2_content',
        'feature_3_title',
        'feature_3_content',
        'heading',
        'content',
        'image',
    ];
}
