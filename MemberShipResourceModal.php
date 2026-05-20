<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberShipResourceModal extends Model
{
    use SoftDeletes;
    protected $table = 'membership_resources';
    protected $fillable = [
        'title',
        'price',
        'time',
        'maximum_resource_use',
        'status',
        'image',
        'maximum_per_day_download',
        'unlimited',
    ];
}
