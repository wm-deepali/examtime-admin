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
use App\Http\Resources\StudentLiveClassStreamingResource;
use App\Http\Resources\StudentTeacherOnCallPackageResource;
use App\StudentLiveClassStreaming;
use App\StudentLiveClassStreamingMessage;
use App\StudentLiveClassStreamingPayment;
use App\StudentTeacherOnCallPackage;
use App\Teacher;
use App\Student;
use App\TeacherOnCallReview;
use App\User;
use App\InterviewScheduleDetailTeacher;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\LiveClassSchedule;
use App\InterviewSchedule;
use App\PermissionSetting;
use App\Traits\ZoomTrait;
use App\InterviewReview;
use App\Events\ScreenShareEvent;
use Illuminate\Support\Facades\Cache;

class TeacherInterviewController extends Controller
{
    use ZoomTrait;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('teacher.live-class.manage-teacher-on-call');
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

    public function callHistory(Request $request)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streamings = StudentLiveClassStreaming::latest()->where('teacher_id',$teacher->id)->paginate(10);
            if($request->ajax()) {
                return view('teacher.live-class.ajax.call-history')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ]);
            } else {
                return view('teacher.live-class')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ]);
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function callHistoryDetail($live_stream_id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::where('id',$live_stream_id)->where('teacher_id',$teacher->id)->firstOrFail();
            $student_teacher_on_call_live_streaming_messages= StudentLiveClassStreamingMessage::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            $student_teacher_on_call_live_streaming_message_files= StudentLiveClassStreamingMessage::whereNotNull('attachment')->where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            return view('teacher.live-class.call-history-detail')->with([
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
            return view('teacher.live-class.call-invoice')->with([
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
                $student_teacher_on_call_live_streamings = StudentLiveClassStreaming::latest()->where('teacher_id',$ongoing_teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
                $ongoing_teacher->total_calls = $student_teacher_on_call_live_streamings->count();
                $ongoing_teacher->total_in_minutes = $student_teacher_on_call_live_streamings->SUM('total_in_minutes');
                $ongoing_teacher->teacher_remuneration_amount_payable = $student_teacher_on_call_live_streamings->SUM('teacher_remuneration_amount_payable');
                $ongoing_teacher->weekStart = $now->startOfWeek()->format('d M');
                $ongoing_teacher->weekEnd = $now->endOfWeek()->format('d M');
                $ongoing_teacher->latest_date = $student_teacher_on_call_live_streamings->first()->created_at ?? '-';
            }
            $pending_teachers = Teacher::where('id',$teacher->id)->get();
            foreach($pending_teachers as $pending_teacher) {
                $student_teacher_on_call_live_streamings = StudentLiveClassStreaming::latest()->where('teacher_id',$pending_teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
                $pending_teacher->total_calls = $student_teacher_on_call_live_streamings->count();
                $pending_teacher->total_in_minutes = $student_teacher_on_call_live_streamings->SUM('total_in_minutes');
                $pending_teacher->teacher_remuneration_amount_payable = $student_teacher_on_call_live_streamings->SUM('teacher_remuneration_amount_payable');
                $pending_teacher->latest_date = $student_teacher_on_call_live_streamings->first()->created_at ?? '-';
                $pending_teacher->payOut_from = (isset($student_teacher_on_call_live_streamings->last()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->last()->created_at)->format('d M Y') : '-';
                $pending_teacher->payOut_to = (isset($student_teacher_on_call_live_streamings->first()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->first()->created_at)->format('d M Y') : '-';
            }
            $released_payments = StudentLiveClassStreamingPayment::where('teacher_id',$teacher->id)->get();
            return view('teacher.live-class.call-payment')->with([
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
                $student_teacher_on_call_live_streamings = StudentLiveClassStreaming::latest()->where('teacher_id',$teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
            } elseif($payment_type == 'pending') {
                $student_teacher_on_call_live_streamings = StudentLiveClassStreaming::latest()->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
            } else {
                $student_teacher_on_call_live_streamings = StudentLiveClassStreaming::latest()->where('teacher_id',$teacher->id)->where('teacher_payment_status','released')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('teacher.live-class.ajax.teacher-call-list')->with([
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
            $live_stream_payment = StudentLiveClassStreamingPayment::where('teacher_id',$teacher->id)->where('id',$payment_id)->firstOrFail();
            $student_teacher_on_call_live_streamings = StudentLiveClassStreaming::latest()->whereIn('id',explode(',',$live_stream_payment->student_teacher_on_call_live_streaming_ids))->where('teacher_id',$teacher->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('teacher.live-class.ajax.teacher-call-list')->with([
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
            $live_stream_payment = StudentLiveClassStreamingPayment::where('teacher_id',$teacher->id)->where('transaction_number',$transaction_number)->firstOrFail();
            $admin = User::findOrFail(2);
            return view('teacher.live-class.call-payment-invoice')->with([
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

    public function rejectliveclass(Request $request)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::where('id',$request->student_teacher_on_call_live_streaming_id)->where('teacher_id',$teacher->id)->where('student_id',$request->student_id)->firstOrFail();
            $student_teacher_on_call_live_streaming->update([
                'call_status' => 'rejected',
            ]);
            $teacher->update([
                'call_status' => 'available',
            ]);
            
            $student = Student::findOrFail($request->student_id);
            $activity = "Rejected Interview Call";
            $desc = $teacher->first_name.' '.$teacher->last_name." rejected interview call at ".date('g:i A')." with ".$student->name;
            $busy = NULL;
            teacherlogActivity(
                $student->id,
                'free',
                $busy,
                $activity,
                $desc
            );
            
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

    public function acceptliveclass(Request $request)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::where('id',$request->student_teacher_on_call_live_streaming_id)->where('teacher_id',$teacher->id)->where('student_id',$request->student_id)->firstOrFail();
            $student_teacher_on_call_live_streaming->update([
                'call_status' => 'answered',
            ]);
            
            $student = Student::findOrFail($request->student_id);
            $activity = "Attend Interview Call";
            $desc = $teacher->first_name.' '.$teacher->last_name." attend interview call at ".date('g:i A')." with ".$student->name;
            
             $busy = "Interview";
            teacherlogActivity(
                $student->id,
                'busy',
                $busy,
                $activity,
                $desc
            );
            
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
    
    
    public function startInterview(Request $request)
{
    DB::beginTransaction();

    try {

        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

        $schedule = InterviewScheduleDetailTeacher::where('id', $request->schedule_id)
            ->where('teacher_id', 'like', '%' . $teacher->id . '%')
            ->firstOrFail();

        $now = Carbon::now();

        $startDateTime = Carbon::parse($schedule->date . ' ' . $schedule->start_time);
        $endDateTime   = Carbon::parse($schedule->date . ' ' . $schedule->end_time);

        // ❌ not started yet
        if ($now->lt($startDateTime)) {
            return response()->json([
                "success" => false,
                "msgText" => "Interview has not started yet."
            ]);
        }

        // ❌ already ended
        if ($now->gt($endDateTime)) {
            return response()->json([
                "success" => false,
                "msgText" => "Interview session already ended."
            ]);
        }

        // ✅ make session live
       $schedule->update([
    'call_status' => 'class on live',
    'call_started_at' => now(),
]);

        // notify student
        broadcast(new TeacherAcceptAgoraCall($teacher));

        $method = PermissionSetting::where('id', 3)->first();

        $baseurl = ($method && $method->agora == "yes")
            ? "interview-stream"
            : "interview-streamz";

        DB::commit();

        return response()->json([
            "success" => true,
            'base_url' => $baseurl,
            'live_stream_order_number' => $schedule->live_stream_order_number,
        ]);

    } catch (\Exception $ex) {

        DB::rollback();

        return response()->json([
            "success" => false,
            "msgText" => $ex->getMessage()
        ]);
    }
}


public function broadcastScreenEvent(Request $request)
{
    $session = InterviewScheduleDetailTeacher::find($request->session_id);
    if (!$session) {
        return response()->json(['success' => false]);
    }

    // ✅ STORE STATE IN CACHE
    $cacheKey = $request->session_id;

    if ($request->type === 'start') {
        Cache::put($cacheKey, true);
          $session->is_screen_sharing = true;
    $session->screen_sharing_by = auth()->id();
    }

    if ($request->type === 'stop') {
        Cache::put($cacheKey, false);
         $session->is_screen_sharing = false;
    $session->screen_sharing_by = null;
    }
    

$session->save();


    // 🔥 broadcast (unchanged)
    broadcast(new ScreenShareEvent($session, $request->type))->toOthers();

    return response()->json([
        'success' => true
    ]);
}

    public function InterviewStream($live_stream_order_number)
{
    try {

        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

        $schedule = InterviewScheduleDetailTeacher::where('live_stream_order_number', $live_stream_order_number)
            ->where('teacher_id', 'like', '%' . $teacher->id . '%')
            ->firstOrFail();

        $now = Carbon::now();

        $startDateTime = Carbon::parse($schedule->date . ' ' . $schedule->start_time);
        $endDateTime   = Carbon::parse($schedule->date . ' ' . $schedule->end_time);

        // ❌ interview not started
        if ($now->lt($startDateTime)) {
            return redirect()->back()->with('error', 'Interview not started yet.');
        }

        // ❌ interview ended
        if ($now->gt($endDateTime)) {
            return redirect()->back()->with('error', 'Interview session ended.');
        }

        // mark teacher busy
        $teacher->update([
            'call_status' => 'busy'
        ]);

        return view('teacher.interview.live-streaming')->with([
            'teacher' => $teacher,
           'call_started_at' => optional($schedule->call_started_at)->timestamp,
            'student_teacher_on_call_live_streaming' => $schedule,
             'end_time_ts' => \Carbon\Carbon::parse(
        $schedule->date . ' ' . $schedule->end_time
    )->timestamp,
        ]);

    } catch (\Exception $ex) {
        return redirect()->back()->with('error', $ex->getMessage());
    }
}

    
    public function InterviewStreamzoom($live_stream_order_number)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = InterviewScheduleDetailTeacher::where('live_stream_order_number',$live_stream_order_number)->where('teacher_id', 'like', '%' . $teacher->id . '%')->firstOrFail();
            $agenda =$teacher->first_name;
            $topic = "Interview";
            $type = 1;
            $duration = 40;
            $start_time = 1;
            $host_video = true;
            $participant_video = true;
            if($student_teacher_on_call_live_streaming->room_uuid == ""){
                     $meeting =   $this->addmeeting($agenda,$topic,$type,$duration,$start_time,$host_video,$participant_video);
                }else{
                    try{
                      $meeting = $this->getmeeting($student_teacher_on_call_live_streaming->room_uuid);
                    }catch(\Exception $ex){
                        $meeting =   $this->addmeeting($agenda,$topic,$type,$duration,$start_time,$host_video,$participant_video);
                    }
                }
                $student_teacher_on_call_live_streaming->update([
                'room_uuid' => $meeting['id'],
            ]);
            $teacher->update([
                    'call_status'=>'busy'
                    ]);
                return view('teacher.interview.live-streaming-zoom')->with([
                    'teacher' => $teacher,
                    // 'student_teacher_on_call_package' => $student_teacher_on_call_package,
                    'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                    'token' => $this->generatetoken(),
                    'meeting' => $meeting,
                    'signature' => $this->generateSignature($meeting['id'],1),
                ]);
           
        } catch (\Exception $ex) {
            dd($ex->getMessage()."-".$ex->getLine());
        }
    }

    public function generateAgoraTokenInterview($live_streaming_id,$uid)
    {
        
         $appID = env('AGORA_APP_ID');
        $appCertificate = env('AGORA_APP_CERTIFICATE');
        $channelName = $live_streaming_id;
        $user = $uid;
        $role = RtcTokenBuilder::RolePublisher;
        $expireTimeInSeconds = 3600;
        $currentTimestamp = now()->getTimestamp();
        $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;

        $token = RtcTokenBuilder::buildTokenWithUserAccount($appID, $appCertificate, $channelName, $user, $role, $privilegeExpiredTs);

        return response()->json([
            'token' => $token,
        ]);
    }

    public function assignInterviewUuidTokenToLiveStream(Request $request,$live_stream_id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = InterviewScheduleDetailTeacher::where('teacher_id', 'like', '%' . $teacher->id . '%')->where('id',$live_stream_id)->firstOrFail();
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

    public function addInterviewStreamMessage(Request $request,$live_stream_id)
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
                $student_teacher_on_call_live_streaming = LiveClassSchedule::where('teacher_id', 'like', '%' . $teacher->id . '%')->where('id',$live_stream_id)->firstOrFail();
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
                $live_stream_message = \App\StudentTeacherOnCallLiveStreamingMessage::create($data);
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
    
     public function endVideoInterviewzoom(Request $request,$student_teacher_on_call_live_streaming_id){
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
           $student_teacher_on_call_live_streaming = InterviewScheduleDetailTeacher::where('teacher_id', 'like', '%' . $teacher->id . '%')->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            $student_teacher_on_call_live_streaming->update([
                'call_status' => 'completed',
                ]);
                $teacher->update([
                    'call_status' => 'available',
                    'teacher_on_call_status' => 'online',
                ]);
                
                $student = Student::findOrFail($student_teacher_on_call_live_streaming->student_id);
                $activity = "Ended Interview Call";
                $desc = $teacher->first_name.' '.$teacher->last_name." ended Interview call at ".date('g:i A')." with ".$student->name;
                 $busy = NULL;
                teacherlogActivity(
                    $student->id,
                    'free',
                    $busy,
                    $activity,
                    $desc
                );
                
                broadcast(new TeacherLiveClassStatusUpdate($teacher));
             DB::commit();
            return redirect()->route('teacher.dashboard');
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function endVideoInterview(Request $request, $id)
{
    DB::beginTransaction();

    try {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->id());

        $interview = InterviewScheduleDetailTeacher::where('id', $id)
            ->whereRaw("FIND_IN_SET(?, teacher_id)", [$teacher->id])
            ->lockForUpdate()
            ->firstOrFail();

        if ($interview->call_status === 'completed') {
            DB::commit();
            return response()->json(['success' => true]);
        }

        // =========================
        // 👨‍🏫 MULTIPLE TEACHERS
        // =========================
        $teacherIds = explode(',', $interview->teacher_id);

        foreach ($teacherIds as $tId) {

            $t = Teacher::find($tId);
            if (!$t) continue;

            $amount = $t->remuneration_amount_for_interview ?? 0;

            // ✅ STORE PER TEACHER PAYMENT
            \App\InterviewTeacherPayment::create([
                'interview_id' => $interview->id,
                'teacher_id' => $t->id,
                'amount' => $amount,
                'status' => 'pending',
            ]);
        }

        // =========================
        // ✅ MARK INTERVIEW COMPLETE
        // =========================
        $interview->update([
            'call_status' => 'completed',
        ]);

        // =========================
        // 👨‍🏫 UPDATE CURRENT TEACHER
        // =========================
        $teacher->update([
            'call_status' => 'available',
            'teacher_on_call_status' => 'online',
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Interview completed & payments created'
        ]);

    } catch (\Exception $ex) {

        DB::rollback();

        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}

public function submitInterviewFeedback(Request $request, $live_stream_id)
{
    DB::beginTransaction();

    try {
        $teacher = Auth::guard('teacher')->user();

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        // verify interview belongs to teacher
       $interview = InterviewScheduleDetailTeacher::where('id', $live_stream_id)
    ->where('teacher_id', 'LIKE', '%'.$teacher->id.'%')
    ->firstOrFail();

        InterviewReview::updateOrCreate(
            [
                'student_teacher_on_call_live_streaming_id' => $interview->id,
                'teacher_id' => $teacher->id,
            ],
            [
                'student_id' => $interview->student_id,
                'teacher_rating' => $request->rating,
                'teacher_review' => $request->review,
            ]
        );

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Feedback saved successfully.'
        ]);

    } catch (\Exception $ex) {
        DB::rollback();

        return response()->json([
            'success' => false,
            'message' => $ex->getMessage(),
        ]);
    }
}


}