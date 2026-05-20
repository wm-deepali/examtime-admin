<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InterviewMembershipStudent extends Model
{
    use SoftDeletes; 
    protected $table = 'interview_membership_student';
    protected $fillable = [
        'student_id',
        'package_id',
        'exam_type',
        'exam_category_id',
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
        'transaction_detail',
        'invoice_url',
        'payment_status',
        'order_activation_date',
        'order_payment_date',
        'no_of_interview',
        'no_of_interview_completed',
        'no_of_interview_pending',
        'cv'
    ];
   
   public function student(){
    return $this->belongsTo(Student::class,'student_id','id')->withTrashed();
}
    
    public function package(){
        return $this->belongsTo(InterviewPackage::class,'package_id','id');
    }
    
    public function schedules(){
        return $this->hasMany(InterviewScheduleDetailTeacher::class,'package_id','package_id')->orderBy('date')->orderBy('start_time')->orderBy('end_time')->where('date','>=',date('Y-m-d'));
    }
    
    public function studentpackage(){
        return $this->hasMany(InterviewMembershipStudent::class,'package_id','package_id');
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
    
}
