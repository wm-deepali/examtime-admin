<?php

namespace App;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'role_group_id',
        'name',
        'email',
        'mobile_number',
        'state_id',
        'city_id',
        'pincode',
        'address',
        'password',
        'company_name',
        'show_company_name',
        'logo',
        'show_logo',
        'image',
        'contact_for_alert',
        'email_for_contact_us_form',
        'email_for_newsletter_subscription',
        'email_for_app_download_request',
        'email_for_alert',
        'permission',
        'isAdmin',
        'status',
        'session_identifier',
        'agreement_pdf',
        'agrement_status',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function role_group()
    {
        return $this->belongsTo('App\RoleGroup');
    }

    public function state()
    {
        return $this->belongsTo('App\State');
    }

    public function user_types()
    {
        return $this->hasMany('App\UserType');
    }

    public function user_type_academic()
    {
        return $this->hasOne('App\UserType')->where('role_type','board_wise');
    }

    public function user_type_university()
    {
        return $this->hasOne('App\UserType')->where('role_type','course_wise');
    }

    public function user_type_competitive()
    {
        return $this->hasOne('App\UserType')->where('role_type','category_wise');
    }
}
