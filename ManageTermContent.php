<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManageTermContent extends Model
{
    protected $table = 'manage_term_content';
    protected $fillable = [
        'content',
    ];
}
