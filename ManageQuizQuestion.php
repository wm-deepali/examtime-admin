<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManageQuizQuestion extends Model
{
    protected $table = 'manage_quiz_questions';
    protected $fillable = [
        'quiz_id','question','option_a','option_b','option_c','option_d','option_e','answer','solution'
    ];
}
