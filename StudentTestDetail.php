<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentTestDetail extends Model
{   
    protected $fillable = [
        'student_test_id',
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
        'has_year',
        'year',
        'answer_given',
        'answer_format',
        'audio_answer_given',
        'video_answer_given',
        'document_answer_given',
        'image_answer_given',
        'answer_status',
        'status',
        'start_time',
        'end_time',
        'time_taken',
        'marks',
        'positive_mark',
        'max_marks',
        'max_negative_marks',
        'negative_mark',
        'reasoningsubjectivenote',
        'question_id',
        'remark',
        'marks_assigned_by',
        'teacher_uploaded',
        'admin_uploaded',
        'final_uploaded_file',
        'edited_at',
    ];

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

    public function student_test_detail_questions()
    {
        return $this->hasMany('App\StudentTestDetailQuestion','studenttestdetail_id','id');
    }
}