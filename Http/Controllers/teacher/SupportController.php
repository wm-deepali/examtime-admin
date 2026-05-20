<?php

namespace App\Http\Controllers\teacher;

use App\Http\Controllers\Controller;
use App\StudentTest;
use App\Teacher;
use App\TeacherSupportTicket;
use App\TeacherSupportTicketMessage;
use App\ContactReason;
use App\SupportTopic;
use App\Priority;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
        $tickets = TeacherSupportTicket::latest()->where('teacher_id', $teacher->id)->paginate(10);

        if($request->ajax()) {
            return view('teacher.support.ajax.manage-support')->with([
                'teacher' => $teacher,
                'tickets' => $tickets,
            ]);
        } 
        
        return view('teacher.support.manage-support')->with([
            'teacher' => $teacher,
            'tickets' => $tickets,
        ]);
    }

    public function create() {}

    public function store(Request $request) {}

    public function show($id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $ticket = TeacherSupportTicket::where('teacher_id', $teacher->id)
                        ->where('ticket_number', $id)
                        ->firstOrFail();

            $ticket_messages = TeacherSupportTicketMessage::where('teacher_support_ticket_id', $ticket->id)->get();

            return view('teacher.support.support-chat')->with([
                'teacher'         => $teacher,
                'ticket'          => $ticket,
                'ticket_messages' => $ticket_messages,
            ]);

        } catch (\Exception $ex) {}
    }

    public function edit($id) {}

    public function update(Request $request, $id) {}

    public function destroy($id) {}

    public function generateTicketModal()
    {
        try {
            $teacher = Auth::guard('teacher')->user();

            return response()->json([
                'success' => true,
                'html'    => view('teacher.support.ajax.generate-ticket')->with([
                    'teacher'   => $teacher,
                    'reasons'   => ContactReason::whereNull('deleted_at')
                                    ->whereHas('userTypes', fn($q) => $q->where('user_type','teacher'))
                                    ->get(),
                    'topics'    => SupportTopic::whereNull('deleted_at')
                                    ->where('created_for','teacher')
                                    ->get(),
                    // 'priorities'=> Priority::all(),
                ])->render(),
            ]);

        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function generateTicket(Request $request)
    {
        $teacher = Auth::guard('teacher')->user();

        $request->validate([
            'contact_reason_id' => 'required|exists:contact_reasons,id',
            'support_topic_id'  => 'required',
            // 'priority_id'       => 'required|exists:priorities,id',
            'message'           => 'required|string',
            'attachment'        => 'nullable|file|mimes:jpg,png,pdf,docx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            do {
                $ticket_number = 'TKT-' . rand(100000, 999999);
            } while (TeacherSupportTicket::where('ticket_number', $ticket_number)->exists());

            $ticket = TeacherSupportTicket::create([
                'ticket_number'     => $ticket_number,
                'teacher_id'        => $teacher->id,
                'contact_reason_id' => $request->contact_reason_id,
                'support_topic_id'  => ($request->support_topic_id == 'other') ? null : $request->support_topic_id,
                'other_topic'       => $request->other_topic,
                // 'priority_id'       => $request->priority_id,
                'message'           => $request->message,
                'attachment'        => $request->hasFile('attachment')
                                        ? $request->attachment->store('teacher/'.$teacher->code.'/support/'.$ticket_number)
                                        : null,
                'added_by'          => $teacher->id,
                'status_id'         => \App\SupportTicketStatus::where('name', 'open')->value('id'),
            ]);

            TeacherSupportTicketMessage::create([
                'teacher_support_ticket_id' => $ticket->id,
                'teacher_id'                => $teacher->id,
                'teacher_name'              => $teacher->first_name.' '.$teacher->last_name,
                'message'                   => $request->message,
                'message_by'                => 'teacher',
                'attachment'                => $request->hasFile('attachment')
                                                ? $request->attachment->store('teacher/'.$teacher->code.'/support/'.$ticket_number)
                                                : null,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ticket generated successfully',
            ]);

        } catch (\Exception $ex) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'code'    => 400,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function addMessageToTicket(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);

        $validator = Validator::make($requestData, [
            'message'    => 'required',
            'attachment' => 'nullable',
        ]);

        if(!$validator->passes()) {
            return response()->json([
                'success' => false,
                'code'    => 422,
                'errors'  => $validator->errors(),
            ]);
        }

        try {
            DB::beginTransaction();

            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $ticket  = TeacherSupportTicket::where('teacher_id', $teacher->id)
                        ->where('id', $id)
                        ->firstOrFail();

            $data = [
                'teacher_support_ticket_id' => $ticket->id,
                'teacher_id'                => $teacher->id,
                'teacher_name'              => $teacher->first_name.' '.$teacher->last_name,
                'message'                   => $request->message,
                'message_by'                => 'teacher',
            ];

            if($request->hasFile('attachment')) {
                $data['attachment'] = $request->attachment
                    ->store('teacher/'.$teacher->code.'/support-message/'.$ticket->ticket_number);
            }

            TeacherSupportTicketMessage::create($data);

            DB::commit();

            return response()->json(['success' => true]);

        } catch (\Exception $ex) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'code'    => 400,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
