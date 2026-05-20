<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class CastCategory extends Model
{
   
    protected $table='cast_categories';
    protected $fillable = [
        'name'
    ];
    public function cutoffs()
    {
        return $this->hasMany(Cutoff::class, 'cast_category_id');
    }
}
