<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentPackageTest extends Model
{
    protected $fillable = [
        'student_id',
        'studentpackage_id',
        'studentpackagedetail_id',
        'test_language',
        'purchase_type',
        'paper_type',
        'previous_year',
        'exam_type',
        'year',
        'competitive_commission_id',
        'exam_category_id',
        'competitive_topic_ids',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'questioncategory',
        'subject_id',
        'testpackage_id',
        'test_series_id',
        'test_id',
        'name',
        'duration',
        'test_level_id',
        'total_questions',
        'total_marks',
        'test_instruction_id',
        'result_date_time',
        'test_solution_url',
        'test_result_system',
        'testmode',
        'cost',
        'discount',
        'cost_after_discount',
        'pdf_cost',
        'pdf',
        'security_mode',
        'question_shuffling',
        're_attempt_allowed',
        're_attempt_number',
        'calculator_allowed',
        'equation_from_browser',
        'has_negative_marks',
        
        'question_type_mcq',
        'number_of_questions_mcq',
        'positive_marks_per_question_mcq',
        'negative_marks_per_question_mcq',
        'question_type_mca',
        'number_of_questions_mca',
        'positive_marks_per_question_mca',
        'negative_marks_per_question_mca',
        'question_type_digit_numeric',
        'number_of_questions_digit_numeric',
        'positive_marks_per_question_digit_numeric',
        'negative_marks_per_question_digit_numeric',
        'question_type_passage',
        'number_of_questions_passage',
        'positive_marks_per_question_passage',
        'negative_marks_per_question_passage',
        'question_type_reasoning',
        'number_of_questions_reasoning',
        'positive_marks_per_question_reasoning',
        'negative_marks_per_question_reasoning',
        'question_type_true_false',
        'number_of_questions_true_false',
        'positive_marks_per_question_true_false',
        'negative_marks_per_question_true_false',
        'purchasing_type',
        'is_previous',
        'test_validity',
        'test_activation_date',
        'test_expiry_date',
        'test_status',
        'positive_marks_per_question_fill_in_the_blank',
        'negative_marks_per_question_fill_in_the_blank',
        'number_of_questions_fill_in_the_blank',
        'question_type_fill_in_the_blank',
        'invoice_url',
        'test_attempt_number',
        'section_details',
        'has_section',
    ];

    public function studentpackage()
    {
        return $this->belongsTo('App\Studentpackage');
    }
    public function competitive_commission(){
        return $this->belongsTo(CompetitiveCommission::class,'competitive_commission_id','id');
    }
     public function eaxamcategory(){
        return $this->belongsTo(ExamCategory::class,'exam_category_id','id');
    }
    public function test()
    {
        return $this->belongsTo('App\Test','test_id','id');
    }
    public function testseries()
    {
        return $this->belongsTo('App\TestSeries','test_series_id','id');
    }
     public function studenttests()
    {
        return $this->hasOne('App\StudentTest','id','student_package_test_id');
    }
    public function studentpackagedetail()
    {
        return $this->hasOne('App\Studentpackagedetail','id','studentpackagedetail_id');
    }
    public function studentpackagetestquestion()
    {
        return $this->hasMany('App\StudentPackageTestQuestion','student_package_test_id','id');
    }
}
