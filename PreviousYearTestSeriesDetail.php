<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PreviousYearTestSeriesDetail extends Model
{
    protected $fillable = [
        'previous_year_test_series_id',
        'test_level_id',
        'test_id',
    ];

    public function test()
    {
        return $this->belongsTo('App\Test');
    }
}
