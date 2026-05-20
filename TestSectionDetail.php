<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestSectionDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'test_id',
        'test_section_id',
        'question_id'
    ];

    public function test()
    {
        return $this->belongsTo('App\Test');
    }

    public function test_section()
    {
        return $this->belongsTo('App\TestSection');
    }

    public function question()
    {
        return $this->belongsTo('App\Question');
    }
}
