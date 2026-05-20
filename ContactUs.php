<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactUs extends Model
{
    use HasFactory;

    protected $fillable=[
        'page_title',
        'company_name',
    ];
    
    public function contact_us_addresses()
    {
        return $this->hasMany('App\ContactUsAddress');
    }
}
