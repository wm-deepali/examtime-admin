<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PreviousYearTestPackageDetail extends Model
{
    protected $fillable = [
        'previous_year_test_package_id',
        'test_level_id',
        'test_id',
    ];

    public function test()
    {
        return $this->belongsTo('App\Test');
    }
}
