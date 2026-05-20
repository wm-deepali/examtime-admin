<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompetitiveCommissionTab extends Model
{
    use HasFactory;
        protected $table='competitve_commissions_tab';
    protected $fillable = [
        'competitive_comission_id', 
        'tab_name', 
        'content'
    ];

    

    public function competitive_comission()
    {
        return $this->hasMany('App\CompetitiveCommission');
    }
    
    public function test_series()
    {
        return $this->hasMany('App\TestSeries','competitive_commission_id','id')->where('status','active')->inRandomOrder();
    }
}
