<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentPackageTestQuestionDetail extends Model
{
    protected $table ='student_package_test_question_details';
    protected $fillable = [
        'student_package_test_question_id',
        'question',
        'answer',
        'optiona',
        'optionb',
        'optionc',
        'optiond',
        'positive_mark',
        'negative_mark',
        'question_id',
    ];
}
