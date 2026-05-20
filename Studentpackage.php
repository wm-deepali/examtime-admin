<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Studentpackage extends Model
{
    use SoftDeletes;
    
    protected $fillable=[
        'student_id',
        'order_number',
        'type',
        'total_items',
        'order_cost',
        'order_discount',
        'order_discount_amount',
        'order_cost_after_discount',
        'coupon_code',
        'coupon_discount',
        'order_cost_after_coupon_discount',
        'extra_discount',
        'extra_discount_amount',
        'order_cost_after_extra_discount',
        'gst_applicable',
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
        'payment_method',
        'online_payment_mode',
        'collected_person_name',
        'collected_person_mobile_number',
        'cheque_number',
        'cheque_date',
        'bank_name',
        'bank_branch',
        'utr_number',
        'utr_date',
        'wallet',
        'wallet_order_number',
        'wallet_payment_date',
        'pos_bill_number',
        'pay_later_deactivation_date',
        'remark',
        'transaction_number',
        'pay_transaction_number',
        'transaction_detail',
        'utr_document',
        'pos_document',
        'wallet_document',
        'order_payment_date',
        'order_activation_date',
        'order_status',
        'payment_status',
        'payment_approved',
        'cancel_transaction_id',
        'invoice_url',
        'invoice_number',
        'transactions_number',
        'pdf_cost',
    ];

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
        return $this->hasMany('App\StudentPackageTest','studentpackage_id','id');
    }

    public function single_paper_student_package_tests()
    {
        return $this->hasMany('App\StudentPackageTest')->where('purchasing_type','single_paper');
    }
}
