<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class College extends Model
{
    protected $fillable = [
        'university_id',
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

    public function university() {
        return $this->belongsTo('App\University');
    }

    public function state() {
        return $this->belongsTo('App\State');
    }

    public function city() {
        return $this->belongsTo('App\City');
    }
}
