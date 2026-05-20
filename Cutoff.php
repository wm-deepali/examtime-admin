<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class Cutoff extends Model
{
   
    protected $table='cutoffs';
    protected $fillable = [
        'competitive_commission_id',
        'cast_category_id',
        'mark',
        'out_of',
        'year',
    ];
    public function casts()
    {
        return $this->belongsTo(CastCategory::class, 'cast_category_id');
    }
    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }
}
