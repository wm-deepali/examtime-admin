<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiveClassMembershipStudent extends Model
{
    use SoftDeletes; 
    protected $table = 'live_class_membership_student';
    protected $fillable = [
        'student_id',
        'package_id',
        'exam_type',
        'exam_category_id',
        'exam_subcategory_id',
        'competitive_commission_id',
        'competitive_topic_ids',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'order_number',
        'package_title',
        'package_price',
        'total_amount_paid',
        'coupon_code',
        'coupon_discount',
        'order_cost_after_coupon_discount',
        'validity_till',
        'total_gst',
        'gst_type',
        'discount_ammount',
        'payment_method',
        'payment_status',
        'status',
        'total_hour',
        'no_of_classes',
        'online_payment_mode',
        'payment_approved',
        'transaction_number',
        'pay_transaction_number',
        'invoice_url',
        'transaction_detail',
        'order_activation_date',
        'order_payment_date',
        'is_demo'
    ];
    public function student(){
        return $this->belongsTo(Student::class,'student_id','id');
    }
    public function examcategory(){
        return $this->belongsTo(ExamCategory::class,'exam_category_id','id');
    }
    public function eaxamcategory(){
        return $this->belongsTo(ExamCategory::class,'exam_category_id','id');
    }
    public function competitive_commission(){
        return $this->belongsTo(CompetitiveCommission::class,'competitive_commission_id','id');
    }
    
    public function package(){
        return $this->belongsTo(LiveClassPackage::class,'package_id','id');
    }
    
    public function schedules(){
        return $this->hasMany(LiveClassSchedule::class,'exam_subcategory_id','exam_subcategory_id')->orderBy('date')->orderBy('start_time')->orderBy('end_time')->where('status','active')->where('date','>=',date('Y-m-d'));
    }
    
    public function studentpackage(){
        return $this->hasMany(LiveClassMembershipStudent::class,'package_id','package_id');
    }
    public function classroombooked(){
        return $this->hasOne(StudentLiveClassBooking::class,'order_id','id');
    }
}
