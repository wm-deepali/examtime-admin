<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactEnquiry extends Model
{
    // use SoftDeletes;
    protected $table ='contact_us_enquiries';
    protected $fillable = [
        'full_name',
        'mobile_number',
        'email_id',
        'request_for',
        'detail',
        'others'
    ];
}
