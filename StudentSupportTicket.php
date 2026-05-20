<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentSupportTicket extends Model
{
   protected $fillable = [
    'student_id',
    'ticket_number',
    'added_by',
    'support_manager_id',
    'support_executive_id',
    'contact_reason_id',
    'support_topic_id',
    'priority_id',       // 👈 updated
    'status_id',         // 👈 updated
    'message',
    'attachment',
    'studentpackage_id',
    'student_wallet_history_id',
    'student_test_id',
    'other_topic',
];

    // ---- RELATIONS ----
    public function student()
    {
        return $this->belongsTo('App\Student');
    }

    public function support_manager()
    {
        return $this->belongsTo('App\SupportManager');
    }

    public function support_executive()
    {
        return $this->belongsTo('App\SupportExecutive');
    }

    public function reason()
    {
        return $this->belongsTo('App\ContactReason', 'contact_reason_id');
    }

    public function support_topic()
{
    return $this->belongsTo(\App\SupportTopic::class, 'support_topic_id')->withTrashed();
}


    public function studentpackage()
    {
        return $this->belongsTo('App\StudentOrder', 'studentpackage_id');
    }

    public function student_wallet_history()
    {
        return $this->belongsTo('App\StudentWalletHistory');
    }

    public function student_test()
    {
        return $this->belongsTo('App\StudentTest');
    }

    public function added_by_user()
    {
        return $this->belongsTo('App\User', 'added_by');
    }
    
    public function priority()
{
    return $this->belongsTo('App\Priority', 'priority_id');
}

public function ticket_status()
{
    return $this->belongsTo('App\SupportTicketStatus', 'status_id');
}

}
