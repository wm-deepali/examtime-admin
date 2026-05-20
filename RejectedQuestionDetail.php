<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RejectedQuestionDetail extends Model
{
    use HasFactory;
    protected $table = 'rejected_question_details';
    protected $fillable=[
        'question_id',
        'question',
        'answer',
        'option_a',
        'option_b',
        'option_c',
        'option_d'
    ];
}
