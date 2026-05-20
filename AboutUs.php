<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AboutUs extends Model
{
    use HasFactory;
    
    protected $fillable=[
        'heading',
        'short_description',
        'detail_content',
        'image',
        'title1',
        'title2',
        'title3',
        'title4',
        'value1',
        'value2',
        'value3',
        'value4',
        'tab1_name',
        'tab2_name',
        'tab3_name',
        'tab4_name',
        'tab5_name',
        'detail_content1',
        'detail_content2',
        'detail_content3',
        'detail_content4',
        'detail_content5'
    ];
}
