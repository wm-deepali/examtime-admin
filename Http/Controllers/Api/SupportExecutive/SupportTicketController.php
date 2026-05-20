<?php

namespace App\Http\Controllers\Api\SupportExecutive;

use App\Events\NewChatMessage;
use App\Http\Controllers\Controller;
use App\Http\Resources\StudentSupportTicketMessageResource;
use App\StudentSupportTicket;
use App\StudentSupportTicketMessage;
use App\SupportExecutive;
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
            $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
            $ticket = StudentSupportTicket::where('ticket_number',$ticket_number)->where('support_executive_id',$support_executive->id)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id',$ticket->id)->get();
            $ticket_statuses = SupportTicketStatus::where('status','active');
            return response()->json([
                'ticket' => $ticket,
                'ticket_messages' => StudentSupportTicketMessageResource::collection($ticket_messages),
                'ticket_statuses' => $ticket_statuses,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchSupportTicketStatuses()
    {
        try {
            $support_ticket_statuses = SupportTicketStatus::where('status','active')->get();
            return response()->json([
                'support_ticket_statuses' => $support_ticket_statuses,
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
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $support_executive = SupportExecutive::findOrFail(Auth::guard('support_executive')->user()->id);
                $ticket = StudentSupportTicket::where('support_executive_id',$support_executive->id)->where('ticket_number',$ticket_number)->firstOrFail();
                $newMessage = new StudentSupportTicketMessage;
                $newMessage->student_support_ticket_id = $ticket->id;
                $newMessage->message = $request->message;
                $newMessage->message_by = 'staff';
                $newMessage->support_staff_name = $support_executive->full_name;
                $newMessage->support_staff_role = 'Support Executive';
                if($request->hasFile('attachment')) {
                    $newMessage->attachment = $request->attachment->store('admin/support-message/'.$ticket->ticket_number);
                }
                $newMessage->save();
                $ticket->update([
                    'status' => $request->status,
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
