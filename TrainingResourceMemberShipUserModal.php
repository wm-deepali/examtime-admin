<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TrainingResourceMemberShipUserModal extends Model
{
    protected $table = 'training_resource_membership_user';
    protected $fillable = [
        'student_id',
        'membership_id',
        'order_number',
        'package_title',
        'package_price',
        'package_maximum_use',
        'package_per_day_max', 
        'time_period',
        'total_use',
        'total_amount_paid',
        'validity_till',
        'unlimited',
        'total_gst',
        'gst_type',
        'discount_ammount',
        'payment_method',
        'payment_status',
        'status',
        'online_payment_mode',
        'payment_approved',
        'transaction_number',
        'pay_transaction_number',
        'transaction_detail',
        'invoice_url',
        'payment_status',
        'order_activation_date',
        'order_payment_date',
    ];
    
    public function student(){
        return $this->belongsTo(Student::class);
    }
}
