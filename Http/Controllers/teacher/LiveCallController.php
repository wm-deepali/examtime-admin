<?php

namespace App\Http\Controllers\teacher;

use App\Classes\AgoraDynamicKey\RtcTokenBuilder;
use App\Events\LiveStreamMessage;
use App\Events\TeacherAcceptAgoraCall;
use App\Events\TeacherCallTokenUpdated;
use App\Events\TeacherLiveClassStatusUpdate;
use App\Events\TeacherRejectAgoraCall;
use App\Http\Controllers\Controller;
use App\Http\Resources\StudentTeacherOnCallLiveStreamingMessageResource;
use App\Http\Resources\StudentTeacherOnCallLiveStreamingResource;
use App\Http\Resources\StudentTeacherOnCallPackageResource;
use App\StudentTeacherOnCallLiveStreaming;
use App\StudentTeacherOnCallLiveStreamingMessage;
use App\StudentTeacherOnCallLiveStreamingPayment;
use App\StudentTeacherOnCallPackage;
use App\Teacher;
use App\InterviewSchedule;
use App\InterviewScheduleDetailTeacher;
use App\TeacherOnCallReview;
use App\User;
use App\InterviewReview;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\LiveClassSchedule;
use App\LiveClassAssignmentSubmission;
use Illuminate\Support\Facades\Storage;
class LiveCallController extends Controller
{

public function managescheduledclass(Request $request)
{
    try {
        $teacher = Auth::guard('teacher')->user();

       $live_class_streamings = LiveClassSchedule::with([
    'schedulemain:id,classroom_name,package_id',
    'schedulemain.package:id,name'
])

                       ->withCount([
    'studentjoined as attendees',
])
->withCount([
    'studentpackage as enrolled_students' => function ($q) {
        $q->join('students', 'students.id', '=', 'live_class_membership_student.student_id')
          ->select(DB::raw('COUNT(DISTINCT live_class_membership_student.student_id)'));
    }
])
            ->where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->where(function ($query) {

                // future sessions
                $query->whereDate('date', '>', now()->toDateString())

                // today but not finished
                ->orWhere(function ($q) {
                    $q->whereDate('date', now()->toDateString())
                      ->whereTime('end_time', '>=', now()->format('H:i:s'));
                });

            })
            ->orderBy('date')
            ->orderBy('start_time')
            ->paginate(10);

        if ($request->ajax()) {
            return view('teacher.live-class.ajax.live-class',
                compact('teacher','live_class_streamings'));
        }

        return view('teacher.live-class.manage-live-class',
            compact('teacher','live_class_streamings'));

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

public function completedScheduledClass(Request $request)
{
    try {
        $teacher = Auth::guard('teacher')->user();

       $live_class_streamings = LiveClassSchedule::with([
    'schedulemain:id,classroom_name,package_id',
    'schedulemain.package:id,name'
])
            ->withCount([
    'studentjoined as attendees',
])
->withCount([
    'studentpackage as enrolled_students' => function ($q) {
        $q->join('students', 'students.id', '=', 'live_class_membership_student.student_id')
          ->select(DB::raw('COUNT(DISTINCT live_class_membership_student.student_id)'));
    }
])

            ->where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->where(function ($query) {

                // past sessions
                $query->whereDate('date', '<', now()->toDateString())

                // today but already finished
                ->orWhere(function ($q) {
                    $q->whereDate('date', now()->toDateString())
                      ->whereTime('end_time', '<', now()->format('H:i:s'));
                });

            })
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->paginate(10);

        if ($request->ajax()) {
            return view('teacher.live-class.ajax.live-class',
                compact('teacher','live_class_streamings'));
        }

        return view('teacher.live-class.completed-live-class',
            compact('teacher','live_class_streamings'));

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

public function viewStudents($classId)
{
    try {
        $teacher = Auth::guard('teacher')->user();

        $class = LiveClassSchedule::with([
            'schedulemain.package',
            'studentpackage.student',   // enrolled students
            'studentjoined',            // attendance
            'submissions'               // ðŸ‘ˆ student assignments
        ])
        ->where('teacher_id', $teacher->id)
        ->findOrFail($classId);

        // map attendance by student
        $attendees = $class->studentjoined->keyBy('student_id');

        // map submissions by student
        $submissions = $class->submissions->keyBy('student_id');

        return view('teacher.live-class.students', compact(
            'class',
            'attendees',
            'submissions'
        ));

    } catch (\Exception $e) {
        dd($e->getMessage());
    }
}

public function saveAssignmentRemark(Request $request)
{
    $request->validate([
        'submission_id' => 'required|exists:live_class_assignment_submissions,id',
        'remarks' => 'nullable|string',
        'teacher_pdf' => 'nullable|file|mimes:pdf|max:2048' // ✅ validation
    ]);

    $submission = LiveClassAssignmentSubmission::findOrFail($request->submission_id);

    // ✅ HANDLE PDF UPLOAD
    if ($request->hasFile('teacher_pdf')) {

        // delete old file (optional but recommended)
        if ($submission->teacher_pdf && \Storage::disk('public')->exists($submission->teacher_pdf)) {
            \Storage::disk('public')->delete($submission->teacher_pdf);
        }

        $file = $request->file('teacher_pdf');
        $path = $file->store('teacher_pdfs', 'public');

        $submission->teacher_pdf = $path;
    }

    // ✅ SAVE REMARK
    $submission->remarks = $request->remarks;

    $submission->save();

    return response()->json([
        'success' => true,
        'message' => 'Remark & PDF saved successfully'
    ]);
}



public function uploadAssignment(Request $request)
{
    $request->validate([
        'assignment' => 'required|file|max:20480|mimes:pdf,doc,docx,jpg,png'
    ]);

    $class = LiveClassSchedule::findOrFail($request->schedule_id);

    if ($request->hasFile('assignment')) {

        // ✅ delete old assignment if exists
        if ($class->assignment_file) {
            Storage::disk('public')->delete($class->assignment_file);
        }

        // ✅ store file in teacher-assignments folder
        $path = $request->file('assignment')
            ->store('teacher-assignments', 'public');

        // save full path (recommended)
        $class->assignment_file = $path;
        $class->save();
    }

    return response()->json([
        'success' => true,
        'message' => 'Assignment uploaded successfully'
    ]);
}


    public function manageinterviewscheduled(Request $request)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
          $live_class_streamings = InterviewScheduleDetailTeacher::with(['package','interviewschedule','studentorder'])
    ->whereRaw("FIND_IN_SET(?, teacher_id)", [$teacher->id])
    ->where(function ($q) {
        $q->where('date', '>', now()->toDateString()) // future dates
          ->orWhere(function ($q) {
              $q->where('date', now()->toDateString())
                ->where('end_time', '>=', now()->toTimeString()); // today but not finished
          });
    })
    ->orderBy('date')
    ->orderBy('start_time')
    ->paginate(10);

            if($request->ajax()) {
                return view('teacher.interview.ajax.interview')->with([
                    'teacher' => $teacher,
                    'live_class_streamings' => $live_class_streamings,
                ]);
            } else {
                return view('teacher.interview.manage-interview')->with([
                    'teacher' => $teacher,
                    'live_class_streamings' => $live_class_streamings,
                ]);
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }
 public function manageinterviewcompleted(Request $request)
{
    try {

        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

        $live_class_streamings = InterviewScheduleDetailTeacher::with(['package','interviewschedule','studentorder'])
            ->whereRaw("FIND_IN_SET(?, teacher_id)", [$teacher->id])

            // ✅ finished
            ->where(function ($q) {
                $q->where('date', '<', now()->toDateString())
                  ->orWhere(function ($q2) {
                      $q2->where('date', now()->toDateString())
                         ->where('end_time', '<', now()->toTimeString());
                  });
            })

            // ✅ ONLY attempted
            ->where(function ($q) {
                $q->whereNotNull('student_join_at')
                  ->orWhereNotNull('call_started_at');
            })

            ->orderByDesc('date')
            ->orderByDesc('end_time')
            ->paginate(10);

        if ($request->ajax()) {
            return view('teacher.interview.ajax.interview-completed', compact('teacher','live_class_streamings'));
        }

        return view('teacher.interview.manage-interview-completed', compact('teacher','live_class_streamings'));

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

public function manageinterviewnotattempted(Request $request)
{
    try {

        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

        $live_class_streamings = InterviewScheduleDetailTeacher::with(['package','interviewschedule'])
            ->whereRaw("FIND_IN_SET(?, teacher_id)", [$teacher->id])

            // ✅ finished interviews
            ->where(function ($q) {
                $q->where('date', '<', now()->toDateString())
                  ->orWhere(function ($q2) {
                      $q2->where('date', now()->toDateString())
                         ->where('end_time', '<', now()->toTimeString());
                  });
            })

            // ✅ NOT ATTEMPTED CONDITION
            ->whereNull('student_join_at')
            ->whereNull('call_started_at')

            ->orderByDesc('date')
            ->orderByDesc('end_time')
            ->paginate(10);

        if ($request->ajax()) {
            return view('teacher.interview.ajax.interview-not-attempted')->with([
                'teacher' => $teacher,
                'live_class_streamings' => $live_class_streamings,
            ]);
        } else {
            return view('teacher.interview.manage-interview-not-attempted')->with([
                'teacher' => $teacher,
                'live_class_streamings' => $live_class_streamings,
            ]);
        }

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

public function viewInterviewStudents($id)
{
    try {

        $interview = InterviewScheduleDetailTeacher::with([
            'student',
            'interviewschedule'
        ])->findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | CHECK IF TEACHER ALREADY SUBMITTED MARKS
        |--------------------------------------------------------------------------
        */
        $review = \App\InterviewTeacherMark::where([
            'interview_id' => $id,
            'teacher_id'   => auth()->guard('teacher')->id(),
        ])->first();

        /*
        |--------------------------------------------------------------------------
        | GET MARK RANGE
        |--------------------------------------------------------------------------
        */
        $minMarks = 0;
        $maxMarks = 100;

        if ($interview->commision_id) {
            $commission = \App\CompetitiveCommission::find($interview->commision_id);

            if ($commission) {
                $minMarks = $commission->interview_min_marks ?? 0;
                $maxMarks = $commission->interview_max_marks ?? 100;
            }
        }

        return view('teacher.interview.students', [
            'interview' => $interview,
            'student'   => $interview->student,
            'review'    => $review,   // may be null (first time)
            'minMarks'  => $minMarks,
            'maxMarks'  => $maxMarks
        ]);

    } catch (\Exception $e) {
        return back()->with('error', 'Unable to load students');
    }
}

public function submitMarks(Request $request, $id)
{
    try {

        $interview = InterviewScheduleDetailTeacher::findOrFail($id);

        // get commission for range validation
        $commission = \App\CompetitiveCommission::find($interview->commision_id);

        $min = $commission->interview_min_marks ?? 0;
        $max = $commission->interview_max_marks ?? 100;

        $request->validate([
            'marks' => "required|integer|min:$min|max:$max",
            'remarks' => 'nullable|string|max:1000',
        ]);

        \App\InterviewTeacherMark::updateOrCreate(
            [
                'interview_id' => $id,
                'teacher_id'   => auth()->guard('teacher')->id(),
            ],
            [
                'student_id' => $interview->student_id,
                'marks'      => $request->marks,
                'remarks'    => $request->remarks,
            ]
        );

        return response()->json([
            'success' => true
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => 'Unable to save marks'
        ]);
    }
}

    public function callHistoryDetail($live_stream_id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('id',$live_stream_id)->where('teacher_id',$teacher->id)->firstOrFail();
            $student_teacher_on_call_live_streaming_messages= StudentTeacherOnCallLiveStreamingMessage::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            $student_teacher_on_call_live_streaming_message_files= StudentTeacherOnCallLiveStreamingMessage::whereNotNull('attachment')->where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            return view('teacher.teacher-on-call.call-history-detail')->with([
                'teacher' => $teacher,
                'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                'student_teacher_on_call_live_streaming_messages' => $student_teacher_on_call_live_streaming_messages,
                'student_teacher_on_call_live_streaming_message_files' => $student_teacher_on_call_live_streaming_message_files,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function callInvoice()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return view('teacher.teacher-on-call.call-invoice')->with([
                'teacher' => $teacher,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function callPayment()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            $ongoing_teachers = Teacher::where('id',$teacher->id)->get();
            foreach($ongoing_teachers as $ongoing_teacher) {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$ongoing_teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
                $ongoing_teacher->total_calls = $student_teacher_on_call_live_streamings->count();
                $ongoing_teacher->total_in_minutes = $student_teacher_on_call_live_streamings->SUM('total_in_minutes');
                $ongoing_teacher->teacher_remuneration_amount_payable = $student_teacher_on_call_live_streamings->SUM('teacher_remuneration_amount_payable');
                $ongoing_teacher->weekStart = $now->startOfWeek()->format('d M');
                $ongoing_teacher->weekEnd = $now->endOfWeek()->format('d M');
                $ongoing_teacher->latest_date = $student_teacher_on_call_live_streamings->first()->created_at ?? '-';
            }
            $pending_teachers = Teacher::where('id',$teacher->id)->get();
            foreach($pending_teachers as $pending_teacher) {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$pending_teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
                $pending_teacher->total_calls = $student_teacher_on_call_live_streamings->count();
                $pending_teacher->total_in_minutes = $student_teacher_on_call_live_streamings->SUM('total_in_minutes');
                $pending_teacher->teacher_remuneration_amount_payable = $student_teacher_on_call_live_streamings->SUM('teacher_remuneration_amount_payable');
                $pending_teacher->latest_date = $student_teacher_on_call_live_streamings->first()->created_at ?? '-';
                $pending_teacher->payOut_from = (isset($student_teacher_on_call_live_streamings->last()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->last()->created_at)->format('d M Y') : '-';
                $pending_teacher->payOut_to = (isset($student_teacher_on_call_live_streamings->first()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->first()->created_at)->format('d M Y') : '-';
            }
            $released_payments = StudentTeacherOnCallLiveStreamingPayment::where('teacher_id',$teacher->id)->get();
            return view('teacher.teacher-on-call.call-payment')->with([
                'teacher' => $teacher,
                'ongoing_teachers' => $ongoing_teachers,
                'pending_teachers' => $pending_teachers,
                'released_payments' => $released_payments,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function fetchCallPaymentList($payment_type)
    {
        try{
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            if($payment_type == 'ongoing') {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
            } elseif($payment_type == 'pending') {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
            } else {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('teacher_payment_status','released')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('teacher.teacher-on-call.ajax.teacher-call-list')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchReleasedPaymentCallList($payment_id)
    {
        try{
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $live_stream_payment = StudentTeacherOnCallLiveStreamingPayment::where('teacher_id',$teacher->id)->where('id',$payment_id)->firstOrFail();
            $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->whereIn('id',explode(',',$live_stream_payment->student_teacher_on_call_live_streaming_ids))->where('teacher_id',$teacher->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('teacher.teacher-on-call.ajax.teacher-call-list')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function callPaymentInvoice($transaction_number)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $live_stream_payment = StudentTeacherOnCallLiveStreamingPayment::where('teacher_id',$teacher->id)->where('transaction_number',$transaction_number)->firstOrFail();
            $admin = User::findOrFail(2);
            return view('teacher.teacher-on-call.call-payment-invoice')->with([
                'teacher' => $teacher,
                'live_stream_payment' => $live_stream_payment,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function chatHistory()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return view('teacher.chat-history')->with([
                'teacher' => $teacher,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function orderHistory()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return view('teacher.order-history')->with([
                'teacher' => $teacher,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function billingHistory()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return view('teacher.billing-history')->with([
                'teacher' => $teacher,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function payment()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            
            return view('teacher.payment')->with([
                'teacher' => $teacher,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function attendCall()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return view('teacher.teacher-on-call.attend-teacher-on-call')->with([
                'teacher' => $teacher,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function endCall()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return view('teacher.teacher-on-call.end-call')->with([
                'teacher' => $teacher,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function updateTeacherOnCallTeacherStatus(Request $request)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $teacher->update([
                'teacher_on_call_status' => ($teacher->teacher_on_call_status == 'offline') ? 'online' : 'offline',
                'call_status' => ($teacher->teacher_on_call_status == 'offline') ? 'available' : $teacher->call_status,
            ]);
            broadcast(new TeacherLiveClassStatusUpdate($teacher))->toOthers();
            return response()->json([
                "success" => true,
                "teacher_on_call_status" => $teacher->teacher_on_call_status,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
            ]);
        }
    }

    public function rejectCall(Request $request)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('id',$request->student_teacher_on_call_live_streaming_id)->where('teacher_id',$teacher->id)->where('student_id',$request->student_id)->firstOrFail();
            $student_teacher_on_call_live_streaming->update([
                'call_status' => 'rejected',
            ]);
            $teacher->update([
                'call_status' => 'available',
            ]);
            broadcast(new TeacherLiveClassStatusUpdate($teacher))->toOthers();
            broadcast(new TeacherRejectAgoraCall($student_teacher_on_call_live_streaming))->toOthers();
            DB::commit();
            return response()->json([
                "success" => true,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                "success" => false,
                "msgText" => $ex->getMessage()
            ]);
        }
    }

    public function acceptCall(Request $request)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('id',$request->student_teacher_on_call_live_streaming_id)->where('teacher_id',$teacher->id)->where('student_id',$request->student_id)->firstOrFail();
            $student_teacher_on_call_live_streaming->update([
                'call_status' => 'answered',
            ]);
            broadcast(new TeacherAcceptAgoraCall($teacher));
            
            DB::commit();
            return response()->json([
                "success" => true,
                'live_stream_order_number' => $student_teacher_on_call_live_streaming->live_stream_order_number,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                "success" => false,
                "msgText" => $ex->getMessage()
            ]);
        }
    }

    public function liveStream($live_stream_order_number)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('live_stream_order_number',$live_stream_order_number)->where('teacher_id',$teacher->id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($student_teacher_on_call_live_streaming->student_teacher_on_call_package_id);
            if($student_teacher_on_call_live_streaming->call_status == 'answered') {
                return view('teacher.teacher-on-call.live-streaming')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_package' => $student_teacher_on_call_package,
                    'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                ]);
            } else {
                return redirect(route('teacher.dashboard'))->with('error','Call Ended');
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function generateAgoraToken($live_streaming_id,$uid)
    {
        $appID = env('AGORA_APP_ID');
        $appCertificate = env('AGORA_APP_CERTIFICATE');
        $channelName = $live_streaming_id;
        $user = $uid;
        $role = RtcTokenBuilder::RoleAttendee;
        $expireTimeInSeconds = 3600;
        $currentTimestamp = now()->getTimestamp();
        $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;

        $token = RtcTokenBuilder::buildTokenWithUserAccount($appID, $appCertificate, $channelName, $user, $role, $privilegeExpiredTs);

        return response()->json([
            'token' => $token,
        ]);
    }

    public function assignUuidTokenToLiveStream(Request $request,$live_stream_id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)->where('id',$live_stream_id)->firstOrFail();
            $student_teacher_on_call_live_streaming->update([
                'room_uuid' => $request->room_uuid,
                'teacher_uid' => $request->teacher_uid,
                'teacher_screen_share_uid' => $request->teacher_screen_share_uid,
            ]);
            broadcast(new TeacherCallTokenUpdated($student_teacher_on_call_live_streaming))->toOthers();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function addLiveStreamMessage(Request $request,$live_stream_id)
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
                $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
                $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)->where('id',$live_stream_id)->firstOrFail();
                $data = array(
                    'student_teacher_on_call_live_streaming_id' => $student_teacher_on_call_live_streaming->id,
                    'student_id' => Null,
                    'teacher_id' => $teacher->id,
                    'student_name' => Null,
                    'teacher_name' => $teacher->full_name,
                    'message_by' => 'teacher',
                    'message' => $request->message,
                );

                if($request->hasFile('attachment')) {
                    $data['attachment'] = $request->attachment->store('live-stream/'.$student_teacher_on_call_live_streaming->live_stream_order_number.'/messages');
                }
                $live_stream_message = StudentTeacherOnCallLiveStreamingMessage::create($data);
                broadcast(new LiveStreamMessage($live_stream_message))->toOthers();
                DB::commit();
                return response()->json([
                    'success' => true,
                    'live_stream_message' => new StudentTeacherOnCallLiveStreamingMessageResource($live_stream_message),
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

    public function endVideoCall(Request $request,$student_teacher_on_call_live_streaming_id)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student_teacher_on_call_live_streaming->student_id)->firstOrFail();
            if($student_teacher_on_call_live_streaming->call_status != 'completed') {
                $startTime = Carbon::parse($student_teacher_on_call_live_streaming->start_time);
                $endTime = now();
                $total_in_seconds = $endTime->diffInSeconds($startTime);
                $total_in_minutes = ($endTime->diffInMinutes($startTime) > 0) ? $endTime->diffInMinutes($startTime) : 1;
                if($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_minute') {
                    $teacher_remuneration_amount_payable = $total_in_minutes * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
                } elseif($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_hour') {
                    $teacher_remuneration_amount_payable = ($total_in_minutes/60) * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
                }
                $student_teacher_on_call_live_streaming->update([
                    'end_time' => $endTime,
                    'total_in_seconds' => $total_in_seconds,
                    'total_in_minutes' => $total_in_minutes,
                    'teacher_remuneration_amount_payable' => round($teacher_remuneration_amount_payable,2),
                    'call_status' => 'completed',
                ]);
                $student_teacher_on_call_package->update([
                    'total_minutes_used' => $student_teacher_on_call_package->total_minutes_used + $total_in_minutes ,
                    'total_minutes_remaining' => $student_teacher_on_call_package->total_minutes_remaining - $total_in_minutes,
                ]);
                $teacher->update([
                    'call_status' => 'available',
                ]);
                broadcast(new TeacherLiveClassStatusUpdate($teacher));
            }
            DB::commit();
            return response()->json([
                'success' => true,
                'student_teacher_on_call_package' => new StudentTeacherOnCallPackageResource($student_teacher_on_call_package),
                'student_teacher_on_call_live_streaming' => new StudentTeacherOnCallLiveStreamingResource($student_teacher_on_call_live_streaming),
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function submitLiveStreamFeedback(Request $request,$live_stream_id)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)->where('id',$live_stream_id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student_teacher_on_call_live_streaming->student_id)->firstOrFail();
            $teacher_on_call_review = TeacherOnCallReview::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->firstOrFail();
            $teacher_on_call_review->update([
                'student_rating' => $request->rating,
                'student_review' => $request->review,
            ]);
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}