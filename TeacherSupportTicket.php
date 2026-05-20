<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherSupportTicket extends Model
{
    protected $fillable = [
        'teacher_id',
        'ticket_number',
        'added_by',
        'support_manager_id',
        'support_executive_id',
         'contact_reason_id',
        'support_topic_id',
        'priority_id',       // ðŸ‘ˆ updated
         'status_id',         // ðŸ‘ˆ updated
        'message',
        'attachment',
        'other_topic',
        'student_teacher_on_call_package_id',
        'student_test_id',
    ];

    public function teacher()
    {
        return $this->belongsTo('App\Teacher');
    }

    public function support_manager()
    {
        return $this->belongsTo('App\SupportManager');
    }

    public function support_executive()
    {
        return $this->belongsTo('App\SupportExecutive');
    }


    public function student_teacher_on_call_package()
    {
        return $this->belongsTo('App\StudentTeacherOnCallPackage');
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
    public function support_topic()
{
    return $this->belongsTo(\App\SupportTopic::class, 'support_topic_id')->withTrashed();
}

public function reason()
    {
        return $this->belongsTo('App\ContactReason', 'contact_reason_id');
    }
}
