<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermissionSetting extends Model
{
    use HasFactory;
    protected $table = 'permission_setting';
    protected $fillable=[
        'name',
        'agora',
        'zoom',
    ];
}
