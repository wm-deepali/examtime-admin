<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentWalletHistory extends Model
{
    protected $fillable = [
        'student_id',
        'amount',
        'wallet_amount_before_transaction',
        'wallet_amount_after_transaction',
        'transaction_type',
        'document',
        'payment_method',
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
        'remark',
        'transaction_number',
        'transaction_detail',
        'transaction_status',
        'transaction_approved',
    ];
    
     /**
     * Relation: Wallet history belongs to a student
     */
    public function student()
    {
        return $this->belongsTo(\App\Student::class, 'student_id');
    }
}
