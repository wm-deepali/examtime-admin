<?php

namespace App\Http\Controllers\SupportManager;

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
use App\SupportManager;
use App\SupportTicketStatus;
use App\Teacher;
use App\ContactReason;
use App\SupportTopic;
use App\Priority;
use App\Studentorder;
use App\TeacherSupportTicket;
use App\TeacherSupportTicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function openTicketStudent(Request $request)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $student_tickets = StudentSupportTicket::latest()->where('support_manager_id',$support_manager->id)->where('status_id','!=',$closed_status)->paginate(10);
            if($request->ajax()) {
                return view('support-manager.ticket.ajax.manage-open-ticket-student')->with([
                    'support_manager' => $support_manager,
                    'student_tickets' => $student_tickets,
                ]);
            } else {
                return view('support-manager.ticket.manage-open-ticket-student')->with([
                    'support_manager' => $support_manager,
                    'student_tickets' => $student_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function closeTicketStudent(Request $request)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
             $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $student_tickets = StudentSupportTicket::latest()->where('support_manager_id',$support_manager->id)->where('status_id','=',$closed_status)->paginate(10);
            if($request->ajax()) {
                return view('support-manager.ticket.ajax.manage-open-ticket-student')->with([
                    'support_manager' => $support_manager,
                    'student_tickets' => $student_tickets,
                ]);
            } else {
                return view('support-manager.ticket.manage-close-ticket-student')->with([
                    'support_manager' => $support_manager,
                    'student_tickets' => $student_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    public function studentTicketDetail($ticket_number)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id',$ticket->id)->get();
            $ticket_statuses = SupportTicketStatus::where('status','active')->get();
            return view('support-manager.ticket.student-ticket-detail')->with([
                'support_manager' => $support_manager,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_package = Studentpackage::findOrFail($ticket->studentpackage_id);
            return view('support-manager.ticket.student-ticket-detail-order')->with([
                'support_manager' => $support_manager,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_package = Studentpackage::findOrFail($ticket->studentpackage_id);
            return view('support-manager.ticket.student-ticket-detail-payment')->with([
                'support_manager' => $support_manager,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_wallet_history = StudentWalletHistory::findOrFail($ticket->student_wallet_history_id);
            return view('support-manager.ticket.student-ticket-detail-wallet')->with([
                'support_manager' => $support_manager,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_id);
            $student_test = StudentTest::findOrFail($ticket->student_test_id);
            return view('support-manager.ticket.student-ticket-detail-test')->with([
                'support_manager' => $support_manager,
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
        $support_manager = SupportManager::findOrFail(
            Auth::guard('support_manager')->user()->id
        );

        $ticket = StudentSupportTicket::where('support_manager_id', $support_manager->id)
            ->where('ticket_number', $ticket_number)
            ->firstOrFail();

        // Create message
        $data = [
            'student_support_ticket_id' => $ticket->id,
            'message'                   => $request->message,
            'message_by'                => 'staff',
            'support_staff_name'        => $support_manager->full_name,
            'support_staff_role'        => 'Support Manager',
        ];

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->attachment
                ->store('admin/support-message/' . $ticket->ticket_number);
        }

        $studentSupportTicketMessage = StudentSupportTicketMessage::create($data);

        // ✅ Update status ONLY if provided
        if ($request->filled('status')) {
            $ticket->status_id = $request->status;
        }

        // ✅ Update priority ONLY if provided
        if ($request->filled('priority')) {
            $ticket->priority_id = $request->priority;
        }

        // 🔥 Save ticket ONLY if something changed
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


    public function assignExecutiveToStudentTicket($id)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('id',$id)->firstOrFail();
            $support_executives = SupportExecutive::where('support_manager_id',$support_manager->id)->get();
            return response()->json([
                'success' => true,
                "html" => view('support-manager.ticket.ajax.assign-executive-to-student-ticket')->with([
                    'support_manager' => $support_manager,
                    'ticket' => $ticket,
                    'support_executives' => $support_executives,
                ])->render(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function addSupportExecutiveToStudentTicket(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'support_executive' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
                $ticket = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('id',$id)->firstOrFail();
                $data = array(
                    'support_executive_id' => $request->support_executive,
                );
                $ticket->update($data);
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function openTicketTeacher(Request $request)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $teacher_tickets = TeacherSupportTicket::latest()->where('support_manager_id',$support_manager->id)->where('status_id','!=',$closed_status)->paginate(10);
            if($request->ajax()) {
                return view('support-manager.ticket.ajax.manage-open-ticket-teacher')->with([
                    'support_manager' => $support_manager,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            } else {
                return view('support-manager.ticket.manage-open-ticket-teacher')->with([
                    'support_manager' => $support_manager,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    public function closeTicketTeacher(Request $request)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $closed_status   = SupportTicketStatus::where('name', 'closed')->value('id');
            $teacher_tickets = TeacherSupportTicket::latest()->where('support_manager_id',$support_manager->id)->where('status_id','=',$closed_status)->paginate(10);
            if($request->ajax()) {
                return view('support-manager.ticket.ajax.manage-open-ticket-teacher')->with([
                    'support_manager' => $support_manager,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            } else {
                return view('support-manager.ticket.manage-close-ticket-teacher')->with([
                    'support_manager' => $support_manager,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    public function teacherTicketDetail($ticket_number)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = TeacherSupportTicketMessage::where('teacher_support_ticket_id',$ticket->id)->get();
            $ticket_statuses = SupportTicketStatus::all();
            return view('support-manager.ticket.teacher-ticket-detail')->with([
                'support_manager' => $support_manager,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_teacher_on_call_package->student_id);
            $teacher = Teacher::findOrFail($ticket->teacher_id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($ticket->student_teacher_on_call_package_id);
            return view('support-manager.ticket.teacher-ticket-detail-order')->with([
                'support_manager' => $support_manager,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_teacher_on_call_package->student_id);
            $teacher = Teacher::findOrFail($ticket->teacher_id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($ticket->student_teacher_on_call_package_id);
            return view('support-manager.ticket.teacher-ticket-detail-payment')->with([
                'support_manager' => $support_manager,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $student = Student::findOrFail($ticket->student_test->student_id);
            $teacher = Teacher::findOrFail($ticket->teacher_id);
            $student_test = StudentTest::findOrFail($ticket->student_test_id);
            return view('support-manager.ticket.teacher-ticket-detail-test')->with([
                'support_manager' => $support_manager,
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
        $support_manager = SupportManager::findOrFail(
            Auth::guard('support_manager')->user()->id
        );

        $ticket = TeacherSupportTicket::where('support_manager_id', $support_manager->id)
            ->where('id', $id)
            ->firstOrFail();

        // Create message
        $data = [
            'teacher_support_ticket_id' => $ticket->id,
            'message'                   => $request->message,
            'message_by'                => 'staff',
            'support_staff_name'        => $support_manager->full_name,
            'support_staff_role'        => 'Support Manager',
        ];

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->attachment
                ->store('admin/support-message/' . $ticket->ticket_number);
        }

        TeacherSupportTicketMessage::create($data);

        // ✅ Update status ONLY if provided
        if ($request->filled('status')) {
            $ticket->status_id = $request->status;
        }

        // ✅ Update priority ONLY if provided
        if ($request->filled('priority')) {
            $ticket->priority_id = $request->priority;
        }

        // 🔥 THIS WAS MISSING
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


    public function assignExecutiveToTeacherTicket($id)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('id',$id)->firstOrFail();
            $support_executives = SupportExecutive::where('support_manager_id',$support_manager->id)->get();
            return response()->json([
                'success' => true,
                "html" => view('support-manager.ticket.ajax.assign-executive-to-teacher-ticket')->with([
                    'support_manager' => $support_manager,
                    'ticket' => $ticket,
                    'support_executives' => $support_executives,
                ])->render(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function addSupportExecutiveToTeacherTicket(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'support_executive' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
                $ticket = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('id',$id)->firstOrFail();
                $data = array(
                    'support_executive_id' => $request->support_executive,
                );
                $ticket->update($data);
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function ticketStudent(Request $request)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $student_tickets = StudentSupportTicket::latest()->where('support_manager_id',$support_manager->id)->paginate(10);
            if($request->ajax()) {
                return view('support-manager.ticket.ajax.manage-ticket-student')->with([
                    'support_manager' => $support_manager,
                    'student_tickets' => $student_tickets,
                ]);
            } else {
                return view('support-manager.ticket.manage-ticket-student')->with([
                    'support_manager' => $support_manager,
                    'student_tickets' => $student_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    public function ticketTeacher(Request $request)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $teacher_tickets = TeacherSupportTicket::latest()->where('support_manager_id',$support_manager->id)->paginate(10);
            if($request->ajax()) {
                return view('support-manager.ticket.ajax.manage-ticket-teacher')->with([
                    'support_manager' => $support_manager,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            } else {
                return view('support-manager.ticket.manage-ticket-teacher')->with([
                    'support_manager' => $support_manager,
                    'teacher_tickets' => $teacher_tickets,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    
    public function index()
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $student_tickets = StudentSupportTicket::where('support_manager_id',$support_manager->id)->where('status','!=','Open')->get();
            $teacher_tickets = TeacherSupportTicket::where('support_manager_id',$support_manager->id)->where('status','!=','Open')->get();
            return view('support-manager.ticket.manage-ticket')->with([
                'student_tickets' => $student_tickets,
                'teacher_tickets' => $teacher_tickets,
            ]);
        } catch (\Exception $ex) {

        }
    }


    public function openTicket()
    {
        return view('support-manager.ticket.manage-open-ticket');
    }
    
     public function createStudent()
    {
        return view('support-manager.ticket.create-student-ticket')->with([
            'reasons'          => ContactReason::whereNull('deleted_at')->whereHas('userTypes', fn($q) => $q->where('user_type', 'student'))->get(),
            'topics'           => SupportTopic::whereNull('deleted_at')->where('created_for', 'student')->get(),
            'priorities'       => Priority::all(),
            'ticket_statuses'  => SupportTicketStatus::all(),
            'support_executives' => SupportExecutive::where('support_manager_id',Auth::guard('support_manager')->user()->id)->get(),
        ]);
    }
    
     public function getStudentByMobile($mobile)
    {
        $student = Student::where('contact', $mobile)->first();

        if (!$student) {
            return response()->json(['success' => false]);
        }

        return response()->json([
            'success' => true,
            'student' => [
                'id'    => $student->id,
                'name'  => $student->name,
                'email' => $student->email,
            ],
        ]);
    }

    public function getStudentOrders($studentId)
    {
        $orders = Studentorder::where('student_id', $studentId)->latest()->get();

        $html = '<option value="">Select Order</option>';

        foreach ($orders as $o) {
            $date    = \Carbon\Carbon::parse($o->created_at)->format('d F Y');
            $orderNo = strtoupper($o->order_number);

            $html .= "<option value='{$o->id}'>Order ID: {$orderNo} ({$date})</option>";
        }

        return response()->json([
            'success' => true,
            'html'    => $html,
            'data'    => $orders,
        ]);
    }

public function storeStudent(Request $request)
{
    $manager = Auth::guard('support_manager')->user();

    // ================= VALIDATION =================
    $request->validate([
        'student_id'           => 'required|exists:students,id',
        'order_id'             => 'nullable|exists:student_orders,id',
        'contact_reason_id'    => 'required|exists:contact_reasons,id',
        'topic_id'             => 'required|exists:support_topics,id',
        'priority_id'          => 'required|exists:priorities,id',
        'status'               => 'required',
        'support_executive_id' => 'required|exists:support_executives,id',
        'message'              => 'required|string',
        'attachment'           => 'nullable|file|mimes:jpg,png,pdf,docx|max:2048',
    ]);

    try {
        DB::beginTransaction();

        // ================= TICKET NUMBER =================
        do {
            $ticketNumber = rand(100000, 999999);
        } while (
            StudentSupportTicket::where('ticket_number', $ticketNumber)->exists()
        );

        // ================= FILE UPLOAD =================
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->attachment
                ->store("admin/support-message/{$ticketNumber}");
        }

        // ================= CREATE TICKET =================
        $ticket = StudentSupportTicket::create([
            'ticket_number'        => $ticketNumber,
            'student_id'           => $request->student_id,
            'studentpackage_id'    => $request->order_id,
            'contact_reason_id'    => $request->contact_reason_id,
            'support_topic_id'     => $request->topic_id,
            'priority_id'          => $request->priority_id,
            'status_id'            => $request->status,
            'support_manager_id'   => $manager->id, // ðŸ”¥ from guard
            'support_executive_id' => $request->support_executive_id,
            'message'              => $request->message,
            'attachment'           => $attachmentPath,
            'added_by'             => $manager->id,
        ]);

        // ================= FIRST MESSAGE =================
        StudentSupportTicketMessage::create([
            'student_support_ticket_id' => $ticket->id,
            'message'                   => $request->message,
            'message_by'                => 'staff',
            'support_staff_name'        => $manager->full_name ?? $manager->name,
            'support_staff_role'        => 'Support Manager',
            'attachment'                => $attachmentPath,
        ]);

        DB::commit();

        return redirect()
            ->route('support-manager.manage-open-ticket-student')
            ->with('success', 'Support Ticket Created Successfully!');

    } catch (\Exception $ex) {
        DB::rollBack();
        return back()
            ->with('error', $ex->getMessage())
            ->withInput();
    }
}

public function createTeacher()
    {
        return view('support-manager.ticket.create-teacher-ticket')->with([
            'reasons'          => ContactReason::whereNull('deleted_at')->whereHas('userTypes', fn($q) => $q->where('user_type', 'teacher'))->get(),
            'topics'           => SupportTopic::whereNull('deleted_at')->where('created_for', 'teacher')->get(),
            'priorities'       => Priority::all(),
            'ticket_statuses'  => SupportTicketStatus::all(),
              'support_executives' => SupportExecutive::where('support_manager_id',Auth::guard('support_manager')->user()->id)->get(),
        ]);
    }

    public function getTeacherByMobile($mobile)
    {
        $teacher = Teacher::where('mobile_number', $mobile)->first();

        if (!$teacher) {
            return response()->json(['success' => false]);
        }

        return response()->json([
            'success' => true,
            'teacher' => [
                'id'    => $teacher->id,
                'name'  => $teacher->first_name . $teacher->last_name,
                'email' => $teacher->email,
            ],
        ]);
    }


public function storeTeacher(Request $request)
{
    // SUPPORT MANAGER GUARD
    $manager = Auth::guard('support_manager')->user();

    // ================= VALIDATION =================
    $request->validate([
        'teacher_id'           => 'required|exists:teachers,id',
        'contact_reason_id'    => 'required|exists:contact_reasons,id',
        'topic_id'             => 'required|exists:support_topics,id',
        'priority_id'          => 'required|exists:priorities,id',
        'status'               => 'required',
        'support_executive_id' => 'required|exists:support_executives,id',
        'message'              => 'required|string',
        'attachment'           => 'nullable|file|mimes:jpg,png,pdf,docx|max:2048',
    ]);

    try {
        DB::beginTransaction();

        // ================= TICKET NUMBER =================
        do {
            $ticketNumber = rand(100000, 999999);
        } while (
            TeacherSupportTicket::where('ticket_number', $ticketNumber)->exists()
        );

        // ================= FILE UPLOAD =================
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->attachment
                ->store("admin/support-message/{$ticketNumber}");
        }

        // ================= CREATE TICKET =================
        $ticket = TeacherSupportTicket::create([
            'ticket_number'        => $ticketNumber,
            'teacher_id'           => $request->teacher_id,
            'contact_reason_id'    => $request->contact_reason_id,
            'support_topic_id'     => $request->topic_id,
            'priority_id'          => $request->priority_id,
            'status_id'            => $request->status,
            'support_manager_id'   => $manager->id, // ðŸ”¥ from guard
            'support_executive_id' => $request->support_executive_id,
            'message'              => $request->message,
            'attachment'           => $attachmentPath,
            'added_by'             => $manager->id,
        ]);

        // ================= FIRST MESSAGE =================
        TeacherSupportTicketMessage::create([
            'teacher_support_ticket_id' => $ticket->id,
            'message'                   => $request->message,
            'message_by'                => 'staff',
            'support_staff_name'        => $manager->full_name ?? $manager->name,
            'support_staff_role'        => 'Support Manager',
            'attachment'                => $attachmentPath,
        ]);

        DB::commit();

        return redirect()
            ->route('support-manager.manage-open-ticket-teacher')
            ->with('success', 'Support Ticket Created Successfully!');

    } catch (\Exception $ex) {
        DB::rollBack();
        return back()
            ->with('error', $ex->getMessage())
            ->withInput();
    }
}

    
}
