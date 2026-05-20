<?php

namespace App\Http\Controllers\teacher;

use App\Classes\AgoraDynamicKey\RtcTokenBuilder;
use App\Events\LiveStreamMessage;
use App\Events\TeacherAcceptAgoraCall;
use App\Events\CallAccepted;
use App\Events\CallRejected;
use App\Events\VideoCallEnded;
use App\Events\TeacherCallTokenUpdated;
use App\Events\TeacherLiveClassStatusUpdate;
use App\Student;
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
use App\TeacherOnCallReview;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\PermissionSetting;
use App\Traits\ZoomTrait;
use App\Helpers\AgoraRTM;

class TeacherOnCallController extends Controller
{
    use ZoomTrait;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('teacher.teacher-on-call.manage-teacher-on-call');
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
            $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->paginate(10);
            if($request->ajax()) {
                return view('teacher.teacher-on-call.ajax.call-history')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ]);
            } else {
                return view('teacher.call-history')->with([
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
            
            $student = Student::findOrFail($request->student_id);
            $activity = "Rejected Call";
            $desc = $teacher->first_name.' '.$teacher->last_name." rejected call at ".date('g:i A')." with ".$student->name;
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
            broadcast(new CallRejected($student_teacher_on_call_live_streaming))->toOthers();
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
            $student = Student::findOrFail($request->student_id);
            $activity = "Attend Call";
            $desc = $teacher->first_name.' '.$teacher->last_name." attend call at ".date('g:i A')." with ".$student->name;
            $busy = "On Call";
                teacherlogActivity(
                    $student->id,
                    'busy',
                    $busy,
                    $activity,
                    $desc
                );
            
            broadcast(new TeacherAcceptAgoraCall($teacher));
            broadcast(new CallAccepted($student_teacher_on_call_live_streaming))->toOthers();
            $method = PermissionSetting::where('id',1)->first();
            if($method->agora == "yes"){
               $baseurl = "live-stream";  
            }else{
                 $baseurl = "live-streamz";  
            }
           
           
            DB::commit();
            return response()->json([
                "success" => true,
                'base_url'=>$baseurl,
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

public function callPreview($live_stream_order_number)
{
    $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

    $call = StudentTeacherOnCallLiveStreaming::where(
        'live_stream_order_number',
        $live_stream_order_number
    )
    ->where('teacher_id', $teacher->id)
    ->firstOrFail();

    if ($call->call_status !== 'answered') {
        return redirect()->route('teacher.dashboard')
            ->with('error','Call Ended');
    }

    return view('teacher.teacher-on-call.call-preview', [
        'call' => $call
    ]);
}

 public function liveStream($live_stream_order_number)
{
    try {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

        $call = StudentTeacherOnCallLiveStreaming::where('live_stream_order_number',$live_stream_order_number)
            ->where('teacher_id',$teacher->id)
            ->firstOrFail();

        // ensure call is active
        if ($call->call_status !== 'answered') {
            return redirect(route('teacher.dashboard'))
                ->with('error','Call Ended');
        }


        // keep teacher busy during call
        $teacher->update([
            'call_status' => 'busy'
        ]);

   if (is_null($call->start_time)) {
    $call->update([
        'start_time' => now(),
    ]);
}

        return view('teacher.teacher-on-call.live-streaming')->with([
            // used by JS timer
            'call_started_at' => Carbon::parse($call->start_time)->timestamp,

            'teacher' => $teacher,
            'student_teacher_on_call_live_streaming' => $call,

            // optional display data
            'student_query' => $call->student_query,
            'query_image' => $call->query_image,
        ]);

    } catch (\Exception $ex) {
        return redirect(route('teacher.dashboard'))
            ->with('error', $ex->getMessage());
    }
}

    public function liveStreamzoom($live_stream_order_number)
    {
        try {
           
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('live_stream_order_number',$live_stream_order_number)->where('teacher_id',$teacher->id)->first();
            // $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($student_teacher_on_call_live_streaming->student_teacher_on_call_package_id);
           
            $agenda =$teacher->first_name;
            $topic = "Test";
            $type = 1;
            $duration = $student_teacher_on_call_live_streaming->remaining_minutes;
            $start_time = 1;
            $host_video = true;
            $participant_video = true;
           
            if($student_teacher_on_call_live_streaming->call_status == 'answered') {
                if($student_teacher_on_call_live_streaming->room_uuid == ""){
                     $meeting =   $this->addmeeting($agenda,$topic,$type,$duration,$start_time,$host_video,$participant_video);
                      
                }else{
                    try{
                      $meeting = $this->getmeeting($student_teacher_on_call_live_streaming->room_uuid);
                     
                    }catch(\Exception $ex){
                        echo $ex->getMessage()."".$ex->getLine();
                        $meeting =   $this->addmeeting($agenda,$topic,$type,$duration,$start_time,$host_video,$participant_video);
                    }
                }
             
              $student_teacher_on_call_live_streaming->update([
                'room_uuid' => $meeting['id'],
            ]);
            
                return view('teacher.teacher-on-call.live-streaming-zoom')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_package' => "",
                    'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                    'token' => $this->generatetoken(),
                    'meeting' => $meeting,
                    'signature' => $this->generateSignature($meeting['id'],1),
                ]);
            } else {
                return redirect(route('teacher.dashboard'))->with('error','Call Ended');
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage()."-".$ex->getLine());
        }
    }

    public function generateAgoraToken($live_streaming_id,$uid)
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

    public function generateAgoraRTMToken($uid)
    {
        $appID = env('AGORA_APP_ID');
        $appCertificate = env('AGORA_APP_CERTIFICATE');
       
        $token = AgoraRTM::generateToken($appID, $appCertificate, $uid);

        return response()->json([
        'token' => $token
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

public function endVideoCall(Request $request, $live_streaming_id)
{
    DB::beginTransaction();

    try {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->id());

        $call = StudentTeacherOnCallLiveStreaming::where('teacher_id', $teacher->id)
            ->where('id', $live_streaming_id)
            ->lockForUpdate()
            ->firstOrFail();

        // stop if already completed
        if ($call->call_status === 'completed') {
            DB::commit();
            return response()->json(['success' => true]);
        }

        if (!$call->start_time) {
            throw new \Exception('Call start time missing');
        }

        $startTime = Carbon::parse($call->start_time);
        $endTime   = now();

        $totalSeconds = $endTime->diffInSeconds($startTime);

        $minutes = intdiv($totalSeconds, 60);
        $seconds = $totalSeconds % 60;

        $totalMinutes = ($seconds > 30) ? $minutes + 1 : max(1, $minutes);

        // calculate teacher payable (for record)
        if ($call->teacher_remuneration_type === 'per_minute') {
            $teacherPayable = $totalMinutes * $call->teacher_remuneration_amount;
        } else {
            $teacherPayable = ($totalMinutes / 60) * $call->teacher_remuneration_amount;
        }

        // mark call ended by teacher (NOT completed billing)
        $call->update([
            'end_time' => $endTime,
            'total_in_seconds' => $totalSeconds,
            'total_in_minutes' => $totalMinutes,
            'teacher_remuneration_amount_payable' => round($teacherPayable, 2),
            'call_status' => 'ended_by_teacher',
        ]);

        // release teacher
        $teacher->update([
            'call_status' => 'available',
        ]);

        // log activity
        $student = Student::findOrFail($call->student_id);

        teacherlogActivity(
            $student->id,
            'free',
            null,
            "Ended Call",
            $teacher->first_name.' '.$teacher->last_name.
            " ended call at ".now()->format('g:i A').
            " with ".$student->name
        );

        DB::commit();

        broadcast(new TeacherLiveClassStatusUpdate($teacher));
        broadcast(new VideoCallEnded($call));

        return response()->json([
            'success' => true,
            'message' => 'Call ended by teacher',
            'call' => new StudentTeacherOnCallLiveStreamingResource($call),
        ]);

    } catch (\Exception $ex) {

        DB::rollBack();

        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}

   public function submitLiveStreamFeedback(Request $request, $live_stream_id)
{
    DB::beginTransaction();

    try {
        $teacher = Auth::guard('teacher')->user();

        $request->validate([
            'rating' => 'nullable|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        // ✅ If both rating & review are empty → do nothing
        if (empty($request->rating) && empty($request->review)) {
            return response()->json([
                'success' => true,
                'message' => 'No feedback provided. Nothing saved.'
            ]);
        }

        $liveStream = StudentTeacherOnCallLiveStreaming::where('id', $live_stream_id)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $review = TeacherOnCallReview::firstOrCreate(
            [
                'student_teacher_on_call_live_streaming_id' => $liveStream->id,
            ],
            [
                'student_id'  => $liveStream->student_id,
                'teacher_id'  => $teacher->id,
                'is_approved' => 0,
            ]
        );

        // ✅ Teacher updates ONLY teacher-side fields
        $review->update([
            'teacher_rating' => $request->rating,
            'teacher_review' => $request->review,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Teacher feedback saved successfully.'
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