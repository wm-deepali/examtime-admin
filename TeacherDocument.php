<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherDocument extends Model
{
    protected $table = 'teacher_documents';
    protected $fillable = [
        'teacher_id',
        'document_name',
        'document',
    ];
}
