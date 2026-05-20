<?php

namespace App;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;

class SupportExecutive extends Authenticatable
{
    protected $hidden = [
        'password',
    ];
    
    protected $fillable = [
        'support_manager_id',
        'employee_code',
        'joining_date',
        'full_name',
        'father_name',
        'email',
        'mobile_number',
        'alternate_mobile_number',
        'profile_image',
        'gender',
        'date_of_birth',
        'address',
        'state_id',
        'city_id',
        'pincode',
        'adhaar_number',
        'adhaar_document',
        'pancard_number',
        'pancard_document',
        'other_document',
        'password',
        'status',
    ];

    public function support_manager()
    {
        return $this->belongsTo('App\SupportManager');
    }

    public function state()
    {
        return $this->belongsTo('App\State');
    }

    public function city()
    {
        return $this->belongsTo('App\City');
    }

    public function student_support_tickets()
    {
        return $this->hasMany('App\StudentSupportTicket');
    }

    public function teacher_support_tickets()
    {
        return $this->hasMany('App\TeacherSupportTicket');
    }
}
