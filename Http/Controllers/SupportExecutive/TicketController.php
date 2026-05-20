<?php

namespace App\Http\Controllers\SupportExecutive;

use App\Events\NewChatMessage;
use App\Http\Controllers\Controller;
use App\Http\Resources\StudentSupportTicketMessageResource;
use App\Student;
use App\Studentpackage;
use App\StudentSupportTicket;
use App\StudentSupportTicketMessage;
use App\StudentTeacherOnCallPackage;
use App\StudentTest;
use App\StudentWalletHistory;
use App\SupportExecutive;
use App\SupportTicketStatus;
use App\Teacher;
use App\Priority;
use App\TeacherSupportTicket;
use App\TeacherSupportTicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TicketController extends Controller
{
    public function openTicketStudent(Request $request)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $student_tickets = StudentSupportTicket::latest()->where('support_executive_id',$support_executive->id)->where('status_id','!=',$closed_status)->paginate(10);
            if($request->ajax()) {
                return view('support-executive.ticket.ajax.manage-open-ticket-student')->with([
                    'support_executive' => $support_executive,
                    'student_tickets' => $student_tickets,
                ]);
            } else {
                return view('support-executive.ticket.manage-open-ticket-student')->with([
                    'support_executive' => $support_executive,
                    'student_tickets' => $student_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    public function studentTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id',$ticket->id)->get();
            $ticket_statuses = SupportTicketStatus::all();
            return view('support-executive.ticket.student-ticket-detail')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'ticket_messages' => $ticket_messages,
                'ticket_statuses' => $ticket_statuses,
                'priorities'       => Priority::all(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentOrderTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_package = Studentpackage::findOrFail($ticket->studentpackage_id);
            return view('support-executive.ticket.student-ticket-detail-order')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'student' => $student,
                'student_package' => $student_package,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentPaymentTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_package = Studentpackage::findOrFail($ticket->studentpackage_id);
            return view('support-executive.ticket.student-ticket-detail-payment')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'student' => $student,
                'student_package' => $student_package,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentWalletTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_wallet_history = StudentWalletHistory::findOrFail($ticket->student_wallet_history_id);
            return view('support-executive.ticket.student-ticket-detail-wallet')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'student' => $student,
                'student_wallet_history' => $student_wallet_history,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentTestTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_test = StudentTest::findOrFail($ticket->student_test_id);
            return view('support-executive.ticket.student-ticket-detail-test')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'student' => $student,
                'student_test' => $student_test,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentSupportTicketMessages($ticket_number)
    {
        try {
            $ticket = StudentSupportTicket::where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id',$ticket->id)->get();
            return response()->json([
                'ticket_messages' => StudentSupportTicketMessageResource::collection($ticket_messages),
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

  public function addMessageToStudentTicket(Request $request, $ticket_number)
{
    $validator = Validator::make($request->all(), [
        'message'    => 'required|string',
        'attachment' => 'nullable|file',
        'status'     => 'nullable|exists:support_ticket_statuses,id',
        'priority'   => 'nullable|exists:priorities,id',
    ]);

    if (!$validator->passes()) {
        return response()->json([
            'success' => false,
            'code'    => 422,
            'errors'  => $validator->errors(),
        ]);
    }

    DB::beginTransaction();

    try {
        $support_executive = SupportExecutive::findOrFail(
            Auth::guard('support_executive')->user()->id
        );

        $ticket = StudentSupportTicket::where('support_executive_id', $support_executive->id)
            ->where('ticket_number', $ticket_number)
            ->firstOrFail();

        // Create message
        $data = [
            'student_support_ticket_id' => $ticket->id,
            'message'                   => $request->message,
            'message_by'                => 'staff',
            'support_staff_name'        => $support_executive->full_name,
            'support_staff_role'        => 'Support Executive',
        ];

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->attachment
                ->store('admin/support-message/' . $ticket->ticket_number);
        }

        $studentSupportTicketMessage = StudentSupportTicketMessage::create($data);

        // ✅ Update status only if provided
        if ($request->filled('status')) {
            $ticket->status_id = $request->status;
        }

        // ✅ Update priority only if provided
        if ($request->filled('priority')) {
            $ticket->priority_id = $request->priority;
        }

        // Save only if something changed
        if ($request->filled('status') || $request->filled('priority')) {
            $ticket->save();
        }

        broadcast(new NewChatMessage($studentSupportTicketMessage))->toOthers();

        DB::commit();

        return response()->json([
            'success'        => true,
            'ticket_message' => new StudentSupportTicketMessageResource(
                $studentSupportTicketMessage
            ),
        ]);

    } catch (\Exception $ex) {
        DB::rollBack();

        return response()->json([
            'success' => false,
            'code'    => 400,
            'msgText' => $ex->getMessage(),
        ]);
    }
}


    public function openTicketTeacher(Request $request)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $teacher_tickets = TeacherSupportTicket::latest()->where('support_executive_id',$support_executive->id)->where('status_id','!=',$closed_status)->paginate(10);
            if($request->ajax()) {
                return view('support-executive.ticket.ajax.manage-open-ticket-teacher')->with([
                    'support_executive' => $support_executive,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            } else {
                return view('support-executive.ticket.manage-open-ticket-teacher')->with([
                    'support_executive' => $support_executive,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    public function teacherTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = TeacherSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = TeacherSupportTicketMessage::where('teacher_support_ticket_id',$ticket->id)->get();
            $ticket_statuses = SupportTicketStatus::all();
            return view('support-executive.ticket.teacher-ticket-detail')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'ticket_messages' => $ticket_messages,
                'ticket_statuses' => $ticket_statuses,
                 'priorities'       => Priority::all(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherOrderTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = TeacherSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_teacher_on_call_package->student_id);
            $teacher = Teacher::findOrFail($ticket->teacher_id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($ticket->student_teacher_on_call_package_id);
            return view('support-executive.ticket.teacher-ticket-detail-order')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'student' => $student,
                'teacher' => $teacher,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherPaymentTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = TeacherSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_teacher_on_call_package->student_id);
            $teacher = Teacher::findOrFail($ticket->teacher_id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($ticket->student_teacher_on_call_package_id);
            return view('support-executive.ticket.teacher-ticket-detail-payment')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'student' => $student,
                'teacher' => $teacher,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherTestTicketDetail($ticket_number)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = TeacherSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_test->student_id);
            $teacher = Teacher::findOrFail($ticket->teacher_id);
            $student_test = StudentTest::findOrFail($ticket->student_test_id);
            return view('support-executive.ticket.teacher-ticket-detail-test')->with([
                'support_executive' => $support_executive,
                'ticket' => $ticket,
                'student' => $student,
                'teacher' => $teacher,
                'student_test' => $student_test,
            ]);
        } catch (\Exception $ex) {
            
        }
    }

  public function addMessageToTeacherTicket(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'message'    => 'required|string',
        'attachment' => 'nullable|file',
        'status'     => 'nullable|exists:support_ticket_statuses,id',
        'priority'   => 'nullable|exists:priorities,id',
    ]);

    if (!$validator->passes()) {
        return response()->json([
            'success' => false,
            'code'    => 422,
            'errors'  => $validator->errors(),
        ]);
    }

    DB::beginTransaction();

    try {
        $support_executive = SupportExecutive::findOrFail(
            Auth::guard('support_executive')->user()->id
        );

        $ticket = TeacherSupportTicket::where('support_executive_id', $support_executive->id)
            ->where('id', $id)
            ->firstOrFail();

        // Create message
        $data = [
            'teacher_support_ticket_id' => $ticket->id,
            'message'                  => $request->message,
            'message_by'               => 'staff',
            'support_staff_name'       => $support_executive->full_name,
            'support_staff_role'       => 'Support Executive',
        ];

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->attachment
                ->store('admin/support-message/' . $ticket->ticket_number);
        }

        TeacherSupportTicketMessage::create($data);

        // ✅ Update status only if provided
        if ($request->filled('status')) {
            $ticket->status_id = $request->status;
        }

        // ✅ Update priority only if provided
        if ($request->filled('priority')) {
            $ticket->priority_id = $request->priority;
        }

        // Save only if something changed
        if ($request->filled('status') || $request->filled('priority')) {
            $ticket->save();
        }

        DB::commit();

        return response()->json([
            'success' => true,
        ]);

    } catch (\Exception $ex) {
        DB::rollBack();

        return response()->json([
            'success' => false,
            'code'    => 400,
            'msgText' => $ex->getMessage(),
        ]);
    }
}


    public function ticketStudent(Request $request)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $student_tickets = StudentSupportTicket::latest()->where('support_executive_id',$support_executive->id)->paginate(10);
            if($request->ajax()) {
                return view('support-executive.ticket.ajax.manage-ticket-student')->with([
                    'support_executive' => $support_executive,
                    'student_tickets' => $student_tickets,
                ]);
            } else {
                return view('support-executive.ticket.manage-ticket-student')->with([
                    'support_executive' => $support_executive,
                    'student_tickets' => $student_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    public function ticketTeacher(Request $request)
    {
        try {
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $teacher_tickets = TeacherSupportTicket::latest()->where('support_executive_id',$support_executive->id)->paginate(10);
            if($request->ajax()) {
                return view('support-executive.ticket.ajax.manage-ticket-teacher')->with([
                    'support_executive' => $support_executive,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            } else {
                return view('support-executive.ticket.manage-ticket-teacher')->with([
                    'support_executive' => $support_executive,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('support-executive.ticket.manage-ticket');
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
        return view('support-executive.ticket.ticket-detail');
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

    public function openTicket()
    {
        return view('support-executive.ticket.manage-open-ticket');
    }
}