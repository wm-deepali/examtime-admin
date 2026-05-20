<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StudentSupportTicketMessage extends Model
{
    protected $fillable = [
        'student_support_ticket_id',
        'student_id',
        'student_name',
        'support_manager_id',
        'support_executive_id',
        'message_by',
        'message',
        'attachment',
        'support_staff_name',
        'support_staff_role',
    ];

    public function student_support_ticket() {
        return $this->belongsTo('App\StudentSupportTicket');
    }
}
