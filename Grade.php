<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Grade extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'name',
        'image',
        'slug',
        'description',
        'status',
    ];

    public function boards() {
        return $this->belongsToMany('App\Board', 'board_grades');
    }

    public function subjects()
    {
        return $this->hasMany('App\Subject');
    }

    public function subjectsByBoard($board)
    {
        return $this->subjects()->where('board_id',$board)->get();
    }
}