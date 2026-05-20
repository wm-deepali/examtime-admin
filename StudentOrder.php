<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class StudentOrder extends Model
{
    use SoftDeletes;
    protected $table='student_orders';
    protected $fillable=[
        'student_id',
        'order_id',
        'order_number',
        'transaction_id',
        'order_type',
        'order_cost',
        'order_discount',
        'total_gst_percentage',
        'order_discount_amount',
        'order_cost_after_discount',
        'order_cost_after_gst',
        'payment_method',
        'payment_status',
        'order_date',
        'invoice_url',
        'transaction_number',
        'invoice_number',
        'order_status',
       
        
    ];

    public function getCreatedAtAttribute($value)
    {
        return Carbon::parse($value)->setTimezone('Asia/Kolkata');
    }
    public function student()
    {
        return $this->belongsTo('App\Student');
    }
   
    public function studentpackagedetails()
    {
        return $this->hasMany('App\Studentpackagedetail');
    }

    public function student_package_tests()
    {
        return $this->hasMany('App\StudentPackageTest');
    }

    public function single_paper_student_package_tests()
    {
        return $this->hasMany('App\StudentPackageTest')->where('purchasing_type','single_paper');
    }
}
