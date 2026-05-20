<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\ExamCategory;
use App\Course;
use App\Teacher;
use App\Http\Controllers\Controller;
use App\LiveClassSchedule;
use App\StudentLiveClassBooking;
use App\University;
use App\TeacherExamTypeDetail;
use App\StudentLiveClassScheduleBooking;
use App\LiveClassScheduleMain;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\TeacherLiveClassDetail;
use App\LiveClassPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use DateTime;
use Storage;
use Str;
 use Carbon\Carbon;
class LiveClassScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $schedules = LiveClassScheduleMain::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.live-class.ajax.manage-live-class-schedule')->with([
                'schedules' => $schedules,
            ]);
        } else {
            return view('admin.live-class.manage-live-class-schedule')->with([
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
        $packages = LiveClassPackage::all();
         $competitive_commissions = CompetitiveCommission::all();
        return view('admin.live-class.create-live-class-schedule')->with([
            'packages' => $packages,
            'competitive_commissions' => $competitive_commissions,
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
            // 'title.*' => 'required',
            'competitive_commission' => 'required',
            'package' => 'required',
            'classroom_name' => 'required',
            'description' => 'required',
            'class_end_time' => 'required',
            'class_start_time' => 'required',
            'no_of_students_allowed' => 'required',
            // 'teacher' => 'required',
            // 'date' => 'required|date|after_or_equal:today',
            // 'start_time' => 'required',
            // 'end_time' => 'required',
            // 'description' => 'required',
            // 'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            // 'status' => 'required',
            // 'no_of_students_allowed' => 'required|numeric|gt:0|lte:50',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                
            //     $image = "";
            //     if($request->hasFile('image')) {
            //         $image = $request->image->store('liveschedule');
            //     }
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
            //     $teacher = LiveClassSchedule::where('teacher_id',$request->teacher)->where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->first();
            //     if($teacher){
            //         return response()->json([
            //     'success'=>false,
            //     'code' => 422,
            //     'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            // ]);
            //     }
               
                $package = LiveClassPackage::findOrFail($request->package);
                $classtype="";
                if($request->subject){
                    $classtype="subjectwise";
                }else if($request->exam_subcategory){
                     $classtype="subcategorywise";
                }else if($request->exam_category){
                     $classtype="categorywise";
                }else if($request->competitive_commission){
                     $classtype="comissionwise";
                }
                $data = $request->all();
                $data['competitive_commission_id'] = $request->competitive_commission;
                $data['exam_category_id'] = $request->exam_category;
                $data['exam_subcategory_id'] = $request->exam_subcategory;
                $data['package_id'] = $request->package;
                $data['batch_start'] = $package->batch_start;
                $data['batch_end'] = $package->batch_end;
                $data['class_type'] = $classtype;
               
                // $data=array(
                //     'title' => json_decode($request->data)[0]->title,
                //     // 'package_id' => $request->package,
                //     // 'teacher_id' => $request->teacher,
                //     // 'start_time' => $starttime,
                //     // 'end_time' => $endtime,
                //     // 'date' => $request->date,
                //     // 'description' => $request->description,
                //     // 'exam_type' => $package->exam_type,
                //     // 'image' => $image,
                //     // 'status' => $request->status,
                //     // 'no_of_students_allowed' => $request->no_of_students_allowed,
                //     // 'live_stream_order_number' => $live_stream_order_number,
                // );
              $schedule =  LiveClassScheduleMain::create($data);
              foreach(json_decode($request->data) as $data){
                  
                  $live_stream_order_number = Str::uuid();
                 

$starttime = Carbon::parse($data->start_time)->format('H:i:s');
$endtime   = Carbon::parse($data->end_time)->format('H:i:s');

 $teacher = \App\Teacher::findOrFail($data->teacher_id);
 
                  LiveClassSchedule::create([
                        'schedule_id' => $schedule->id,
                        'status' => $data->status,
                        'teacher_id' => $data->teacher_id,
                        'start_time' => $starttime,
                        'end_time' => $endtime,
                        'date' => $data->date,
                        'day_name' => $data->day_name,
                        'topic_name' => $data->topic_name,
                        // 'title' => $data->title,
                        'live_stream_order_number' => $live_stream_order_number,
                         'teacher_remuneration_type' => $teacher->remuneration_type_for_live_class,
                'teacher_remuneration_amount' => $teacher->remuneration_amount_for_live_class,
                      
                      ]);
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
         $schedule = LiveClassScheduleMain::findOrFail($id);
        $scheduleteacher = LiveClassSchedule::where('schedule_id',$id)->get();
        
       return view('admin.live-class.show-live-class-schedule')->with([
                'schedule' => $schedule,
                'scheduleteachers' => $scheduleteacher,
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
        try {
            $schedule = LiveClassScheduleMain::findOrFail($id);
            $package = LiveClassPackage::findOrFail($schedule->package_id);
            $packages = LiveClassPackage::where('competitive_commission_id',$schedule->competitive_commission_id)->get();
            if($package->exam_type == 'course_wise'){
                $teachers = TeacherLiveClassDetail::where('university_id',$package->university_id)->where('course_id',$package->course_id)->where('semester_id',$package->semester_id)->with('teacher')->get();
            }
            if($package->exam_type == 'category_wise'){
                $teachers = TeacherLiveClassDetail::where('exam_category_id',$package->exam_category_id)->with('teacher')->get();
            }
            if($package->exam_type == 'board_wise'){
                $teachers = TeacherLiveClassDetail::where('board_id',$package->board_id)->where('grade_id',$package->grade_id)->with('teacher')->get();
            }
            $competitive_commissions = CompetitiveCommission::all();
            $exam_categories = ExamCategory::where('competitive_commission_id',$schedule->competitive_commission_id)->whereNull('parent_id')->get();
            $exam_subcategories = ExamCategory::where('parent_id',$schedule->exam_category_id)->orwhere('competitive_commission_id',$schedule->competitive_commission_id)->get();
             $subjects = CompetitiveTopic::where('exam_category_id',$schedule->exam_subcategory_id)->whereNull('parent_id')->where('status','active')->where('disabled','no')->get();
            return view('admin.live-class.edit-live-class-schedule')->with([
                'packages' => $packages,
                'schedule' => $schedule,
                'teachers' => $teachers,
                'competitive_commissions' => $competitive_commissions,
                'exam_categories' => $exam_categories,
                'exam_subcategories' => $exam_subcategories,
                'subjects' => $subjects,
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
           'competitive_commission' => 'required',
            'package' => 'required',
            'classroom_name' => 'required',
            'description' => 'required',
            'class_end_time' => 'required',
            'class_start_time' => 'required',
            'status' => 'required',
            'no_of_students_allowed' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $package = LiveClassPackage::findOrFail($request->package);
                $classtype="";
                if($request->subject){
                    $classtype="subjectwise";
                }else if($request->exam_subcategory){
                     $classtype="subcategorywise";
                }else if($request->exam_category){
                     $classtype="categorywise";
                }else if($request->competitive_commission){
                     $classtype="comissionwise";
                }
                $data = $request->all();
                $data['competitive_commission_id'] = $request->competitive_commission;
                $data['exam_category_id'] = $request->exam_category;
                $data['exam_subcategory_id'] = $request->exam_subcategory;
                $data['package_id'] = $request->package;
                $data['batch_start'] = $package->batch_start;
                $data['batch_end'] = $package->batch_end;
                $data['class_type'] = $classtype;
                $schedule = LiveClassScheduleMain::findOrFail($id);
                
            
               $schedule->update($data);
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
        $package = LiveClassScheduleMain::findOrFail($id);
        LiveClassSchedule::where('schedule_id',$id)->delete();
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->title
            ]);
    }
    
    public function deletescheduleliveclass($id)
    {
        //  $this->authorize('manage_interview_schedule_delete');
        $package = LiveClassSchedule::findOrFail($id);
        $bookschedules = StudentLiveClassScheduleBooking::where('live_class_id',$id)->get();
              $link = frontwebsiteURL().'schedule-meeting';
             
               foreach($bookschedules as $bookschedule){
                       sendNotification($bookschedule->student_id,'Your Live Class is removed of'.$package->title,'Live Class','Live Class Removed',$link);
                   }
        // InterviewScheduleDetail::where('schedule_id',$package->id)->delete();
        // InterviewScheduleDetailTeacher::where('schedule_id',$package->id)->delete();
    //     if (isset($package->image) && Storage::exists($package->image)) {
    //     Storage::delete($package->image);
    // }
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->title
            ]);
    }
    public function fetchscheduleliveclass($id)
    {
        try{

            $schedule = LiveClassSchedule::findOrFail($id);
            $schedulemain = LiveClassScheduleMain::findOrFail($schedule->schedule_id);
             $examcategory = ExamCategory::where('competitive_commission_id',$schedulemain->competitive_commission_id)->where('parent_id')->pluck('id')->toArray();
            // if($package->exam_type == 'category_wise'){
            $exam_category_id = $schedulemain->exam_category_id;
            $exam_sub_category_id = $schedulemain->exam_subcategory_id;
                $teacherlives = TeacherLiveClassDetail::whereIn('parent_exam_category_id',$examcategory)->when($schedulemain->exam_category_id, function ($query, $exam_category_id) {
                        return $query->where('parent_exam_category_id', $exam_category_id);
                    })->when($schedulemain->exam_subcategory_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })->pluck('teacher_id')->toArray();
    
    $teachers = Teacher::whereIn('id',$teacherlives)->get();
     $competitive_commissions = CompetitiveCommission::all();
      $exam_categories = ExamCategory::where('competitive_commission_id',$schedulemain->competitive_commission_id)->whereNull('parent_id')->get();
            $exam_subcategories = ExamCategory::where('parent_id',$schedulemain->exam_category_id)->get();
             $subjects = CompetitiveTopic::where('exam_category_id',$schedulemain->exam_subcategory_id)->whereNull('parent_id')->where('status','active')->where('disabled','no')->get();
           $packages = LiveClassPackage::where('competitive_commission_id',$schedulemain->competitive_commission_id)->get();
            return response()->json([
                "success" => true,
                "html" =>view('admin.live-class.ajax.scheduled-live-class')->with(['schedulemain'=>$schedulemain,'packages'=>$packages,'subjects'=>$subjects,'exam_categories'=>$exam_categories,'exam_subcategories'=>$exam_subcategories,'schedule'=>$schedule,'teachers'=>$teachers,'competitive_commissions'=>$competitive_commissions])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchaddscheduleliveclass($id)
    {
        try{
            $competitive_commissions = CompetitiveCommission::all();
            $schedule = LiveClassScheduleMain::findOrFail($id);
             $teachers = TeacherLiveClassDetail::with('teacher')
            ->get();
            return response()->json([
                "success" => true,
                "html" =>view('admin.live-class.ajax.add-scheduled-live-class')->with(['schedule'=>$schedule,'teachers'=>$teachers,'competitive_commissions'=>$competitive_commissions])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    public function addscheduledliveclass(Request $request,$id){
         $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'day_name' => 'required',
            'topic_name' => 'required',
            'teacher' => 'required',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
            'status' => 'required',
            // 'reason' => 'required_if:status,cancelled',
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
            //   $teacherIds = implode(',', $request->teacher);

        $existingSchedules = LiveClassSchedule::where('date', $request->date)
    ->where('teacher_id', $request->teacher)
    ->where('start_time', '<', $endtime)
    ->where('end_time', '>', $starttime)
    // ->whereRaw("FIND_IN_SET(teacher_id, ?)", [$teacherIds])
    ->get();
                if(count($existingSchedules) >0){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
         $live_stream_order_number = Str::uuid();
         $uid = 'teacher_' . $request->teacher;
         $teacher = \App\Teacher::findOrFail($request->teacher);
         
        LiveClassSchedule::create([
            'date'=>$request->date,
            'start_time'=>$starttime,
            'end_time'=>$endtime,
            'teacher_id'=>$request->teacher,
            'schedule_id'=>$id,
            'status'=>$request->status,
             'teacher_screen_share_uid' => $uid,
            'teacher_uid' => $uid,
            'topic_name'=>$request->topic_name,
            'day_name'=>$request->day_name,
           'live_stream_order_number' => $live_stream_order_number,
           'teacher_remuneration_type' => $teacher->remuneration_type_for_live_class,
                'teacher_remuneration_amount' => $teacher->remuneration_amount_for_live_class,
            ]);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Updated Successfully!',
                ]);
    }
   
    public function updatescheduleliveclass(Request $request,$id){
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            // 'title' => 'required',
            // 'competitive_commission' => 'required',
            'day_name' => 'required',
            'topic_name' => 'required',
            'teacher' => 'required',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
            'status' => 'required',
            'reason' => 'required_if:status,cancelled',
            // 'no_of_students_allowed' => 'required',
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
            //   $teacherIds = implode(',', $request->teacher);

        $teacher = LiveClassSchedule::where('id', '!=', $id)
    ->where('date', $request->date)
    ->where('teacher_id', $request->teacher)
    ->where('start_time', '<', $endtime)
    ->where('end_time', '>', $starttime)
    // ->whereRaw("FIND_IN_SET(teacher_id, ?)", [$teacherIds])
    ->get();
                if(count($teacher) >0){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
            
              if($request->status == "cancelled"){
                  $bookschedules = StudentLiveClassBooking::where('class_id',$id)->get();
              $link = frontwebsiteURL().'schedule-meeting';
              foreach($bookschedules as $bookschedule){
                      sendNotification($bookschedule->student_id,'Your Live Class is cancelled of'.$request->topic_name,'Live Class',$request->reason,$link);
                  }
                   
              }
        LiveClassSchedule::findOrFail($id)->update([
            // 'competitive_commission_id' => $request->competitive_commission,
            // 'short_description' => $request->short_description,
            // 'exam_category_id' => $request->exam_category,
            // 'title' => $request->title,
            // 'package_id' => $request->package,
            // 'subject' => $request->subject,
            // 'exam_subcategory_id' => $request->exam_subcategory,
            // 'no_of_students_allowed' => $request->no_of_students_allowed,
            'date'=>$request->date,
            'start_time'=>$starttime,
            'end_time'=>$endtime,
            'teacher_id'=>$request->teacher,
            // 'schedule_id'=>$id,
            'status'=>$request->status,
            'topic_name'=>$request->topic_name,
            'day_name'=>$request->day_name,
            'reason'=>$request->reason,
            
            // 'title'=>$request->title,
            // 'short_description'=>$request->short_description,
            // 'no_of_students_allowed'=>$request->no_of_students_allowed,
            // 'date'=>$request->date,
            // 'start_time'=>$starttime,
            // 'end_time'=>$endtime,
            // 'teacher_id'=>$request->teacher,
            // 'status'=>$request->status,
            ]);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Updated Successfully!',
                ]);
    }
    
    public function fetchteacherbypackage($id)
    {
        try{
            $package = LiveClassPackage::findOrFail($id);
            if($package->exam_type == 'course_wise'){
                $teachers = TeacherLiveClassDetail::where('university_id',$package->university_id)->where('course_id',$package->course_id)->where('semester_id',$package->semester_id)->with('teacher')->get();
            }
            if($package->exam_type == 'category_wise'){
                $teachers = TeacherLiveClassDetail::where('exam_category_id',$package->exam_category_id)->with('teacher')->get();
            }
            if($package->exam_type == 'board_wise'){
                $teachers = TeacherLiveClassDetail::where('board_id',$package->board_id)->where('grade_id',$package->grade_id)->with('teacher')->get();
            }
            
            return response()->json([
                "success" => true,
                "html" =>view('admin.live-class.ajax.teacher-list')->with('teachers',$teachers)->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchliveclasspackageBatchdate($id){
         $package = LiveClassPackage::findOrFail($id);
         return response()->json([
                "success" => true,
                "data" =>$package,
            ]);
    }
    public function fetchteacherbyexamsubcategory(Request $request)
    { 
         $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'exam_category' => 'nullable',
            'competitive_commission' => 'required',
            'exam_subcategory' => 'nullable',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
            'status' => 'required',
            'package' => 'required',
            'no_of_students_allowed' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $package = LiveClassPackage::find($request->package);
        // if($request->date < $package->batch_start){
        //     return response()->json([
        //         'success'=>false,
        //         'code' => 422,
        //         'errors'=>["date"=>['Schedule date must be after start batch date']],
        //     ]); 
        // }
        if($package->batch_end < $request->date){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["date"=>['Schedule date must be before end batch date']],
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
           $allEndTimes = explode(",",$request->allEndTimes);
           $allStartTimes = explode(",",$request->allStartTimes);
           $alldate = explode(",",$request->alldate);
           $allteacher = explode(",",$request->allteacher);
           $teacherp = 0; 
           $position = array_search($request->end_time, $allEndTimes);
            if ($position !== false && isset($allStartTimes[$position], $alldate[$position], $allEndTimes[$position]) && $allStartTimes[$position] == $request->start_time && $allEndTimes[$position] == $request->end_time && $alldate[$position] == $request->date) {
                $teacherp = $allteacher[$position];
            }
             $teacher1 = LiveClassSchedule::where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->pluck('teacher_id')->toArray();
            // $package = LiveClassPackage::findOrFail($id);
            // if($package->exam_type == 'course_wise'){
            //     $teachers = TeacherLiveClassDetail::where('university_id',$package->university_id)->where('course_id',$package->course_id)->where('semester_id',$package->semester_id)->with('teacher')->get();
            // }
             $exam_category_id = $request->exam_category;
            $exam_sub_category_id = $request->exam_subcategory;
           
           $examcategory = ExamCategory::where('competitive_commission_id',$request->competitive_commission)->where('parent_id')->pluck('id')->toArray();
            // if($package->exam_type == 'category_wise'){
                $teacherlives = TeacherLiveClassDetail::whereIn('parent_exam_category_id',$examcategory)->when($request->exam_category, function ($query, $exam_category_id) {
                        return $query->where('parent_exam_category_id', $exam_category_id);
                    })->when($request->exam_subcategory, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })->whereHas('teacher', function ($query) use ($teacher1,$teacherp) {
        $query->whereNotIn('id', $teacher1);
        $query->where('id','!=' ,$teacherp);
        
    })->pluck('teacher_id')->toArray();
    
    $teachers = Teacher::whereIn('id',$teacherlives)->get();
   
            // }
            // if($package->exam_type == 'board_wise'){
            //     $teachers = TeacherLiveClassDetail::where('board_id',$package->board_id)->where('grade_id',$package->grade_id)->with('teacher')->get();
            // }
            
            return response()->json([
                "success" => true,
                "teacherp" => $teacherp,
                "html" =>view('admin.live-class.ajax.teacher-list')->with('teachers',$teachers)->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchliveclasspackage(Request $request){
         $validator = Validator::make($request->all(), [
            'competitive_commission_id' => 'required',
            'exam_category_id' => 'nullable',
            'exam_subcategory_id' => 'nullable',
            'subject_id' => 'nullable',
        ]);
        if($validator->fails()){
           return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422); 
        }
        $competitive_commission_id = $request->competitive_commission_id;
        $exam_category_id = $request->exam_category_id;
        $exam_sub_category_id = $request->exam_subcategory_id;
        $short_term = $request->short_term == "yes" ? "yes":"no";
        $subject_id = $request->subject_id;
         $data = LiveClassPackage::where('competitive_commission_id',$competitive_commission_id)->when($request->exam_category_id, function ($query, $exam_category_id) {
                        return $query->where('exam_category_id', $exam_category_id);
                    })->when($request->exam_subcategory_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_subcategory_id', $exam_sub_category_id);
                    })->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('subject', $subject_id);
                    })->where('status','active')->get();
         $data->makeHidden(['updated_at','created_at','deleted_at','status']);
         return response()->json([
                "success" => true,
                "html" => view('admin.ajax.options')->with([
                    'datas' => $data,
                ])->render(),
            ]);
    } 
    
    public function studentclassroombooked(Request $request,$id)
    {
        $schedules = StudentLiveClassBooking::where('class_id',$id)->latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.live-class.ajax.student-live-class-booked')->with([
                'schedules' => $schedules,
            ]);
        } else {
            return view('admin.live-class.student-live-class-booked')->with([
                'schedules' => $schedules,
            ]);
        }
    }
    
    public function studentclassjoined(Request $request,$id)
    {
        $schedules = StudentLiveClassScheduleBooking::where('live_class_id',$id)->latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.live-class.ajax.student-live-class-joined')->with([
                'schedules' => $schedules,
            ]);
        } else {
            return view('admin.live-class.student-live-class-joined')->with([
                'schedules' => $schedules,
            ]);
        }
    }
    
public function liveClassHistory()
{
    try {

        $history = \App\LiveClassSchedule::with([
                'schedulemain',
                'teacher',
                'submissions'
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
            ->where(function ($query) {

                // past dates
                $query->whereDate('date', '<', now()->toDateString())

                // today but finished
                ->orWhere(function ($q) {
                    $q->whereDate('date', now()->toDateString())
                      ->whereTime('end_time', '<', now()->format('H:i:s'));
                });

            })
            ->orderByDesc('date')
            ->orderByDesc('end_time')
            ->paginate(20);

        return view('admin.live-class.history', compact('history'));

    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}

public function viewHistoryStudents($classId)
{
    try {

        $class = \App\LiveClassSchedule::with([
            'schedulemain.package',
            'studentpackage.student',
            'studentjoined',
            'submissions.student'
        ])->findOrFail($classId);

        // attendance map
        $attendees = $class->studentjoined->keyBy('student_id');

        // submissions map
        $submissions = $class->submissions->keyBy('student_id');

        return view(
            'admin.live-class.students',
            compact('class','attendees','submissions')
        );

    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}

}
