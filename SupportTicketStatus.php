<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SupportTicketStatus extends Model
{
    protected $fillable = [
        'name',
        'condition',
        'remark',
        'status',
    ];
}