<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\ContactReason;
use App\SupportTopic;
use App\Studentorder;
use App\StudentSupportTicket;
use App\StudentSupportTicketMessage;
use App\SupportTicketStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Student;
use App\StudentWalletHistory;

class StudentSupportTicketController extends Controller
{
    /**
     * GET: Student Ticket List (No Pagination)
     */
    public function list(Request $request)
    {
        $student = Auth::user();

        $status = $request->status;
        $search = $request->search;

        $query = StudentSupportTicket::with('reason', 'ticket_status', 'support_topic')
                    ->where('student_id', $student->id);

        // Filter by status
        if ($status) {
            $statusId = SupportTicketStatus::where('name', $status)->value('id');
            if ($statusId) {
                $query->where('status_id', $statusId);
            }
        }

        // Search by ticket number
        if ($search) {
            $query->where('ticket_number', 'LIKE', "%$search%");
        }

        $tickets = $query->latest()->get();

        return response()->json([
            'success' => true,
            'tickets' => $tickets->map(function ($t) {
                return [
                    'id'            => $t->id,
                    'ticket_number' => $t->ticket_number,
                    'order_number'  => optional($t->studentpackage)->order_number,
                    'topic'         => optional($t->support_topic)->name,
                    'reason'        => optional($t->reason)->reason,
                    'status'        => optional($t->ticket_status)->name,
                    'message'       => $t->message ?? '',
                    'attachment'    => $t->attachment,
                    'created_at'    => $t->created_at->format('d M Y H:i A'),
                ];
            }),
        ]);
    }


    /**
     * GET: Support Ticket Form Dropdown Data
     */
    public function formData(Request $request)
    {
        $student = Auth::user();

        return response()->json([
            'success' => true,

            'orders' => Studentorder::where('student_id', $student->id)
                ->latest()
                ->select('id', 'order_number', 'created_at')
                ->get()
                ->map(fn($o) => [
                    'id'          => $o->id,
                    'order_number'=> strtoupper($o->order_number),
                    'date'        => $o->created_at->format('d F Y'),
                ]),

            'contact_reasons' => ContactReason::whereNull('deleted_at')
                ->whereHas('userTypes', fn($q) => $q->where('user_type', 'student'))
                ->select('id', 'reason')
                ->get(),

            'topics' => SupportTopic::whereNull('deleted_at')
                ->where('created_for', 'student')
                ->select('id', 'name', 'contact_reason_id')
                ->get(),
        ]);
    }


    /**
     * POST: Create Support Ticket
     */
    public function store(Request $request)
    {
        $request->validate([
            'order_id'            => 'required|exists:student_orders,id',
            'contact_reason_id'   => 'required|exists:contact_reasons,id',
            'topic_id'            => 'required|exists:support_topics,id',
            'message'             => 'required|string',
            'attachment'          => 'nullable|file|mimes:jpg,png,pdf,docx|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $student = Auth::user();

            // Generate unique ticket number
            do {
                $ticketNumber = rand(100000, 999999);
            } while (StudentSupportTicket::where('ticket_number', $ticketNumber)->exists());

            // Create Ticket
            $ticket = StudentSupportTicket::create([
                'ticket_number'     => $ticketNumber,
                'student_id'        => $student->id,
                'studentpackage_id' => $request->order_id,
                'contact_reason_id' => $request->contact_reason_id,
                'support_topic_id'  => $request->topic_id,
                'status_id'         => SupportTicketStatus::where('name','open')->value('id'),
                'added_by'          => $student->id,
                'message'           => $request->message,
                'attachment'        => $request->hasFile('attachment')
                                        ? $request->attachment->store('admin/support-message/'.$ticketNumber)
                                        : null,
            ]);

            // Save first message
            StudentSupportTicketMessage::create([
                'student_support_ticket_id' => $ticket->id,
                'message'                   => $request->message,
                'message_by'                => 'student',
                'student_name'              => $student->name,
                'attachment'                => $request->hasFile('attachment')
                                             ? $request->attachment->store('student/support-message/'.$ticketNumber)
                                             : null,
            ]);

            DB::commit();

            return response()->json([
                'success'       => true,
                'ticket_number' => $ticketNumber,
                'message'       => 'Support ticket created successfully.'
            ]);

        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage()
            ], 500);
        }
    }


    /**
     * GET: Ticket Detail + Messages
     */
    public function detail($ticket_number)
    {
        $student = Auth::user();

        $ticket = StudentSupportTicket::with([
            'reason',
            'ticket_status',
            'support_topic' => fn($q) => $q->withTrashed(),
            'studentpackage'
        ])
        ->where('ticket_number', $ticket_number)
        ->where('student_id', $student->id)
        ->first();

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found'
            ], 404);
        }

        $messages = StudentSupportTicketMessage::where('student_support_ticket_id', $ticket->id)
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'ticket' => [
                'ticket_number' => $ticket->ticket_number,
                'order_number'  => optional($ticket->studentpackage)->order_number,
                'topic'         => optional($ticket->support_topic)->name,
                'reason'        => optional($ticket->reason)->reason,
                'status'        => optional($ticket->ticket_status)->name,
                'created_at'    => $ticket->created_at->format('d M Y h:i A'),
            ],
            'messages' => $messages
        ]);
    }


    /**
     * POST: Reply to Ticket
     */
    public function reply(Request $request, $ticket_number)
    {
        $request->validate([
            'message'    => 'required|string',
            'attachment' => 'nullable|file',
        ]);

        DB::beginTransaction();
        try {
            $student = Auth::user();

            $ticket = StudentSupportTicket::where('ticket_number', $ticket_number)
                        ->where('student_id', $student->id)
                        ->firstOrFail();

            $data = [
                'student_support_ticket_id' => $ticket->id,
                'message'                   => $request->message,
                'message_by'                => 'student',
                'student_name'              => $student->name,
            ];

            if ($request->hasFile('attachment')) {
                $data['attachment'] = $request->attachment->store('student/support-message/'.$ticket->ticket_number);
            }

            $ticketMessage = StudentSupportTicketMessage::create($data);

            // Move ticket status from open → in-progress
            // $openId     = SupportTicketStatus::where('name','open')->value('id');
            // $progressId = SupportTicketStatus::where('name','in-progress')->value('id');

            // if ($ticket->status_id == $openId) {
            //     $ticket->update(['status_id' => $progressId]);
            // }

            DB::commit();

            return response()->json([
                'success'        => true,
                'ticket_message' => $ticketMessage,
                'message'        => 'Reply sent successfully!'
            ]);

        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage()
            ], 400);
        }
    }
    
   public function getMyReferrals()
{
    try {

      $student = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | 1️⃣ People I Referred (Sender View)
        |--------------------------------------------------------------------------
        */

        $myReferrals = Student::where('referred_by', $student->referral_code)
            ->get()
            ->map(function ($ref) {

                $status = $ref->sender_amount_status === 'success'
                    ? 'Activated'
                    : 'Not Activated';

                return [
                    'date_time' => $ref->created_at->format('d M Y h:i A'),
                    'name' => $ref->name,
                    'status' => $status,
                    'credit_points' => $ref->sender_amount ?? 0,
                    'credited_on' => $ref->sender_amount_status === 'success'
                        ? optional($ref->updated_at)->format('d M Y h:i A')
                        : null,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ Who Referred Me (Receiver View)
        |--------------------------------------------------------------------------
        */

        // $referredBy = null;

        // if ($student->referred_by) {

        //     $sender = Student::where('referral_code', $student->referred_by)
        //         ->first();

        //     if ($sender) {

        //         $status = $student->receiver_amount_status === 'success'
        //             ? 'Activated'
        //             : 'Not Activated';

        //         $referredBy = [
        //             'date_time' => $student->created_at->format('d M Y h:i A'),
        //             'name' => $sender->name,
        //             'status' => $status,
        //             'credit_points' => $student->receiver_amount ?? 0,
        //             'credited_on' => $student->receiver_amount_status === 'success'
        //                 ? optional($student->updated_at)->format('d M Y h:i A')
        //                 : null,
        //         ];
        //     }
        // }

        return response()->json([
            'success' => true,
            'data' => $myReferrals,
            // 'who_referred_me' => $referredBy
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}


public function checkWelcomeBonus(Request $request)
{
    $student = auth()->user();

    if (!$student) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated'
        ], 401);
    }

    // Check if welcome bonus transaction exists
    $welcomeBonus = StudentWalletHistory::where('student_id', $student->id)
        ->where('transaction_detail', 'welcome_bonus')
        ->where('transaction_status', 'success')
        ->first();

    if ($welcomeBonus && !$student->welcome_bonus_popup_shown) {

        // Mark as shown
        $student->update([
            'welcome_bonus_popup_shown' => true
        ]);

        return response()->json([
            'success' => true,
            'show_popup' => true,
            'amount' => $welcomeBonus->amount,
            'message' => 'Congratulations! You have earned 100 Points, points have been credited to your The Exam Time Wallet'
        ]);
    }

    return response()->json([
        'success' => true,
        'show_popup' => false
    ]);
}


}
