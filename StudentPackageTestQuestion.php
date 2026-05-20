<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentPackageTestQuestion extends Model
{
    protected $fillable = [
        'student_id',
        'studentpackage_id',
        'studentpackagedetail_id',
        'student_package_test_id',
        'exam_type',
        'competitive_commission_id',
        'exam_category_id',
        'competitive_topic_id',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'subject_id',
        'topic_id',
        'test_level_id',
        'haveinstruction',
        'haveoptione',
        'havesolution',
        'havepassage',
        'questiontype',
        'questionlanguage',
        'instruction',
        'question',
        'passagecode',
        'column1option',
        'column2option',
        'answer',
        'answera',
        'answerb',
        'answerc',
        'answerd',
        'answere',
        'optiona',
        'optionb',
        'optionc',
        'optiond',
        'optione',
        'solution',
        'passagequestiontype',
        'answer_format',
        'has_year',
        'year',
        'positive_mark',
        'negative_mark',
        'question_id',
    ];
}