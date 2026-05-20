<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CompetitiveTopic extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'competitive_commission_id',
        'exam_category_id',
        'name',
        'disabled',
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

    public function parent()
    {
        return $this->belongsTo('App\CompetitiveTopic', 'parent_id');
    }

    public function childs()
    {
        return $this->hasMany('App\CompetitiveTopic','parent_id','id');
    }

    public function childTopics()
    {
        return $this->hasMany('App\CompetitiveTopic','parent_id','id')->with('childs');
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
    
    public function children()
    {
        return $this->hasMany(CompetitiveTopic::class, 'parent_id', 'id')
            ->where('status', 'active')
            ->where('disabled', 'no')
            ->with('children'); // recursive relationship
    }
    
    
     public function active_tests()
    {
        return $this->hasMany('App\Test','competitive_topic_ids','id');
        // return $this->hasMany(Test::class, 'id')
        //     ->where('status', 'active')
        //     ->whereRaw("FIND_IN_SET(?, competitive_topic_ids)", [$this->id]);
    }
}
