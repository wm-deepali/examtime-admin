<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FreeResourceModal extends Model
{
    protected $table = 'free_resources';
    protected $fillable = [
        'free_user_per_day_download_limit',
        'free_user_max_dwnload_limit',
        'free_user_unlimited_download',
        'paid_user_per_day_download_limit',
        'paid_user_max_dwnload_limit',
        'paid_user_unlimited_download',
    ];
}
