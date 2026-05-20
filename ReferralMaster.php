<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ReferralMaster extends Model
{
    protected $fillable = [
        'sender_amount',
        'sender_first_order_required',
        'receiver_amount',
        'receiver_first_order_required',
        'status',
    ];
}
