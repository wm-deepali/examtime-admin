<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactReason extends Model
{
    use SoftDeletes;

    protected $fillable = ['reason', 'status'];

    public function userTypes()
    {
        return $this->hasMany(ContactReasonUserType::class);
    }

    public function scopeForUser($query, $userType)
    {
        return $query->whereHas('userTypes', function($q) use ($userType) {
            $q->where('user_type', $userType);
        });
    }
}

