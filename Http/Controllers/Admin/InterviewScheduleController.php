<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\InterviewSchedule;
use App\InterviewScheduleDetail;
use App\InterviewScheduleDetailTeacher;
use App\TeacherInterviewDetail;
use App\InterviewMembershipStudent;
use App\University;
use App\InterviewReview;
use App\TeacherExamTypeDetail;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\InterviewPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use DateTime;
use Storage;
use Str;
class InterviewScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('manage_interview_schedule');
        $schedules = InterviewSchedule::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.interview.ajax.manage-interview-schedule')->with([
                'schedules' => $schedules,
            ]);
        } else {
            return view('admin.interview.manage-interview-schedule')->with([
                'schedules' => $schedules,
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->authorize('manage_interview_schedule_add');
        $packages = InterviewPackage::all();
        $competitive_commissions = CompetitiveCommission::where('interview','yes')->get();
        return view('admin.interview.create-interview-schedule')->with([
            'packages' => $packages,
            'competitive_commissions'=>$competitive_commissions
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    
    public function store(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'competitive_commission' => 'required',
            'package' => 'required',
            // 'date' => 'required|date|after_or_equal:today',
            // 'start_time' => 'required',
            // 'end_time' => 'required',
            // 'description' => 'required',
            // 'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                
                // $image = "";
                // if($request->hasFile('image')) {
                //     $image = $request->image->store('liveschedule');
                // }
            //     $starttime = DateTime::createFromFormat('g:ia', $request->start_time);
            //     if(date('Y-m-d') == $request->date && strtotime($request->start_time) < strtotime(now())){
            //       return response()->json([
            //     'success'=>false,
            //     'code' => 422,
            //     'errors'=>["start_time"=>['Start time must be graeter then or equal to now']],
            // ]); 
            //     }
            //     if((strtotime($request->end_time) < strtotime($request->start_time))){
            //       return response()->json([
            //     'success'=>false,
            //     'code' => 422,
            //     'errors'=>["end_time"=>['End time Must be graeter then start time']],
            // ]);  
            //     }
            //     $endtime = DateTime::createFromFormat('g:ia', $request->end_time);
            //     $teacher = InterviewSchedule::where('teacher_id',$request->teacher)->where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->first();
            //     if($teacher){
            //         return response()->json([
            //     'success'=>false,
            //     'code' => 422,
            //     'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            // ]);
            //     }
               
                // $package = InterviewPackage::findOrFail($request->package);
                
                
                $data=array(
                    'title' => $request->title,
                    'commision_id' => $request->competitive_commission,
                    'package_id' => $request->package,
                    // 'teacher_id' => implode(",",$request->teacher),
                    // 'start_time' => $starttime,
                    // 'end_time' => $endtime,
                    // 'date' => $request->date,
                    // 'description' => $request->description,
                    // 'exam_type' => $package->exam_type,
                    // 'image' => $image,
                    'status' => $request->status,
                    // 'live_stream_order_number' => $live_stream_order_number,
                );
              $interview =  InterviewSchedule::create($data);
              foreach(json_decode($request->data) as $data){
                  $live_stream_order_number = Str::uuid();
                  $starttime = DateTime::createFromFormat('g:ia', $data->start_time);
                  $endtime = DateTime::createFromFormat('g:ia', $data->end_time);
               $interviewdetail =   InterviewScheduleDetail::create([
                      'schedule_id'=>$interview->id,
                      'start_time'=>$starttime,
                      'end_time'=>$endtime,
                      'no_of_teacher_in_pannel'=>$data->no_of_teacher_in_pannel,
                      'teacher_grouping'=>$data->teacher_grouping,
                      'date'=>$data->date,
                      'call_status'=>'pending',
                      'teacher'=>implode(",",$data->teacher_id),
                      ]);
                      foreach($data->teacher as $teacher){

    // ✅ Skip empty teacher_id
    if(empty($teacher->teacher_id) || count(array_filter($teacher->teacher_id)) == 0){
        continue;
    }

    InterviewScheduleDetailTeacher::create([
        'schedule_id'=>$interview->id,
        'package_id' => $request->package,
        'interview_schedules_detail'=>$interviewdetail->id,
        'start_time'=>$starttime,
        'end_time'=>$endtime,
        'teacher_id'=>implode(",", $teacher->teacher_id),
        'date'=>$data->date,
        'commision_id'=>$request->competitive_commission,
        'live_stream_order_number' => $live_stream_order_number,
    ]);
}
              }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Created',
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $schedule = InterviewSchedule::findOrFail($id);
        $scheduleteacher = InterviewScheduleDetailTeacher::where('schedule_id',$id)->get();
         $teachers = TeacherInterviewDetail::with('teacher')->get();
        
       return view('admin.interview.show-interview-schedule')->with([
                'schedule' => $schedule,
                'scheduleteachers' => $scheduleteacher,
                'teachers' => $teachers,
            ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
         $this->authorize('manage_interview_schedule_edit');
        try {
            $schedule = InterviewSchedule::findOrFail($id);
            $package = InterviewPackage::findOrFail($schedule->package_id);
            $packages = InterviewPackage::all();
            if($package->exam_type == 'course_wise'){
                $teachers = TeacherInterviewDetail::where('university_id',$package->university_id)->where('course_id',$package->course_id)->where('semester_id',$package->semester_id)->with('teacher')->get();
            }
            if($package->exam_type == 'category_wise'){
                $teachers = TeacherInterviewDetail::where('competitive_commission_id',$package->competitive_commission_id)->with('teacher')->get();
            }
            if($package->exam_type == 'board_wise'){
                $teachers = TeacherInterviewDetail::where('board_id',$package->board_id)->where('grade_id',$package->grade_id)->with('teacher')->get();
            }
            return view('admin.interview.edit-interview-schedule')->with([
                'packages' => $packages,
                'schedule' => $schedule,
                'teachers' => $teachers,
            ]);
        } catch (\Exception $ex) {

        }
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
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'package' => 'required',
            'teacher' => 'required',
            'date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
            'description' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $starttime = DateTime::createFromFormat('g:ia', $request->start_time);
                if((date('Y-m-d') == $request->date) && (strtotime($request->start_time) < strtotime(date('H:i:s')))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["start_time"=>['Start time must be graeter then or equal to now']],
            ]); 
                }
                if((strtotime($request->end_time) < strtotime($request->start_time))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["end_time"=>['End time Must be graeter then start time']],
            ]);  
                }
                $endtime = DateTime::createFromFormat('g:ia', $request->end_time);
                $teacher = InterviewSchedule::where('teacher_id',$request->teacher)->where('id','!=',$id)->where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->first();
                if($teacher){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
                $package = InterviewSchedule::findOrFail($id);
                $image = "";
                if($request->hasFile('image')) {
                    $image = $request->image->store('liveschedule');
                }else{
                    $image = $package->image;
                }
                $package1 = InterviewPackage::findOrFail($request->package);
                $live_stream_order_number = Str::uuid();
                $data=array(
                    'title' => $request->title,
                    'package_id' => $request->package,
                    'teacher_id' => implode(",",$request->teacher),
                    'start_time' => DateTime::createFromFormat('g:ia', $request->start_time),
                    'end_time' => DateTime::createFromFormat('g:ia', $request->end_time),
                    'date' => $request->date,
                    'description' => $request->description,
                    'image' => $image,
                    'status' => $request->status,
                    'exam_type' => $package->exam_type,
                    'live_stream_order_number' => $live_stream_order_number,
                );
                $package->update($data);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Updated',
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
         $this->authorize('manage_interview_schedule_delete');
        $package = InterviewSchedule::findOrFail($id);
        $packages = InterviewScheduleDetailTeacher::where('schedule_id',$package->id)->whereNotNull('student_id')->where('booking_status','booked')->get();
        $link = frontwebsiteURL().'schedule-meeting';
        foreach($packages as $packagesn){
            sendNotification($packagesn->student_id,'Your Interview is removed of'.$package->title,'Interview','Interview Removed',$link);
        }
        InterviewScheduleDetail::where('schedule_id',$package->id)->delete();
     $schedules = InterviewScheduleDetailTeacher::where('schedule_id', $package->id)->whereNotNull('student_id')->where('booking_status','booked')->get();

        foreach ($schedules as $schedule) {
    // Ensure that the studentorder relationship exists before attempting the update
    if ($schedule->studentorder) {
        // Update the no_of_interview_completed and no_of_interview_pending fields
        $schedule->studentorder->update([
            'no_of_interview_completed' => $schedule->studentorder->no_of_interview_completed - 1,
            'no_of_interview_pending' => $schedule->studentorder->no_of_interview_pending + 1,
        ]);
    }
}

        InterviewScheduleDetailTeacher::where('schedule_id',$package->id)->delete();
        
    //     if (isset($package->image) && Storage::exists($package->image)) {
    //     Storage::delete($package->image);
    // }
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->title
            ]);
    }
    public function deletescheduleinterview($id)
    {
        //  $this->authorize('manage_interview_schedule_delete');
        $package = InterviewScheduleDetailTeacher::findOrFail($id);
        $packagem = InterviewSchedule::findOrFail($package->schedule_id);
        // InterviewScheduleDetail::where('schedule_id',$package->id)->delete();
        // InterviewScheduleDetailTeacher::where('schedule_id',$package->id)->delete();
    //     if (isset($package->image) && Storage::exists($package->image)) {
    //     Storage::delete($package->image);
    // }
     $packages = InterviewScheduleDetailTeacher::where('id',$id)->whereNotNull('student_id')->where('booking_status','booked')->get();
     $link = frontwebsiteURL().'schedule-meeting';
        foreach($packages as $packagesn){
            sendNotification($packagesn->student_id,'Your Interview is removed of'.$packagem->title,'Interview','Interview Removed',$link);
        }
        $schedules = InterviewScheduleDetailTeacher::where('id', $id)->whereNotNull('student_id')->where('booking_status','booked')->get();
        foreach ($schedules as $schedule) {
    // Ensure that the studentorder relationship exists before attempting the update
            if ($schedule->studentorder) {
                // Update the no_of_interview_completed and no_of_interview_pending fields
                $schedule->studentorder->update([
                    'no_of_interview_completed' => $schedule->studentorder->no_of_interview_completed - 1,
                    'no_of_interview_pending' => $schedule->studentorder->no_of_interview_pending + 1,
                ]);
            }
        }
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->title
            ]);
    }
    
    public function fetchteacherbypackageinterview($id)
    {
        try{

            $teachers = TeacherInterviewDetail::where('competitive_commission_id',$id)->with('teacher')->get();
            
            return response()->json([
                "success" => true,
                "html" =>view('admin.interview.ajax.teacher-list')->with('teachers',$teachers)->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchInterviewPackageByComission($id)
    {
        try{

            $datas = InterviewPackage::where('competitive_commission_id',$id)->get();
            
            return response()->json([
                "success" => true,
                "html" =>view('admin.ajax.options')->with('datas',$datas)->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    
    public function updatescheduleinterview(Request $request,$id){
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            // 'title' => 'required',
            // 'competitive_commission' => 'required',
            'teacher' => 'required',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
            // 'teacher_grouping' => 'required',
            // 'no_of_teacher_in_panel' => 'required|gt:0',
            // 'description' => 'required',
            // 'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            // 'status' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $starttime = DateTime::createFromFormat('g:ia', $request->start_time);
        $endtime = DateTime::createFromFormat('g:ia', $request->end_time);
        if((date('Y-m-d') == $request->date) && (strtotime($request->start_time) < strtotime(date('H:i:s')))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["start_time"=>['Start time must be graeter then or equal to now']],
            ]); 
                }
                
                if((strtotime($request->end_time) < strtotime($request->start_time))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["end_time"=>['End time Must be graeter then start time']],
            ]);  
                }
                if((strtotime($request->end_time) == strtotime($request->start_time))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["end_time"=>['End time not be same of start time']],
            ]);  
                }
               $teacherIds = implode(',', $request->teacher);

        $teacher = InterviewScheduleDetailTeacher::where('id', '!=', $id)
    ->where('date', $request->date)
    ->where('start_time', '<', $endtime)
    ->where('end_time', '>', $starttime)
    ->whereRaw("FIND_IN_SET(teacher_id, ?)", [$teacherIds])
    ->get();
                if(count($teacher) >0){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
        
        InterviewScheduleDetailTeacher::findOrFail($id)->update([
            'date'=>$request->date,
            'start_time'=>$starttime,
            'end_time'=>$endtime,
            'teacher_id'=>implode(",",$request->teacher),
            ]);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Updated Successfully!',
                ]);
    }
    public function updatescheduleinterviewpackage(Request $request,$id){
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'competitive_commission' => 'required',
            'package' => 'required',
            'status' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
       
        
       $schedule = InterviewSchedule::findOrFail($id);
        
        
            InterviewScheduleDetailTeacher::where('schedule_id',$id)->update(['commision_id'=>$request->competitive_commission,'package_id'=>$request->package]);
            if($request->status == "cancelled" && $schedule->status != "cancelled"){
                $packages = InterviewScheduleDetailTeacher::where('schedule_id',$id)->whereNotNull('student_id')->where('booking_status','booked')->get();
        $link = frontwebsiteURL().'schedule-meeting';
        foreach($packages as $packagesn){
            sendNotification($packagesn->student_id,'Your Interview is cancelled of'.$request->title,'Interview','Interview Cancelled',$link);
        }
            
                $schedules = InterviewScheduleDetailTeacher::where('schedule_id', $id)->whereNotNull('student_id')->where('booking_status','booked')->get();
        foreach ($schedules as $schedulen) {
    // Ensure that the studentorder relationship exists before attempting the update
            if ($schedule->studentorder) {
                // Update the no_of_interview_completed and no_of_interview_pending fields
                $schedulen->studentorder->update([
                    'no_of_interview_completed' => $schedulen->studentorder->no_of_interview_completed - 1,
                    'no_of_interview_pending' => $schedulen->studentorder->no_of_interview_pending + 1,
                ]);
            }
        } 
             $schedulen->update(['call_status'=>'cancelled']);   
                
            }
            
            $schedule->update([
            'title'=>$request->title,
            'commision_id'=>$request->competitive_commission,
            'package_id'=>$request->package,
            'status'=>$request->status,
            ]);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Updated Successfully!',
                ]);
    }
    public function fetchscheduleinterview($id)
    {
        try{

            $schedule = InterviewScheduleDetailTeacher::findOrFail($id);
             $teachers = TeacherInterviewDetail::where('competitive_commission_id',$schedule->commision_id)
        ->with('teacher')
            ->get();
            return response()->json([
                "success" => true,
                "html" =>view('admin.interview.ajax.scheduled-interview')->with(['schedule'=>$schedule,'teachers'=>$teachers,])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchscheduleinterviewpackage($id)
    {
        try{
            
            $competitive_commissions = CompetitiveCommission::where('interview','yes')->get();
            $schedule = InterviewSchedule::findOrFail($id);
            $packages = InterviewPackage::where('competitive_commission_id',$schedule->commision_id)->get();
            return response()->json([
                "success" => true,
                "html" =>view('admin.interview.ajax.scheduled-interview-package')->with(['packages' => $packages,
            'competitive_commissions'=>$competitive_commissions,'schedule'=>$schedule,])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    
    public function fetchteacherinterviewrandom(Request $request) 
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            // 'title' => 'required',
            'competitive_commission' => 'required',
            // 'teacher' => 'required',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
            'teacher_grouping' => 'required',
            'no_of_teacher_in_panel' => 'required|gt:0',
            // 'description' => 'required',
            // 'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            // 'status' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $starttime = DateTime::createFromFormat('g:ia', $request->start_time);
        $endtime = DateTime::createFromFormat('g:ia', $request->end_time);
        if((date('Y-m-d') == $request->date) && (strtotime($request->start_time) < strtotime(date('H:i:s')))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["start_time"=>['Start time must be graeter then or equal to now']],
            ]); 
                }
                
                if((strtotime($request->end_time) < strtotime($request->start_time))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["end_time"=>['End time Must be graeter then start time']],
            ]);  
                }
                if((strtotime($request->end_time) == strtotime($request->start_time))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["end_time"=>['End time not be same of start time']],
            ]);  
                }
       
        try{
            $teacher1 = InterviewScheduleDetailTeacher::where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->pluck('teacher_id')->flatMap(function ($teacherIds) {
        return explode(',', $teacherIds);
    })->toArray();
            $teachers = TeacherInterviewDetail::where('competitive_commission_id',$request->competitive_commission)
            ->whereHas('teacher', function ($query) use ($teacher1) {
        $query->whereNotIn('id', $teacher1);
    })
    ->with('teacher')
            ->get();
            $teacherid = [];
            foreach($teachers as $teacher){
                $teacherid[] = $teacher->teacher_id;
            }
            
            return response()->json([
                "success" => true,
                "teacher" => $teachers,
                "html" =>view('admin.interview.ajax.teacher-interview-random')->with(['teachers'=>$teachers,'teacherid'=>$teacherid,'no_of_teacher_in_panel'=>$request->no_of_teacher_in_panel,'teacher_grouping'=>$request->teacher_grouping])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage()."-".$ex->getLine(),
            ]);
        }
    }
    
    
public function bookingSummary()
{
    // ✅ paginate memberships (NOT get)
   $memberships = InterviewMembershipStudent::with(['student', 'package'])
    ->whereHas('student') // only where student exists
    ->orderByDesc('id')
    ->paginate(10);

    $data = $memberships->getCollection()->map(function ($membership) {

        $records = InterviewScheduleDetailTeacher::where('student_id', $membership->student_id)
            ->where('package_id', $membership->package_id)
            ->where('order_id', $membership->id) // ✅ IMPORTANT FIX
            ->get();

        $total = $membership->no_of_classes ?? 0;

        $attempted = $records->filter(function ($item) {
            return $item->student_join_at || $item->call_started_at;
        })->count();

        return [
            'student' => $membership->student,
            'package' => $membership->package,
            'date' => optional($records->first())->date,
            'time' => optional($records->first())->start_time,
            'total' => $total,
            'attempted' => $attempted,
            'status' => ($attempted >= $total && $total > 0) ? 'Complete' : 'Pending',
            'student_id' => $membership->student_id,
            'package_id' => $membership->package_id,
            'membership_id' => $membership->id,
        ];
    });

    // replace collection with transformed data
    $memberships->setCollection($data);

    return view('admin.interview.booking_summary', [
        'data' => $memberships
    ]);
}

public function studentSchedule($membershipId)
{
    // get membership
    $membership = InterviewMembershipStudent::with(['student', 'package'])
        ->findOrFail($membershipId);

    // get interviews for THIS specific purchase
    $interviews = InterviewScheduleDetailTeacher::with(['student', 'package'])
        ->where('student_id', $membership->student_id)
        ->where('package_id', $membership->package_id)
        ->where('order_id', $membership->id) // ✅ THIS IS KEY FIX
        ->orderBy('date')
        ->get();

    $this->formatTeachers($interviews);

    return view('admin.interview.student_schedule', compact('interviews', 'membership'));
}

public function upcoming()
{
    $interviews = InterviewScheduleDetailTeacher::with([
            'student',
            'package',
            'teacherMarks',
            'finalResult',
            'studentorder'
        ])
         ->whereHas('student')
        ->where(function ($q) {
            $q->whereDate('date', '>', today())
              ->orWhere(function ($q2) {
                  $q2->whereDate('date', today())
                     ->whereTime('end_time', '>', now()->format('H:i:s'));
              });
        })
        ->orderBy('date')
        ->paginate(20);

    $this->formatTeachers($interviews);

    // ✅ AJAX support (IMPORTANT)
    if(request()->ajax()){
        return view('admin.interview.ajax.upcoming_table', compact('interviews'))->render();
    }

    return view('admin.interview.upcoming', compact('interviews'));
}
    
public function completed()
{
    $interviews = InterviewScheduleDetailTeacher::with([
            'student',
            'package',
            'teacherMarks',
            'finalResult',
            'studentorder'
        ])
        ->where(function ($q) {
            $q->whereDate('date', '<', today())
              ->orWhere(function ($q2) {
                  $q2->whereDate('date', today())
                     ->whereTime('end_time', '<=', now()->format('H:i:s'));
              });
        })
         ->whereHas('student')
        ->where(function ($q) {
            $q->whereNotNull('student_join_at')
              ->orWhereNotNull('call_started_at');
        })
        ->orderByDesc('date')
        ->paginate(20);

    $this->formatTeachers($interviews);

    // ✅ AJAX
    if(request()->ajax()){
        return view('admin.interview.ajax.completed_table', compact('interviews'))->render();
    }

    return view('admin.interview.completed', compact('interviews'));
}

public function notAttempted()
{
    $interviews = InterviewScheduleDetailTeacher::with([
            'student',
            'package',
            'teacherMarks',
            'finalResult'
        ])
         ->whereHas('student')
        ->where(function ($q) {
            $q->whereDate('date', '<', today())
              ->orWhere(function ($q2) {
                  $q2->whereDate('date', today())
                     ->whereTime('end_time', '<=', now()->format('H:i:s'));
              });
        })
        ->whereNull('student_join_at')
        ->whereNull('call_started_at')
        ->orderByDesc('date')
        ->paginate(20);

    // format teachers (important)
    $this->formatTeachers($interviews);

    // ✅ AJAX request → return partial only
    if (request()->ajax()) {
        return view('admin.interview.ajax.not_attempted_table', compact('interviews'))->render();
    }

    // ✅ Normal request → full page
    return view('admin.interview.not_attempted', compact('interviews'));
}

private function formatTeachers($interviews)
{
    // Step 1: collect all teacher IDs
    $allTeacherIds = [];

    foreach ($interviews as $interview) {
        $ids = array_filter(explode(',', $interview->teacher_id));
        $allTeacherIds = array_merge($allTeacherIds, $ids);
    }

    $allTeacherIds = array_unique($allTeacherIds);

    // Step 2: fetch all teachers in ONE query
    $teachers = \App\Teacher::whereIn('id', $allTeacherIds)
        ->get()
        ->keyBy('id');

    // Step 3: map back to interviews
    foreach ($interviews as $interview) {
        $ids = array_filter(explode(',', $interview->teacher_id));

        $interview->teachers_list = collect($ids)->map(function ($id) use ($teachers) {
            return isset($teachers[$id])
                ? trim($teachers[$id]->first_name . ' ' . $teachers[$id]->last_name)
                : null;
        })->filter()->values()->toArray();
    }
}
public function saveFinalFeedback(Request $request)
{
    try {
        $request->validate([
            'interview_id' => 'required',
            'final_marks'  => 'required|numeric',
            'admin_review' => 'nullable|string'
        ]);

        $interview = InterviewScheduleDetailTeacher::findOrFail($request->interview_id);

        \App\InterviewFinalResult::updateOrCreate(
            [
                'interview_id' => $request->interview_id
            ],
            [
                'student_id'     => $interview->student_id,
                'average_marks'  => $request->final_marks,
                'admin_remarks'  => $request->admin_review,
                'status'         => 'published'
            ]
        );

        return response()->json(['success' => true]);

    } catch (\Exception $e) {
        return response()->json(['success' => false]);
    }
}

public function getReviews($id)
{
    $interview = \App\InterviewScheduleDetailTeacher::with([
        'reviews.teacher'
    ])->findOrFail($id);

    return view('admin.interview.ajax.reviews', compact('interview'));
}

}
