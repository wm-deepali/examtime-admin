<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeamCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'sub_title',
        'status',
    ];

    public function teams()
    {
        return $this->hasMany('App\Team');
    }
}