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
use App\TeacherOnCallReview;
use App\User;
use App\Student;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\LiveClassSchedule;
use App\PermissionSetting;
use App\Traits\ZoomTrait;
use App\LiveClassReview;
class TeacherLiveClassController extends Controller
{
    use ZoomTrait;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     
     private $appId;
    private $appCertificate;
    private $region;

    public function __construct()
    {
        $this->appId = env('AGORA_APP_ID');
        $this->appCertificate = env('AGORA_APP_CERTIFICATE');
        $this->region = env('WHITEBOARD_REGION', 'us-sv');
    }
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
            $activity = "Rejected Live Class";
            $desc = $teacher->first_name.' '.$teacher->last_name." rejected live class at ".date('g:i A');
             $busy = NULL;
                $userdata = NULL;
                teacherlogActivity(
                    $userdata,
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
            $activity = "Attend Live Class";
            $desc = $teacher->first_name.' '.$teacher->last_name." attend live class at ".date('g:i A');
             $busy = "Live Class";
                $userdata = NULL;
                teacherlogActivity(
                    $userdata,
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
     public function startliveclass(Request $request)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $liveClass  = LiveClassSchedule::where('id',$request->schedule_id)->where('teacher_id',$teacher->id)->firstOrFail();
            
            
            $now = Carbon::now();

            $startDateTime = Carbon::parse($liveClass->class_date . ' ' . $liveClass->start_time);
            $endDateTime   = Carbon::parse($liveClass->class_date . ' ' . $liveClass->end_time);
            
            
            // Class not started yet
            if ($now->lt($startDateTime)) {
                return response()->json([
                    "success" => false,
                    "msgText" => "This class has not started yet. Please join at the scheduled start time."
                ]);
            }
    
            // class already ended
            if ($now->gt($endDateTime)) {
                return response()->json([
                    "success" => false,
                    "msgText" => "This class session has already ended."
                ]);
            }
            
            if($liveClass->whiteboard_room_uuid == "")
            {
                $liveClass->update([
                    'call_status' => 'class on live',
                    'whiteboard_room_uuid' => $this->createWhiteboardRoom()
                ]);
            }
            else
            {
                $liveClass->update([
                    'call_status' => 'class on live',
                ]);
            }
            
            
            broadcast(new TeacherAcceptAgoraCall($teacher));
             $method = PermissionSetting::where('id',2)->first();
            if($method && $method->agora == "yes"){
               $baseurl = "live-class-stream";  
            }else{
                 $baseurl = "live-class-streamz";  
            }
            DB::commit();
            return response()->json([
                "success" => true,
                 'base_url'=>$baseurl,
                'live_stream_order_number' => $liveClass->live_stream_order_number,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                "success" => false,
                "msgText" => $ex->getMessage()
            ]);
        }
    }
    

    public function liveClassStream($live_stream_order_number)
{
    try {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

        $liveClass = LiveClassSchedule::where('live_stream_order_number', $live_stream_order_number)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $now = now();

        $startDateTime = Carbon::parse($liveClass->class_date . ' ' . $liveClass->start_time);
        $endDateTime   = Carbon::parse($liveClass->class_date . ' ' . $liveClass->end_time);

        if ($now->lt($startDateTime) || $now->gt($endDateTime)) {
            return redirect()->route('teacher.dashboard')
                ->with('error', 'You can only access this class during its scheduled time window.');
        }

        // ✅ set live start time once
        if (!$liveClass->live_started_at) {
            $liveClass->live_started_at = now();
            $liveClass->save();
        }

        // refresh model to get updated values
        $liveClass->refresh();

        $teacher->update([
            'call_status' => 'busy'
        ]);

        return view('teacher.live-class.live-streaming')->with([
            'teacher' => $teacher,
            'student_teacher_on_call_live_streaming' => $liveClass,
            'call_started_at' => $liveClass->live_started_at->timestamp,
             'end_time_ts' => \Carbon\Carbon::parse(
        $liveClass->class_date . ' ' . $liveClass->end_time
    )->timestamp,
        ]);

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

    
    public function liveClassStreamzoom($live_stream_order_number)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = LiveClassSchedule::where('live_stream_order_number',$live_stream_order_number)->where('teacher_id',$teacher->id)->firstOrFail();
           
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
                return view('teacher.live-class.live-streaming-zoom')->with([
                    'teacher' => $teacher,
                    // 'student_teacher_on_call_package' => $student_teacher_on_call_package,
                    'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                     'token' => $this->generatetoken(),
                    'meeting' => $meeting,
                    'signature' => $this->generateSignature($meeting['id'],1),
                ]);
           
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function generateAgoraTokenLiveClass($live_streaming_id,$uid)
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

    public function assignliveclassUuidTokenToLiveStream(Request $request,$live_stream_id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = LiveClassSchedule::where('teacher_id',$teacher->id)->where('id',$live_stream_id)->firstOrFail();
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

    public function addLiveClassStreamMessage(Request $request,$live_stream_id)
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
                $student_teacher_on_call_live_streaming = LiveClassSchedule::where('teacher_id',$teacher->id)->where('id',$live_stream_id)->firstOrFail();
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
        public function endVideoLiveClasszoom(Request $request,$student_teacher_on_call_live_streaming_id){
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_teacher_on_call_live_streaming = LiveClassSchedule::where('teacher_id',$teacher->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            $student_teacher_on_call_live_streaming->update([
                'call_status' => 'completed',
                ]);
                $teacher->update([
                    'call_status' => 'available',
                    'teacher_on_call_status' => 'online',
                ]);
                
                $student = Student::findOrFail($student_teacher_on_call_live_streaming->student_id);
                $activity = "Ended Live Class";
                $desc = "Date: {$student_teacher_on_call_live_streaming->date}\n"
      . "Time: {$student_teacher_on_call_live_streaming->start_time}-{$student_teacher_on_call_live_streaming->end_time}\n"
      . "Topic: {$student_teacher_on_call_live_streaming->topic_name}";
                 $busy = NULL;
                $userdata = NULL;
                teacherlogActivity(
                    $userdata,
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
    


public function endVideoLiveClass(Request $request, $liveClassId)
{
    DB::beginTransaction();

    try {

        $teacher = Teacher::findOrFail(Auth::guard('teacher')->id());

        $liveClass = LiveClassSchedule::where('teacher_id', $teacher->id)
            ->where('id', $liveClassId)
            ->lockForUpdate()
            ->firstOrFail();

        // prevent duplicate
        if ($liveClass->call_status === 'completed') {
            DB::commit();
            return response()->json([
                'success' => true,
                'msgText' => 'Already completed'
            ]);
        }

        if (!$liveClass->start_time) {
            throw new \Exception('Start time missing');
        }

        /*
        |----------------------------------------------------------
        | TIME CALCULATION (SAME AS ON-CALL)
        |----------------------------------------------------------
        */
        $startTime = Carbon::parse($liveClass->start_time);
        $endTime   = now();

        $totalSeconds = $endTime->diffInSeconds($startTime);

        $minutes = intdiv($totalSeconds, 60);
        $seconds = $totalSeconds % 60;

        // round logic
        $totalMinutes = ($seconds > 30) ? $minutes + 1 : max(1, $minutes);

        /*
        |----------------------------------------------------------
        | PAYMENT CALCULATION
        |----------------------------------------------------------
        */
        if ($liveClass->teacher_remuneration_type === 'per_minute') {
            $teacherPayable = $totalMinutes * $liveClass->teacher_remuneration_amount;
        } else {
            // hourly
            $teacherPayable = ($totalMinutes / 60) * $liveClass->teacher_remuneration_amount;
        }

        /*
        |----------------------------------------------------------
        | UPDATE LIVE CLASS
        |----------------------------------------------------------
        */
        $liveClass->update([
            'total_in_minutes' => $totalMinutes,
            'teacher_remuneration_amount_payable' => round($teacherPayable, 2),

            // 🔥 IMPORTANT FOR PAYMENT PANEL
            'teacher_payment_status' => 'pending',

            'call_status' => 'completed',
        ]);

        /*
        |----------------------------------------------------------
        | RELEASE TEACHER
        |----------------------------------------------------------
        */
        $teacher->update([
            'call_status' => 'available',
            'teacher_on_call_status' => 'online',
        ]);

        /*
        |----------------------------------------------------------
        | LOG
        |----------------------------------------------------------
        */
        $desc = "Date: {$liveClass->date}\n"
              . "Time: {$liveClass->start_time} - {$endTime}\n"
              . "Topic: {$liveClass->topic_name}";

        teacherlogActivity(
            null,
            'free',
            null,
            'Ended Live Class',
            $desc
        );

        DB::commit();

        broadcast(new TeacherLiveClassStatusUpdate($teacher));

        return response()->json([
            'success' => true,
            'message' => 'Live class ended successfully',
            'amount' => round($teacherPayable, 2)
        ]);

    } catch (\Exception $ex) {

        DB::rollBack();

        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}

 public function submitLiveClassFeedback(Request $request, $live_stream_id)
{
    DB::beginTransaction();

    try {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->id());

        $liveClass = LiveClassSchedule::where('teacher_id', $teacher->id)
            ->where('id', $live_stream_id)
            ->firstOrFail();

        // ✅ teacher review is class-level (student_id NULL)
        $review = LiveClassReview::firstOrCreate(
            [
                'student_teacher_on_call_live_streaming_id' => $liveClass->id,
                'student_id' => null,
            ],
            [
                'teacher_id' => $teacher->id,
            ]
        );

        $review->update([
            'teacher_rating' => $request->rating,
            'teacher_review' => $request->review,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Feedback saved successfully'
        ]);

    } catch (\Exception $ex) {
        DB::rollback();

        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}


    
    public function generateSdkToken()
    {
        // SDK token creation uses your App ID + App Certificate
        // Here we generate a temporary SDK token
        // In production, you may want to cache it
        $client = new Client();
        $response = $client->post('https://api.netless.link/v5/token', [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'appIdentifier' => $this->appId,
            ],
        ]);

        $body = json_decode($response->getBody()->getContents(), true);
        return $body['token'] ?? null;
    }

    // 2️⃣ Generate Room Token for a specific whiteboard room
    public function generateRoomToken(Request $request)
    {
         $roomUuid = $request->input('room_uuid');
        // $uid = $request->input('uid', 0); // teacher UID
        // $role = 'admin';
        // $lifespan = 3600000; // 1 hour

        // $sdkToken = $this->generateSdkToken();

        // if (!$sdkToken) {
        //     return response()->json(['error' => 'Failed to generate SDK token'], 500);
        // }

        // $client = new Client();
        // $response = $client->post("https://api.netless.link/v5/rooms/:roomUuid/tokens", [
        //     'headers' => [
        //         'token' => $sdkToken,
        //         'region' => 'sg',
        //         'Content-Type' => 'application/json',
        //     ],
        //     'json' => [
        //         'role' => $role,
        //         'lifespan' => $lifespan,
        //     ],
        // ]);

        // $body = json_decode($response->getBody()->getContents(), true);
        return response()->json([
            'room_token' => env('AGORA_WHITEBOARD_SDK_TOKEN'),
            'room_uuid' => $roomUuid,
        ]);
    }
    
   
    
    public function createWhiteboardRoom()
    {
    //   $uuid = (string) Str::uuid();
    //     $token = env('AGORA_WHITEBOARD_SDK_TOKEN');
    //     $region = env('WHITEBOARD_REGION', 'us-sv'); // fallback
        
    //     $roomResponse = Http::withToken($token) // sets Authorization: Bearer <token>
    //         ->withHeaders([
    //             'X-Region' => $region
    //         ])->post('https://api.netless.link/v5/rooms', [
    //             'uuid' => $uuid,
    //             'isRecord' => false
    //         ]);
        
    //     $roomData = $roomResponse->json();
    //     dd($roomData);
    //     return response()->json([
    //         'room_uuid' => $roomData['uuid'] ?? $uuid
    //     ]);
    
    
        $roomUuid = (string) Str::uuid();

        // Example response
        return $roomUuid;
    }
    
}