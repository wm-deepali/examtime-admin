<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    protected $fillable = [
        'board_id',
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

    public function board() {
        return $this->belongsTo('App\Board');
    }

    public function state() {
        return $this->belongsTo('App\State');
    }

    public function city() {
        return $this->belongsTo('App\City');
    }
}
