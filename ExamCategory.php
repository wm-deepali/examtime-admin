<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ExamCategory extends Model
{
    use SoftDeletes , HasFactory;
    
    protected $fillable = [
        'parent_id',
        'competitive_commission_id',
        'name',
        'slug',
        'image',
        'flag_name',
        'flag_color',
        'remark',
        'title',
        'short_description',
        'show_as_popular',
        'meta_title',
        'meta_keyword',
        'meta_description',
        'disabled',
        'status',
        'popularexam',
        'interview',
        'content',
        'heading1',
        'heading2',
        'heading3',
        'heading4',
        'heading5',
        'subtitle1',
        'subtitle2',
        'subtitle3',
        'subtitle4',
        'subtitle5',
        'button_txt',
        'button_pdf',
        'eligibility_criteria',
        'overview',
        'rating',
        'student_enrolled',
    ];
 protected $casts = [
        'rating' => 'string',
    ];
    public function parent() 
    {
        return $this->belongsTo('App\ExamCategory','parent_id','id');
    }

    public function allParents()
    {
        $parents = collect([$this]);
        $parent = $this->parent;
        while(!is_null($parent)) {
            $parents->push($parent);
            $parent = $parent->parent;
        }
        return $parents;

        // $parents = new Collection();
        // foreach ($this->parent as $parent) {
        //     $parents->push($parent);
        //     $parents = $parents->merge($parent->allParents());
        // }
        // return $parents;
    }

    public function childs()
    {
        return $this->hasMany('App\ExamCategory','parent_id','id');
    }

    public function active_childs()
    {
        return $this->hasMany('App\ExamCategory','parent_id','id')->where('status','active');
    }

    public function childcategories()
    {
        return $this->hasMany('App\ExamCategory','parent_id','id')->with('childs');
    }

    public function getAllChildren ()
    {
        $categories = new Collection();
        foreach ($this->childs as $category) {
            $categories->push($category);
            $categories = $categories->merge($category->getAllChildren());
        }
        return $categories;
    }

    public function competitive_commission()
    {
        return $this->belongsTo('App\CompetitiveCommission');
    }

    public function upcoming_exams()
    {
        return $this->hasMany('App\UpcomingExam');
    }

    public function test_series_categories()
    {
        return $this->hasMany('App\TestSeriesCategory');
    }
public function test_series()
    {
        return $this->hasMany('App\TestSeries');
    }
    public function test()
    {
        return $this->hasMany('App\Test');
    }
    public function active_test_series_categories()
    {
        return $this->hasMany('App\TestSeriesCategory')->where('status','active');
    }

    public function series_contents() {
        return $this->hasMany('App\TestSeriesPageContent');
    }
}