<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpCentreInformation extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'mobile_number',
        'office_timing',
        'email',
        'location',
        'map'
    ];
}
