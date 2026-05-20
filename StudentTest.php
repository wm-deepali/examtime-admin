<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentTest extends Model
{
    protected $fillable = [
        'student_id',
        'studentpackage_id',
        'studentpackagedetail_id',
        'student_package_test_id',
        'test_uuid',
        'test_code',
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
        'admin_test_solution_url',
        'teacher_test_solution_url',
        'test_result_system',
        'testmode',
        'cost',
        'discount',
        'cost_after_discount',
        'pdf_cost',
        'pdf',
        'shuffled_question_ids',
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
        'attempt_number',
        'start_time',
        'end_time',
        'total_time',
        'test_status',
        'result_status',
        'result_check_status',
        'manual_check_required',
        'teacher_id',
        'result_generated_date',
        'payable_amount',
        'payment_status',
        'payment_mode',
        'payment_release_date',
        'positive_marks_per_question_fill_in_the_blank',
        'negative_marks_per_question_fill_in_the_blank',
        'number_of_questions_fill_in_the_blank',
        'question_type_fill_in_the_blank',
        'section_details',
        'has_section',
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }
     public function competitive_commission(){
        return $this->belongsTo(CompetitiveCommission::class,'competitive_commission_id','id');
    }

    public function test_series_category()
    {
        return $this->belongsTo('App\TestSeriesCategory');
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

    public function test()
    {
        return $this->belongsTo('App\Test');
    }

    public function student_test_result()
    {
        return $this->hasOne('App\StudentTestResult');
    }

    public function test_level()
    {
        return $this->belongsTo('App\TestLevel');
    }

    public function test_instruction()
    {
        return $this->belongsTo('App\TestInstruction');
    }


    public function student_test_details()
    {
        return $this->hasMany('App\StudentTestDetail');
    }

    public function mcq_student_test_details()
    {
        return $this->hasMany('App\StudentTestDetail')->where('questiontype','singlequestion');
    }

    public function mca_student_test_details()
    {
        return $this->hasMany('App\StudentTestDetail')->where('questiontype','multiplequestion');
    }

    public function digit_numeric_student_test_details()
    {
        return $this->hasMany('App\StudentTestDetail')->where('questiontype','digitnumeric');
    }

    public function reasoning_student_test_details()
    {
        return $this->hasMany('App\StudentTestDetail')->where('questiontype','reasoningsubjective');
    }

    public function true_false_student_test_details()
    {
        return $this->hasMany('App\StudentTestDetail')->where('questiontype','truefalse');
    }

    public function passage_student_test_details()
    {
        return $this->hasMany('App\StudentTestDetail')->where('questiontype','passage');
    }

    public function scopeAttempted($query)
    {
        return $query->where('status','attempted');
    }

    public function scopeNotattempted($query)
    {
        return $query->where('status','not_attempted');
    }

    public function scopeTotalcorrect($query)
    {
        return $query->whereColumn('answer_given','answer');
    }

    public function scopeTotalincorrect($query)
    {
        return $query->whereColumn('answer_given','!=','answer');
    }

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }
    public function student_test_details_document()
    {
        return $this->hasMany('App\StudentTestDetail')->where('document_answer_given', '!=', " ");
    }
    
}