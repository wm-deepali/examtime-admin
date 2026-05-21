<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Test extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'parent_test_id',
        'version_number',
        'is_current_version',
        'test_code',
        'language',
        'test_type',
        'paper_type',
        'previous_year',
        'generate_pdf',
        'pdf_cost',
        'exam_type',
        'competitive_commission_id',
        'exam_category_id',
        'competitive_topic_ids',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'subject_id',
        'name',
        'duration',
        'test_level_id',
        'total_questions',
        'total_marks',
        'test_instruction',
        'test_result_system',
        'testmode',
        'cost',
        'discount',
        'cost_after_discount',
        'final_cost',
        'question_shuffling',
        'allow_re_attempt',
        'number_of_re_attempt_allowed',
        'has_negative_marks',
        'has_section',
        'number_of_sections',
        'is_sell_direct',
        'total_questions_mcq',
        'total_marks_mcq',
        'total_questions_mca',
        'total_marks_mca',
        'total_questions_digit_numeric',
        'total_marks_digit_numeric',
        'total_questions_true_false',
        'total_marks_true_false',
        'total_questions_reasoning',
        'total_marks_reasoning',
        'total_questions_passage',
        'total_marks_passage',
        'total_questions_fill_in_the_blank',
        'total_marks_fill_in_the_blank',
        'non_section_details',
        'section_details',
        'question_marks_details',
        'validity',
        'image',
        'video',
        'disabled',
        'negative_marks_per_question',
        'status',
        'positive_marks_per_question_mcq',
        'negative_marks_per_question_mcq',
        'positive_marks_per_question_mca',
        'negative_marks_per_question_mca',
        'positive_marks_per_question_digit_numeric',
        'negative_marks_per_question_digit_numeric',
        'positive_marks_per_question_passage',
        'negative_marks_per_question_passage',
        'positive_marks_per_question_reasoning',
        'negative_marks_per_question_reasoning',
        'positive_marks_per_question_true_false',
        'negative_marks_per_question_true_false',
        'positive_marks_per_question_fill_in_the_blank',
        'negative_marks_per_question_fill_in_the_blank',
        'cost_after_free_limit',
        'cost_discount_after_free_limit',
        'cost_after_free_limit_discount',
        'final_cost_after_free_limit',
        'pdf_cost_after_free_limit',
    ];

    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function board()
    {
        return $this->belongsTo('App\Board');
    }

    public function grade()
    {
        return $this->belongsTo('App\Grade');
    }

    public function university()
    {
        return $this->belongsTo('App\University');
    }

    public function course()
    {
        return $this->belongsTo('App\Course');
    }

    public function semester()
    {
        return $this->belongsTo('App\Semester');
    }

    public function subject()
    {
        return $this->belongsTo('App\Subject');
    }

    public function test_sections()
    {
        return $this->hasMany('App\TestSection');
    }

    public function test_section_details()
    {
        return $this->hasMany('App\TestSectionDetail');
    }

    public function test_details()
    {
        return $this->hasMany('App\TestDetail');
    }

    public function test_level()
    {
        return $this->belongsTo('App\TestLevel');
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class,'test_section_details');
    }

    public function multiple_choice_questions()
    {
        return $this->belongsToMany(Question::class,'test_section_details')->where('question_type','multiple_choice');
    }

    public function multiple_answer_questions()
    {
        return $this->belongsToMany(Question::class,'test_section_details')->where('question_type','multiple_answer');
    }

    public function digit_numeric_questions()
    {
        return $this->belongsToMany(Question::class,'test_section_details')->where('question_type','digit_numeric');
    }

    public function passage_questions()
    {
        return $this->belongsToMany(Question::class,'test_section_details')->where('question_type','passage');
    }

    public function reasoning_subjective_questions()
    {
        return $this->belongsToMany(Question::class,'test_section_details')->where('question_type','reasoning_subjective');
    }

    public function true_false_questions()
    {
        return $this->belongsToMany(Question::class,'test_section_details')->where('question_type','true_false');
    }
    
    public function getEffectivePrice($freeAttemptExists = false)
    {
        if ($freeAttemptExists && $this->testmode == "free") {
            $cost = $this->cost_after_free_limit;
            $discount = $this->cost_discount_after_free_limit;
            $costAfterDiscount = $this->cost_after_free_limit_discount;

            
        } else {
            $cost = $this->cost;
            $discount = $this->discount;
            $costAfterDiscount = $this->cost_after_discount;
        }

        return [
            'cost' => (float) $cost,
            'discount' => (float) $discount,
            'cost_after_discount' => (float) $costAfterDiscount
        ];
    }

    
}