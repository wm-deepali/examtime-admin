<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TestSeriesPageContent extends Model
{
    protected $fillable = [
        'exam_type',
        'competitive_commission_id',
        'exam_category_id',
        'name',
        'heading',
        'heading_tag',
        'sub_heading',
        'image',
        'description',
        'status',
    ];
}
