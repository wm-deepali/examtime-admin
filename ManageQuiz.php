<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManageQuiz extends Model
{
    protected $table = 'manage_quiz';
    protected $fillable = [
        'title','description','status','image','slug','schedule_date'
    ];
    
    public function questions(){
        return $this->hasMany(ManageQuizQuestion::class,'quiz_id','id');
    }
}
