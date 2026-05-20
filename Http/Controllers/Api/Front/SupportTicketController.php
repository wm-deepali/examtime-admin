<?php

namespace App\Http\Controllers\Api\Front;

use App\Events\NewChatMessage;
use App\Http\Controllers\Controller;
use App\Http\Resources\StudentSupportTicketMessageResource;
use App\Student;
use App\StudentSupportTicket;
use App\StudentSupportTicketMessage;
use App\SupportTicketStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupportTicketController extends Controller
{
    public function studentSupportTicketDetail($ticket_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $ticket = StudentSupportTicket::where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id',$ticket->id)->get();
            return response()->json([
                'ticket' => $ticket,
                'ticket_messages' => StudentSupportTicketMessageResource::collection($ticket_messages),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function addMessageToStudentTicket(Request $request,$ticket_number)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'message' => 'required',
            'attachment' => 'nullable',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $ticket = StudentSupportTicket::where('student_id',$student->id)->where('ticket_number',$ticket_number)->firstOrFail();
                $newMessage = new StudentSupportTicketMessage;
                $newMessage->student_support_ticket_id = $ticket->id;
                $newMessage->student_id = $student->id;
                $newMessage->student_name = $student->name;
                $newMessage->message = $request->message;
                if($request->hasFile('attachment')) {
                    $newMessage->attachment = $request->attachment->store('student/'.$student->registration_number.'/support-message/'.$ticket->ticket_number);
                }
                $newMessage->save();
                $ticket->update([
                    'status' => 'open',
                ]);
                broadcast(new NewChatMessage($newMessage))->toOthers();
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
}
