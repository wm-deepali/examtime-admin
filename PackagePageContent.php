<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PackagePageContent extends Model
{
    protected $fillable = [
        'exam_type',
        'board_id',
        'course_id',
        'name',
        'heading',
        'heading_tag',
        'sub_heading',
        'image',
        'description',
        'status',
    ];
}