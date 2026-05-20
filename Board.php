<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Board extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'name',
        'slug',
        'status',
    ];

    public function grades() {
        return $this->belongsToMany('App\Grade', 'board_grades');
    }

    public function package_contents() {
        return $this->hasMany('App\PackagePageContent');
    }
}