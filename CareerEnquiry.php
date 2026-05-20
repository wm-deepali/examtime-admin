<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CareerEnquiry extends Model
{
    protected $table='career_enquiries';
    protected $fillable = [
        'full_name',
        'mobile_number',
        'email',
        'post_applied',
        'experience',
        'status',
        'gender',
        'date_of_birth',
        'educational_qualification',
        'experience_years',
        'full_address',
        'country',
        'state',
        'city',
        'pin_code',
        'cv_thumbnail',
        'cv_file'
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
