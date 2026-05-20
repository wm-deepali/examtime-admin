<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Notification extends Model
{
   
    protected $table='notifications';
    protected $fillable=[
        'student_id',
        'type',
        'message',
        'status',
        'read_at',
        'content',
        'subject',
        'email_send',
        'link',
       
        
    ];

    
}
