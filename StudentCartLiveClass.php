<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentCartLiveClass extends Model
{
    protected $fillable = [
        'student_id',
        'package_id',
        'mrp',
        'price',
        'discount',
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }
    public function package()
    {
        return $this->belongsTo('App\LiveClassPackage','package_id','id');
    }
}