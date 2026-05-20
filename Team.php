<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_category_id',
        'name',
        'image',
        'title',
        'designation',
        'description',
        'status',
    ];
    public function team_category()
    {
        return $this->belongsTo('App\TeamCategory','team_category_id');
    }
}