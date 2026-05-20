<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class Topic extends Model
{
    use SoftDeletes;

    protected $fillable=[
        'topic_by',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'subject_id',
        'parent_id',
        'name',
        'disabled',
        'status'
    ];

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

    public function parent()
    {
        return $this->belongsTo('App\Topic', 'parent_id');
    }

    public function childs()
    {
        return $this->hasMany('App\Topic','parent_id','id');
    }

    public function childcategories()
    {
        return $this->hasMany('App\Topic','parent_id','id')->with('childs');
    }

    public function getAllChildren ()
    {
        $topics = new Collection();
        foreach ($this->childs as $topic) {
            $topics->push($topic);
            $topics = $topics->merge($topic->getAllChildren());
        }
        return $topics;
    }
}