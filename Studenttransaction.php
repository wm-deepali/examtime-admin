<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Studenttransaction extends Model
{
    use SoftDeletes;
    
    protected $fillable=[
        'student_id',
        'amount',
        'purpose',
        'type',
        'transaction_number',
        'status'
    ];
}
