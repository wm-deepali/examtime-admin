<?php

namespace App\Http\Controllers\Admin\Support;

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
use App\TeacherSupportTicket;
use App\ContactReason;
use App\SupportTopic;
use App\Priority;
use App\Studentorder;
use App\TeacherSupportTicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupportTicketController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
  public function studentSupportTicket(Request $request)
{
    // Status map
    $statusMap = [
        'open'     => SupportTicketStatus::where('name', 'Open')->value('id'),
        'progress' => SupportTicketStatus::where('name', 'Under Progress')->value('id'),
        'answered' => SupportTicketStatus::where('name', 'Replied')->value('id'),
        'hold'     => SupportTicketStatus::where('name', 'On-Hold')->value('id'),
        'closed'   => SupportTicketStatus::where('name', 'closed')->value('id'),
    ];

    $query = StudentSupportTicket::latest();

    // 🔹 Filter by status if requested
    if ($request->filled('status') && isset($statusMap[$request->status])) {
        $query->where('status_id', $statusMap[$request->status]);
    }

    $student_support_tickets = $query->paginate(10);

    // 🔹 AJAX response
    if ($request->ajax()) {
        return view('admin.support.ajax.manage-ticket-student', compact('student_support_tickets'));
    }

    // 🔹 Counts
    return view('admin.support.manage-ticket-student')->with([
        'student_support_tickets' => $student_support_tickets,
        'open_tickets'        => StudentSupportTicket::where('status_id', $statusMap['open'])->get(),
        'in_progress_tickets' => StudentSupportTicket::where('status_id', $statusMap['progress'])->get(),
        'answered_tickets'    => StudentSupportTicket::where('status_id', $statusMap['answered'])->get(),
        'on_hold_tickets'     => StudentSupportTicket::where('status_id', $statusMap['hold'])->get(),
        'closed_tickets'      => StudentSupportTicket::where('status_id', $statusMap['closed'])->get(),
    ]);
}


    public function studentSupportTicketDetail($ticket_number)
    {
        try {
            $ticket           = StudentSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $ticket_messages  = StudentSupportTicketMessage::where('student_support_ticket_id', $ticket->id)->get();
            $ticket_statuses  = SupportTicketStatus::all();
            return view('admin.support.ticket-chat-history-student')->with([
                'ticket'           => $ticket,
                'ticket_messages'  => $ticket_messages,
                'ticket_statuses'  => $ticket_statuses,
                'priorities'       => Priority::all(),
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function studentSupportTicketMessages($ticket_number)
    {
        try {
            $ticket          = StudentSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id', $ticket->id)->get();

            return response()->json([
                'ticket_messages' => StudentSupportTicketMessageResource::collection($ticket_messages),
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function studentOrderTicketDetail($ticket_number)
    {
        try {
            $ticket          = StudentSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $student         = Student::findOrFail($ticket->student_id);
            $student_package = Studentpackage::findOrFail($ticket->studentpackage_id);

            return view('admin.support.student-ticket-detail-order')->with([
                'ticket'          => $ticket,
                'student'         => $student,
                'student_package' => $student_package,
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function studentPaymentTicketDetail($ticket_number)
    {
        try {
            $ticket          = StudentSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $student         = Student::findOrFail($ticket->student_id);
            $student_package = Studentpackage::findOrFail($ticket->studentpackage_id);

            return view('admin.support.student-ticket-detail-payment')->with([
                'ticket'          => $ticket,
                'student'         => $student,
                'student_package' => $student_package,
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function studentWalletTicketDetail($ticket_number)
    {
        try {
            $ticket                 = StudentSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $student                = Student::findOrFail($ticket->student_id);
            $student_wallet_history = StudentWalletHistory::findOrFail($ticket->student_wallet_history_id);

            return view('admin.support.student-ticket-detail-wallet')->with([
                'ticket'                 => $ticket,
                'student'                => $student,
                'student_wallet_history' => $student_wallet_history,
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function studentTestTicketDetail($ticket_number)
    {
        try {
            $ticket       = StudentSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $student      = Student::findOrFail($ticket->student_id);
            $student_test = StudentTest::findOrFail($ticket->student_test_id);

            return view('admin.support.student-ticket-detail-test')->with([
                'ticket'       => $ticket,
                'student'      => $student,
                'student_test' => $student_test,
            ]);
        } catch (\Exception $ex) {
        }
    }

public function addMessageToStudentTicket(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'message'    => 'required|string',
        'attachment' => 'nullable|file',
        'status'     => 'nullable|exists:support_ticket_statuses,id',
        'priority'   => 'nullable|exists:priorities,id',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'code'    => 422,
            'errors'  => $validator->errors(),
        ]);
    }

    DB::beginTransaction();

    try {
        $ticket = StudentSupportTicket::findOrFail($id);

        $message = StudentSupportTicketMessage::create([
            'student_support_ticket_id' => $ticket->id,
            'message'                   => $request->message,
            'message_by'                => 'staff',
            'support_staff_name'        => Auth::user()->name,
            'support_staff_role'        => 'Admin',
        ]);

        if ($request->hasFile('attachment')) {
            $message->update([
                'attachment' => $request->file('attachment')
                    ->store('admin/support-message/' . $ticket->ticket_number),
            ]);
        }

        if ($request->filled('status')) {
            $ticket->update(['ticket_status_id' => $request->status]);
        }

        if ($request->filled('priority')) {
            $ticket->update(['priority_id' => $request->priority]);
        }

        broadcast(new NewChatMessage($message))->toOthers();

        DB::commit();

        return response()->json([
            'success'        => true,
            'ticket_message' => new StudentSupportTicketMessageResource($message),
        ]);

    } catch (\Exception $e) {
        DB::rollBack();

        return response()->json([
            'success' => false,
            'code'    => 400,
            'msgText' => $e->getMessage(),
        ]);
    }
}



    public function assignManagerToStudentTicket($id)
    {
        try {
            $ticket           = StudentSupportTicket::findOrFail($id);
            $support_managers = SupportManager::all();

            return response()->json([
                'success' => true,
                "html"    => view('admin.support.ajax.assign-manager-to-student-ticket')->with([
                    'ticket'           => $ticket,
                    'support_managers' => $support_managers,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function addSupportManagerToStudentTicket(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);

        $validator = Validator::make($requestData, [
            'support_manager'   => 'required',
            'support_executive' => 'nullable',
        ]);

        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $ticket = StudentSupportTicket::findOrFail($id);

                $data = [
                    'support_manager_id'   => $request->support_manager,
                    'support_executive_id' => $request->support_executive ?? null,
                ];

                $ticket->update($data);

                DB::commit();

                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code'    => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code'    => 422,
                'errors'  => $validator->errors(),
            ]);
        }
    }

    public function fetchSupportExecutiveByManager($id)
    {
        try {
            $support_manager     = SupportManager::findOrFail($id);
            $support_executives  = SupportExecutive::where('support_manager_id', $support_manager->id)->get();

            return response()->json([
                'success' => true,
                "html"    => view('admin.support.ajax.support-executive-options')->with([
                    'support_executives' => $support_executives,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
        }
    }

   public function teacherSupportTicket(Request $request)
{
    // Status map
    $statusMap = [
        'open'     => SupportTicketStatus::where('name', 'Open')->value('id'),
        'progress' => SupportTicketStatus::where('name', 'Under Progress')->value('id'),
        'answered' => SupportTicketStatus::where('name', 'Replied')->value('id'),
        'hold'     => SupportTicketStatus::where('name', 'On-Hold')->value('id'),
        'closed'   => SupportTicketStatus::where('name', 'closed')->value('id'),
    ];

    $query = TeacherSupportTicket::latest();

    // 🔹 Filter by status if requested
    if ($request->filled('status') && isset($statusMap[$request->status])) {
        $query->where('status_id', $statusMap[$request->status]);
    }

    $teacher_support_tickets = $query->paginate(10);

    // 🔹 AJAX response (for balance-box click & pagination)
    if ($request->ajax()) {
        return view(
            'admin.support.ajax.manage-ticket-teacher',
            compact('teacher_support_tickets')
        );
    }

    // 🔹 Initial page load with counts
    return view('admin.support.manage-ticket-teacher')->with([
        'teacher_support_tickets' => $teacher_support_tickets,
        'open_tickets'        => TeacherSupportTicket::where('status_id', $statusMap['open'])->get(),
        'in_progress_tickets' => TeacherSupportTicket::where('status_id', $statusMap['progress'])->get(),
        'answered_tickets'    => TeacherSupportTicket::where('status_id', $statusMap['answered'])->get(),
        'on_hold_tickets'     => TeacherSupportTicket::where('status_id', $statusMap['hold'])->get(),
        'closed_tickets'      => TeacherSupportTicket::where('status_id', $statusMap['closed'])->get(),
    ]);
}


    public function teacherSupportTicketDetail($ticket_number)
    {
        try {
            $ticket          = TeacherSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $ticket_messages = TeacherSupportTicketMessage::where('teacher_support_ticket_id', $ticket->id)->get();
            $ticket_statuses = SupportTicketStatus::all();

            return view('admin.support.ticket-chat-history-teacher')->with([
                'ticket'          => $ticket,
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
            $ticket                       = TeacherSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $student                      = Student::findOrFail($ticket->student_teacher_on_call_package->student_id);
            $teacher                      = Teacher::findOrFail($ticket->teacher_id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($ticket->student_teacher_on_call_package_id);

            return view('admin.support.teacher-ticket-detail-order')->with([
                'ticket'                          => $ticket,
                'student'                         => $student,
                'teacher'                         => $teacher,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function teacherPaymentTicketDetail($ticket_number)
    {
        try {
            $ticket                          = TeacherSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $student                         = Student::findOrFail($ticket->student_teacher_on_call_package->student_id);
            $teacher                         = Teacher::findOrFail($ticket->teacher_id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($ticket->student_teacher_on_call_package_id);

            return view('admin.support.teacher-ticket-detail-payment')->with([
                'ticket'                          => $ticket,
                'student'                         => $student,
                'teacher'                         => $teacher,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function teacherTestTicketDetail($ticket_number)
    {
        try {
            $ticket       = TeacherSupportTicket::where('ticket_number', $ticket_number)->firstOrFail();
            $student      = Student::findOrFail($ticket->student_test->student_id);
            $teacher      = Teacher::findOrFail($ticket->teacher_id);
            $student_test = StudentTest::findOrFail($ticket->student_test_id);

            return view('admin.support.teacher-ticket-detail-test')->with([
                'ticket'       => $ticket,
                'student'      => $student,
                'teacher'      => $teacher,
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

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'code'    => 422,
            'errors'  => $validator->errors(),
        ]);
    }

    DB::beginTransaction();

    try {
        $ticket = TeacherSupportTicket::findOrFail($id);

        // 🔐 SAFETY: prevent adding message if ticket is closed
        // unless admin is changing status
        if ($ticket->status_id == 2 && !$request->filled('status')) {
            return response()->json([
                'success' => false,
                'code'    => 403,
                'msgText' => 'Ticket is closed. Change status to reply.',
            ]);
        }

        // Save message
        $data = [
            'teacher_support_ticket_id' => $ticket->id,
            'message'                   => $request->message,
            'message_by'                => 'staff',
            'support_staff_name'        => Auth::user()->name,
            'support_staff_role'        => 'Admin',
        ];

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')
                ->store('admin/support-message/' . $ticket->ticket_number);
        }

        TeacherSupportTicketMessage::create($data);

        // Update status ONLY if provided
        if ($request->filled('status')) {
            $ticket->status_id = $request->status;
        }

        // Update priority ONLY if provided
        if ($request->filled('priority')) {
            $ticket->priority_id = $request->priority;
        }

        $ticket->save();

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


    public function assignManagerToTeacherTicket($id)
    {
        try {
            $ticket           = TeacherSupportTicket::findOrFail($id);
            $support_managers = SupportManager::all();
            
            return response()->json([
                'success' => true,
                "html"    => view('admin.support.ajax.assign-manager-to-teacher-ticket')->with([
                    'ticket'           => $ticket,
                    'support_managers' => $support_managers,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function addSupportManagerToTeacherTicket(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);

        $validator = Validator::make($requestData, [
            'support_manager'   => 'required',
            'support_executive' => 'nullable',
        ]);

        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $ticket = TeacherSupportTicket::findOrFail($id);

                $data = [
                    'support_manager_id'   => $request->support_manager,
                    'support_executive_id' => $request->support_executive ?? null,
                ];

                $ticket->update($data);

                DB::commit();

                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code'    => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code'    => 422,
                'errors'  => $validator->errors(),
            ]);
        }
    }

    public function show($id)
    {
        try {
            $ticket          = StudentSupportTicket::findOrFail($id);
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id', $ticket->id)->get();

            return view('admin.support.ticket-chat-history')->with([
                'ticket'          => $ticket,
                'ticket_messages' => $ticket_messages,
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function addMessageToTicket(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);

        $validator = Validator::make($requestData, [
            'message'    => 'required',
            'attachment' => 'nullable',
            'status'     => 'required',
        ]);

        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $ticket = StudentSupportTicket::findOrFail($id);

                $data = [
                    'student_support_ticket_id' => $ticket->id,
                    'message'                   => $request->message,
                    'message_by'                => 'staff',
                    'support_staff_name'        => Auth::user()->name,
                    'support_staff_role'        => 'Admin',
                ];

                if ($request->hasFile('attachment')) {
                    $data['attachment'] = $request->attachment->store('admin/support-message/' . $ticket->ticket_number);
                }

                StudentSupportTicketMessage::create($data);

                $ticket->update([
                    'status' => $request->status,
                ]);

                DB::commit();

                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code'    => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code'    => 422,
                'errors'  => $validator->errors(),
            ]);
        }
    }

    public function createStudent()
    {
        return view('admin.support.create-student-ticket')->with([
            'reasons'          => ContactReason::whereNull('deleted_at')->whereHas('userTypes', fn($q) => $q->where('user_type', 'student'))->get(),
            'topics'           => SupportTopic::whereNull('deleted_at')->where('created_for', 'student')->get(),
            'priorities'       => Priority::all(),
            'ticket_statuses'  => SupportTicketStatus::all(),
            'support_managers' => SupportManager::all(),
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

    public function getExecutivesByManager($id)
    {
        $executives = SupportExecutive::where('support_manager_id', $id)->get();

        $html = '<option value="">Select Executive</option>';
        foreach ($executives as $e) {
            $html .= "<option value='{$e->id}'>{$e->full_name} - {$e->email}</option>";
        }

        return response()->json([
            'success' => true,
            'html'    => $html,
        ]);
    }

    public function storeStudent(Request $request)
    {
        $request->validate([
            'student_id'           => 'required|exists:students,id',
            'order_id'             => 'nullable|exists:student_orders,id',
            'contact_reason_id'    => 'required|exists:contact_reasons,id',
            'topic_id'             => 'required|exists:support_topics,id',
            'priority_id'          => 'required|exists:priorities,id',
            'status'               => 'required',
            'assign_to'            => 'required|in:admin,manager,executive',
            'support_manager_id'   => 'nullable|exists:support_managers,id',
            'support_executive_id' => 'nullable|exists:support_executives,id',
            'message'              => 'required|string',
            'attachment'           => 'nullable|file|mimes:jpg,png,pdf,docx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            // Generate Unique Ticket Number
            do {
                $ticketNumber = rand(100000, 999999);
            } while (StudentSupportTicket::where('ticket_number', $ticketNumber)->exists());

            // Assignment Mapping
            $managerId = null;
            $execId    = null;

            if ($request->assign_to == 'manager') {
                $managerId = $request->support_manager_id;
            }

            if ($request->assign_to == 'executive') {
                $managerId = $request->support_manager_id;
                $execId    = $request->support_executive_id;
            }

            // Save ticket
            $ticket = StudentSupportTicket::create([
                'ticket_number'        => $ticketNumber,
                'student_id'           => $request->student_id,
                'studentpackage_id'    => $request->order_id ?? null,
                'contact_reason_id'    => $request->contact_reason_id,
                'support_topic_id'     => $request->topic_id,
                'priority_id'          => $request->priority_id,
                'status_id'            => $request->status,
                'support_manager_id'   => $managerId,
                'support_executive_id' => $execId,
                'message'              => $request->message,
                'attachment'           => $request->hasFile('attachment')
                                            ? $request->attachment->store('admin/support-message/' . $ticketNumber)
                                            : null,
                'added_by'             => auth()->id(),
            ]);

            // Create first message (chat history)
            StudentSupportTicketMessage::create([
                'student_support_ticket_id' => $ticket->id,
                'message'                   => $request->message,
                'message_by'                => 'staff',
                'support_staff_name'        => auth()->user()->name,
                'support_staff_role'        => 'Admin',
                'attachment'                => $request->hasFile('attachment')
                                                ? $request->attachment->store('admin/support-message/' . $ticketNumber)
                                                : null,
            ]);

            DB::commit();

            return redirect()
                ->route('admin.manage-support-ticket-student')
                ->with('success', 'Support Ticket Created Successfully!');
        } catch (\Exception $ex) {
            DB::rollBack();
            return back()->with('error', $ex->getMessage())->withInput();
        }
    }

    public function createTeacher()
    {
        return view('admin.support.create-teacher-ticket')->with([
            'reasons'          => ContactReason::whereNull('deleted_at')->whereHas('userTypes', fn($q) => $q->where('user_type', 'teacher'))->get(),
            'topics'           => SupportTopic::whereNull('deleted_at')->where('created_for', 'teacher')->get(),
            'priorities'       => Priority::all(),
            'ticket_statuses'  => SupportTicketStatus::all(),
            'support_managers' => SupportManager::all(),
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
        $request->validate([
            'teacher_id'           => 'required|exists:teachers,id',
            'contact_reason_id'    => 'required|exists:contact_reasons,id',
            'topic_id'             => 'required|exists:support_topics,id',
            'priority_id'          => 'required|exists:priorities,id',
            'status'               => 'required',
            'assign_to'            => 'required|in:admin,manager,executive',
            'support_manager_id'   => 'nullable|exists:support_managers,id',
            'support_executive_id' => 'nullable|exists:support_executives,id',
            'message'              => 'required|string',
            'attachment'           => 'nullable|file|mimes:jpg,png,pdf,docx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            // Generate Unique Ticket Number
            do {
                $ticketNumber = rand(100000, 999999);
            } while (TeacherSupportTicket::where('ticket_number', $ticketNumber)->exists());

            // Assignment Mapping
            $managerId = null;
            $execId    = null;

            if ($request->assign_to == 'manager') {
                $managerId = $request->support_manager_id;
            }

            if ($request->assign_to == 'executive') {
                $managerId = $request->support_manager_id;
                $execId    = $request->support_executive_id;
            }

            // Save ticket
            $ticket = TeacherSupportTicket::create([
                'ticket_number'        => $ticketNumber,
                'teacher_id'           => $request->teacher_id,
                'contact_reason_id'    => $request->contact_reason_id,
                'support_topic_id'     => $request->topic_id,
                'priority_id'          => $request->priority_id,
                'status_id'            => $request->status,
                'support_manager_id'   => $managerId,
                'support_executive_id' => $execId,
                'message'              => $request->message,
                'attachment'           => $request->hasFile('attachment')
                                            ? $request->attachment->store('admin/support-message/' . $ticketNumber)
                                            : null,
                'added_by'             => auth()->id(),
            ]);

            // Create first message (chat history)
            TeacherSupportTicketMessage::create([
                'teacher_support_ticket_id' => $ticket->id,
                'message'                   => $request->message,
                'message_by'                => 'staff',
                'support_staff_name'        => auth()->user()->name,
                'support_staff_role'        => 'Admin',
                'attachment'                => $request->hasFile('attachment')
                                                ? $request->attachment->store('admin/support-message/' . $ticketNumber)
                                                : null,
            ]);

            DB::commit();

            return redirect()
                ->route('admin.manage-support-ticket-teacher')
                ->with('success', 'Support Ticket Created Successfully!');
        } catch (\Exception $ex) {
            DB::rollBack();
            return back()->with('error', $ex->getMessage())->withInput();
        }
    }
}
