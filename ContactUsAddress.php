<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactUsAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'contact_us_id',
        'email',
        'contact_number',
        'whatsapp_number',
        'map',
        'address_heading',
        'address',
    ];
}
