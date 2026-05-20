<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CallbackRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'date_time',
        'request_type',
        'full_name',
        'mobile_number',
        'email_id',
        'detail',
        'user_type'
    ];
}
