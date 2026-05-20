<?php

namespace App\Http\Controllers\SupportManager;

use App\Http\Controllers\Controller;
use App\StudentSupportTicket;
use App\SupportExecutive;
use App\SupportManager;
use App\SupportTicketStatus;
use App\TeacherSupportTicket;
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
            $support_manager = SupportManager::withCount(['student_support_tickets','teacher_support_tickets'])->where('id',Auth::guard('support_manager')->user()->id)->firstOrFail();
            $total_teams = SupportExecutive::where('support_manager_id',$support_manager->id)->get();
            $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $student_closed_ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('status_id',$closed_status)->get();
            $teacher_closed_ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('status_id',$closed_status)->get();
            $student_open_ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('status_id','!=',$closed_status)->get();
            $teacher_open_ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('status_id','!=',$closed_status)->get();
            return view('support-manager.index')->with([
                'support_manager' => $support_manager,
                'total_teams' => $total_teams,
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
