<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class GstSetting extends Model
{
    protected $fillable = [
        'id',
        'sgst',
        'cgst',
        'igst',
        'admin_charges',
        'other_charges',
        'tds_with_pan',
        'tds_without_pan',
        'is_gst_apply',
    ];
}
