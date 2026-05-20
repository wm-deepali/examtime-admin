<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentQuiz extends Model
{
    protected $table = 'student_quizs';
    protected $fillable = [
        'student_id','title','description','status','slug','correct_question_count','incorrect_question_count','percentage_correct','percentage_incorrect',
        'not_attempted_question_count','percentage_not_attempted','total_time_taken','mark_obtained','max_mark','pass_mark','time_in_minutes','no_of_attempt',
        'total_attempted','status'
    ];
    
    public function questions(){
        return $this->hasMany(StudentQuizQuestion::class,'quiz_id','id');
    }
    
    public function student()
    {
        return $this->belongsTo('App\Student');
    }
}
