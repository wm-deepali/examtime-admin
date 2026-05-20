<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentTestResult extends Model
{
    protected $fillable=[
        'student_id',
        'studentpackage_id',
        'studentpackagedetail_id',
        'student_package_test_id',
        'student_test_id',
        'total_questions',
        'total_marks',
        'total_attempted',
        'total_not_attempted',
        'total_correct',
        'total_incorrect',
        'total_marks_obtained',
        'total_marks_deducted',
        'total_final_marks',
        'percentage_obtained',
        
        'number_of_questions_mcq',
        'total_attempted_mcq',
        'total_not_attempted_mcq',
        'total_correct_mcq',
        'total_incorrect_mcq',
        'total_marks_obtained_mcq',

        'number_of_questions_mca',
        'total_attempted_mca',
        'total_not_attempted_mca',
        'total_correct_mca',
        'total_incorrect_mca',
        'total_marks_obtained_mca',

        'number_of_questions_digit_numeric',
        'total_attempted_digit_numeric',
        'total_not_attempted_digit_numeric',
        'total_correct_digit_numeric',
        'total_incorrect_digit_numeric',
        'total_marks_obtained_digit_numeric',

        'number_of_questions_passage',
        'total_attempted_passage',
        'total_not_attempted_passage',
        'total_correct_passage',
        'total_incorrect_passage',
        'total_marks_obtained_passage',

        'number_of_questions_reasoning',
        'total_attempted_reasoning',
        'total_not_attempted_reasoning',
        'total_correct_reasoning',
        'total_incorrect_reasoning',
        'total_marks_obtained_reasoning',

        'number_of_questions_true_false',
        'total_attempted_true_false',
        'total_not_attempted_true_false',
        'total_correct_true_false',
        'total_incorrect_true_false',
        'total_marks_obtained_true_false',
        'position',
        'result_info',
        'number_of_questions_fill_in_the_blank',
        'total_attempted_fill_in_the_blank',
        'total_not_attempted_fill_in_the_blank',
        'total_correct_fill_in_the_blank',
        'total_incorrect_fill_in_the_blank',
        'total_marks_obtained_fill_in_the_blank',
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }

    public function student_package()
    {
        return $this->belongsTo('App\Studentpackage');
    }

    public function student_package_test()
    {
        return $this->belongsTo('App\StudentPackageTest');
    }

    public function student_test()
    {
        return $this->belongsTo('App\StudentTest');
    }
}