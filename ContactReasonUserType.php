<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
class ContactReasonUserType extends Model
{
    protected $fillable = ['contact_reason_id', 'user_type'];

    public function reason()
    {
        return $this->belongsTo(ContactReason::class);
    }
}
