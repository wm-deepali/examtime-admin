<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class RoleGroup extends Model
{
    protected $fillable = [
        'name',
        'permission',
        'status',
    ];
}
