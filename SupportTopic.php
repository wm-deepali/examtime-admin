<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupportTopic extends Model
{
    use SoftDeletes;   // <-- Add this line

    protected $fillable = [
        'contact_reason_id',
        'name',
        'created_for',
        'status',
    ];

    protected $dates = ['deleted_at'];  // Optional (for date casting)

    public function reason()
    {
        return $this->belongsTo(ContactReason::class, 'contact_reason_id');
    }
}
