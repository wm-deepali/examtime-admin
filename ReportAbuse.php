<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReportAbuse extends Model
{
    protected $table='report_abuses';
   protected $fillable = [
        'full_name',
        'email',
        'mobile_number',
        'evidence_url',
        'status',
        'company',
        'full_address',
        'country',
        'state',
        'city',
        'pin_code',
        'describe_abuse',
        'screenshot'
    ];
     public function states()
    {
        return $this->belongsTo('App\State','state');
    }

    public function citys()
    {
        return $this->belongsTo('App\City','city');
    }
    public function countrys()
    {
        return $this->belongsTo('App\Country','country');
    }
    
}
