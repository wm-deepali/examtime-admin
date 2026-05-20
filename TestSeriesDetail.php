<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TestSeriesDetail extends Model
{   
    protected $fillable = [
        'test_series_id',
        'test_level_id',
        'test_id',
        'is_previous',
        'test_level_type',
    ];

    public function testlevel()
    {
        return $this->belongsTo('App\TestLevel');
    }
    public function test()
    {
        return $this->belongsTo('App\Test');
    }
}
