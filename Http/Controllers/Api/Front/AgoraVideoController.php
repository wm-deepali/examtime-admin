<?php

namespace App\Http\Controllers\Api\Front;

use App\Classes\AgoraDynamicKey\RtcTokenBuilder;
use App\Events\MakeAgoraCall;
use App\Http\Controllers\Controller;
use App\Student;
use App\StudentTeacherOnCallLiveStreaming;
use App\StudentTeacherOnCallPackage;
use App\Teacher;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgoraVideoController extends Controller
{
    public function index(Request $request)
    {
        $teachers = Teacher::where('status','active')->get();
        return response()->json([
            'teachers' => $teachers,
        ]);
    }

    public function startLiveStreaming(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::findOrFail($request->teacher);
            $live_stream_order_number = Str::uuid();
            StudentTeacherOnCallLiveStreaming::create([
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'student_teacher_on_call_package_id' => $student_teacher_on_call_package->id,
                'live_stream_order_number' => $live_stream_order_number,
            ]);
            return response()->json([
                'success' => 'true',
                'live_stream_order_number' => $live_stream_order_number,
            ]);
        }  catch (\Exception $ex) {

        }
    }

    public function token(Request $request)
    {
        try {
            // $appID =env('AGORA_APP_ID');
            // $appCertificate = env('AGORA_APP_CERTIFICATE');
            // $channelName = $request->channelName;
            // $teacher = Auth::guard('teacher')->user()->name;
            // $role = RtcTokenBuilder::RoleAttendee;
            // $expireTimeInSeconds = 3600;
            // $currentTimestamp = now()->getTimestamp();
            // $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;
    
            // $token = RtcTokenBuilder::buildTokenWithUserAccount($appID,$appCertificate,$channelName,$teacher,$role,$privilegeExpiredTs);
            $token = '006a2d10d5305eb40a29ad72708a58f34b6IAD0KcLIAmAuLhotpDeV/lzSSMnDNAq7Sg+QWCQTBTMKWDqRe4oAAAAAEADgLUYOqdIyYQEAAQCp0jJh';
    
            return $token;
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function callUser(Request $request)
    {
        try {
            $teacher = Teacher::findOrFail($request->teacher);
            $data['teacher_id'] = $teacher->id;
            $data['channelName'] = Auth::guard('student')->user()->id.$teacher->id;
            $data['student_id'] = Auth::guard('student')->user()->id;
            $data['student_name'] = Auth::guard('student')->user()->name;
    
            broadcast(new MakeAgoraCall($data))->toOthers();
        } catch (\Exception $ex) {

        }
    }
}
