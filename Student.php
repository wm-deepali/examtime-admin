<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Student extends Authenticatable
{
    use HasApiTokens,Notifiable,SoftDeletes;
    protected $guard = 'api';

    protected $guarded = ['id'];

    protected $hidden = [
        'password', 'remember_token',
    ];

    public function getAuthPassword()
    {
        return $this->password;
    }

    protected $fillable=[
        'name',
        'contact',
        'email',
        'dob',
        'gender',
        'address',
        'state_id',
        'country_id',
        'city_id',
        'password',
        'image',
        'registration_number',
        'referral_code',
        'referred_by',
        'sender_amount',
        'sender_first_order_required',
        'receiver_amount',
        'receiver_first_order_required',
        'sender_amount_status',
        'receiver_amount_status',
        'wallet_amount',
        'status',
        'session_identifier',
        'device_type',
        'device_name',
        'location',
        'loggedin_at',
        'ip',
        'otp',
        'google_id',
        'pincode',
        'wallet_order_id',
        'email_verified',
        'mobile_verified',
        'welcome_bonus_popup_shown'
    ];

    public function student_carts()
    {
        return $this->hasMany('App\StudentCart');
    }

    public function state()
    {
        return $this->belongsTo('App\State');
    }

    public function city()
    {
        return $this->belongsTo('App\City');
    }
    public function countries()
    {
        return $this->belongsTo('App\Country','country_id','id');
    }

    public function course()
    {
        return $this->belongsTo('App\Course');
    }

    public function testpackage()
    {
        return $this->belongsTo('App\Testpackage');
    }

    public function group()
    {
        return $this->belongsTo('App\Group');
    }

    public function studenttests()
    {
        return $this->hasMany('App\Studenttest');
    }

    public function studentpackage()
    {
        return $this->hasOne('App\Studentpackage');
    }

    public function activestudentpackagepackagewise()
    {
        return $this->hasOne('App\Studentpackage')->where('purchasing_type','package_wise')->where('package_status','active');
    }

    public function activestudentpackagepackagewisesinglepaper()
    {
        return $this->hasOne('App\Studentpackage')->where('purchasing_type','single_paper')->where('package_status','active');
    }

    public function studentpackages()
    {
        return $this->hasMany('App\Studentpackage');
    }

    public function student_messages()
    {
        return $this->hasMany('App\StudentMessage');
    }

    public function student_emails()
    {
        return $this->hasMany('App\StudentEmail');
    }

    public function student_documents()
    {
        return $this->hasMany('App\StudentDocument');
    }

    public function student_wallet_histories()
    {
        return $this->hasMany('App\StudentWalletHistory');
    }

    public function latest_student_wallet_history()
    {
        return $this->hasOne('App\StudentWalletHistory')->latest();
    }


// Users referred by this student
public function referrals()
{
    return $this->hasMany(Student::class, 'referred_by', 'referral_code');
}

public function referrer()
{
    return $this->belongsTo(Student::class, 'referred_by', 'referral_code');
}

    public function trainingmembership()
    {
        return $this->hasMany('App\TrainingResourceMemberShipUserModal');
    }
    
    public function interviewMarks()
{
    return $this->hasMany(\App\Models\InterviewTeacherMark::class);
}

public function finalResults()
{
    return $this->hasMany(\App\Models\InterviewFinalResult::class);
}
    
}