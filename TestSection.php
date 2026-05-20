<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'test_id',
        'name',
        'description',
        'total_questions',
        'questions_to_attempt',
        'total_marks',

        'has_question_type_mcq',
        'number_of_questions_mcq',
        'positive_marks_per_question_mcq',
        'negative_marks_per_question_mcq',
        'question_generated_by_mcq',
        'mcq_question_ids',
        'number_of_questions_mcq_details',

        'has_question_type_mca',
        'number_of_questions_mca',
        'positive_marks_per_question_mca',
        'negative_marks_per_question_mca',
        'question_generated_by_mca',
        'mca_question_ids',
        'number_of_questions_mca_details',

        'has_question_type_digit_numeric',
        'number_of_questions_digit_numeric',
        'positive_marks_per_question_digit_numeric',
        'negative_marks_per_question_digit_numeric',
        'question_generated_by_digit_numeric',
        'digit_numeric_question_ids',
        'number_of_questions_digit_numeric_details',

        'has_question_type_true_false',
        'number_of_questions_true_false',
        'positive_marks_per_question_true_false',
        'negative_marks_per_question_true_false',
        'question_generated_by_true_false',
        'true_false_question_ids',
        'number_of_questions_true_false_details',

        'has_question_type_reasoning',
        'number_of_questions_reasoning',
        'positive_marks_per_question_reasoning',
        'negative_marks_per_question_reasoning',
        'question_generated_by_reasoning',
        'reasoning_question_ids',
        'number_of_questions_reasoning_details',

        'has_question_type_passage',
        'number_of_questions_passage',
        'positive_marks_per_question_passage',
        'negative_marks_per_question_passage',
        'question_generated_by_passage',
        'passage_question_ids',
        'number_of_questions_passage_details',
    ];

    public function test()
    {
        $this->belongsTo('App\Test');
    }
}
