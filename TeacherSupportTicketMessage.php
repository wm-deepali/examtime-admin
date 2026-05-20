<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherSupportTicketMessage extends Model
{
    protected $fillable = [
        'teacher_support_ticket_id',
        'teacher_id',
        'teacher_name',
        'support_manager_id',
        'support_executive_id',
        'message_by',
        'message',
        'attachment',
        'support_staff_name',
        'support_staff_role',
    ];
}
