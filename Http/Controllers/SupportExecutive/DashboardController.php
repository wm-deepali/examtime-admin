<?php

namespace App\Http\Controllers\SupportExecutive;

use App\Http\Controllers\Controller;
use App\StudentSupportTicket;
use App\SupportExecutive;
use App\TeacherSupportTicket;
use App\SupportTicketStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $support_executive = SupportExecutive::withCount(['student_support_tickets','teacher_support_tickets'])->where('id',Auth::guard('support_executive')->user()->id)->firstOrFail();
            $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $student_closed_ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('status_id',$closed_status)->get();
            $teacher_closed_ticket = TeacherSupportTicket::where('support_executive_id',$support_executive->id)->where('status_id',$closed_status)->get();
            $student_open_ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('status_id','!=',$closed_status)->get();
            $teacher_open_ticket = TeacherSupportTicket::where('support_executive_id',$support_executive->id)->where('status_id','!=',$closed_status)->get();
            return view('support-executive.index')->with([
                'support_executive' => $support_executive,
                'student_open_ticket' => $student_open_ticket,
                'teacher_open_ticket' => $teacher_open_ticket,
                'student_closed_ticket' => $student_closed_ticket,
                'teacher_closed_ticket' => $teacher_closed_ticket,
            ]);
        } catch (\Exception $ex) {

        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
