<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class RoleGroupType extends Model
{
    protected $fillable = [
        'role_group_id',
        'role_type',
    ];
}
