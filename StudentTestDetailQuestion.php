<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentTestDetailQuestion extends Model
{
    use SoftDeletes;
    protected $table = 'studenttestdetailquestions';
    protected $fillable = [
        'studenttestdetail_id',
        'question',
        'optiona',
        'optionb',
        'optionc',
        'optiond',
        'answer',
        'answer_format',
        'marks_assigned_by',
        'remarks',
        'teacher_uploaded',
        'admin_uploaded',
        'final_uploaded_file',
        'answergiven',
        'marks',
        'max_marks',
        'question_id',
    ];
}
