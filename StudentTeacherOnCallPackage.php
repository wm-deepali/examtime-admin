<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentTeacherOnCallPackage extends Model
{
    use SoftDeletes;  
    protected $fillable = [
        'student_id',
        'teacher_id',
        'order_number',
        'package_code',
        'language',
        'exam_type',
        'exam_category_id',
        'exam_subcategory_id',
        'board_id',
        'grade_id',
        'university_id',
        'course_id',
        'semester_id',
        'name',
        'total_minutes',
        'total_minutes_used',
        'total_minutes_remaining',
        'description',
        'has_live_chat',
        'has_live_streaming',
        'gst_enabled',
        'cost_per_minute',
        'cost',
        'discount',
        'cost_after_discount',
        'coupon_code',
        'coupon_discount',
        'order_cost_after_coupon_discount',
        'gst_type',
        'igst_percentage',
        'cgst_percentage',
        'sgst_percentage',
        'total_gst_percentage',
        'igst_amount',
        'cgst_amount',
        'sgst_amount',
        'total_gst_amount',
        'order_cost_after_gst',
        'transaction_number',
        'pay_transaction_number',
        'transaction_detail',
        'remark',
        'payment_method',
        'online_payment_mode',
        'order_payment_date',
        'order_activation_date',
        'order_status',
        'payment_status',
        'payment_approved',
        'student_query',
        'image',
        'invoice_url',
        'teacher_on_call_package_id',
    ];

    public function student()
    {
        return $this->belongsTo('App\Student');
    }

    public function board()
    {
        return $this->belongsTo('App\Board');
    }

    public function grade()
    {
        return $this->belongsTo('App\Grade');
    }

    public function university()
    {
        return $this->belongsTo('App\University');
    }

    public function course()
    {
        return $this->belongsTo('App\Course');
    }

    public function semester()
    {
        return $this->belongsTo('App\Semester');
    }

    public function exam_category()
    {
        return $this->belongsTo('App\ExamCategory');
    }
     public function exam_sub_category()
    {
        return $this->belongsTo('App\ExamCategory','exam_subcategory_id','id');
    }
     public function teacher()
    {
        return $this->belongsTo('App\Teacher','teacher_id','id');
    }
     public function eaxamcategory(){
        return $this->belongsTo(ExamCategory::class,'exam_category_id','id');
    }
}