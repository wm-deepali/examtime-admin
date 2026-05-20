<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestPackageDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'test_package_id',
        'test_level_id',
        'test_id',
        'is_previous',
    ];

    public function test_package()
    {
        return $this->belongsTo('App\TestPackage');
    }

    public function test_level()
    {
        return $this->belongsTo('App\TestLevel');
    }

    public function test()
    {
        return $this->belongsTo('App\Test');
    }
}
