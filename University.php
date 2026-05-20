<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class University extends Model
{
    protected $fillable = [
        'name',
        'code',
        'slug',
        'image',
        'email',
        'contact',
        'description',
        'state_id',
        'city_id',
        'address',
        'meta_title',
        'meta_tag',
        'meta_description',
        'status',
    ];

    public function courses()
    {
        return $this->hasMany('App\Course');
    }

    public function state() {
        return $this->belongsTo('App\State');
    }

    public function city() {
        return $this->belongsTo('App\City');
    }
}