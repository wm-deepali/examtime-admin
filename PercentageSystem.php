<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PercentageSystem extends Model
{
    use HasFactory;

    protected $fillable=[
        'division',
        'from_percentage',
        'to_percentage',
        'status'
    ];
}
