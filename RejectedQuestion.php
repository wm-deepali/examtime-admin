<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RejectedQuestion extends Model
{
    use SoftDeletes , HasFactory;
    protected $table = 'rejected_questions';
    protected $fillable = [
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
        'has_instruction',
        'has_option_e',
        'has_solution',
        'question_type',
        'language',
        'instruction',
        'image',
        'question',
        'answer',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'option_e',
        'solution',
        'passage_question_type',
        'answer_format',
        'has_year',
        'year',
        'teacher_id',
        'marked_for_approval',
        'is_approved',
        'approval_date',
        'payable_amount',
        'payment_status',
        'payment_mode',
        'payment_release_date',
        'disabled',
        'reason',
        'question_created_for',
        'status',
    ];

    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }

    public function competitive_topic()
    {
        return $this->belongsTo('App\CompetitiveTopic');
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

    public function topic()
    {
        return $this->belongsTo('App\Topic');
    }

    public function question_details()
    {
        return $this->hasMany('App\RejectedQuestionDetail','question_id','id');
    }

    public function test_level()
    {
        return $this->belongsTo('App\TestLevel');
    }

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }
}