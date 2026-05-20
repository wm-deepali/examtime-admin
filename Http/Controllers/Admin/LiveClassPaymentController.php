<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\LiveClassMembershipStudent;
use App\University;
use App\TeacherExamTypeDetail;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\LiveClassPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use DateTime;
class LiveClassPaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $schedules = LiveClassMembershipStudent::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.live-class.ajax.manage-live-class-payment')->with([
                'schedules' => $schedules,
            ]);
        } else {
            return view('admin.live-class.manage-live-class-payment')->with([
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
        return view('admin.live-class.create-live-class-payment')->with([
            'packages' => $packages,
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
            'package' => 'required',
            'teacher' => 'required',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
            'description' => 'required',
            'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                
                $image = "";
                if($request->hasFile('image')) {
                    $image = $request->image->store('liveschedule');
                }
                $starttime = DateTime::createFromFormat('g:ia', $request->start_time);
                if(date('Y-m-d') == $request->date && strtotime($request->start_time) < strtotime(now())){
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
                $teacher = LiveClassMembershipStudent::where('teacher_id',$request->teacher)->where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->first();
                if($teacher){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
               
                $package = LiveClassPackage::findOrFail($request->package);
                $data=array(
                    'title' => $request->title,
                    'package_id' => $request->package,
                    'teacher_id' => $request->teacher,
                    'start_time' => $starttime,
                    'end_time' => $endtime,
                    'date' => $request->date,
                    'description' => $request->description,
                    'exam_type' => $package->exam_type,
                    'image' => $image,
                    'status' => $request->status,
                );
                LiveClassMembershipStudent::create($data);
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
        try {
            $schedule = LiveClassMembershipStudent::findOrFail($id);
            $package = LiveClassPackage::findOrFail($schedule->package_id);
            $packages = LiveClassPackage::all();
            if($package->exam_type == 'course_wise'){
                $teachers = TeacherExamTypeDetail::where('university_id',$package->university_id)->where('course_id',$package->course_id)->where('semester_id',$package->semester_id)->with('teacher')->get();
            }
            if($package->exam_type == 'category_wise'){
                $teachers = TeacherExamTypeDetail::where('exam_category_id',$package->exam_category_id)->with('teacher')->get();
            }
            if($package->exam_type == 'board_wise'){
                $teachers = TeacherExamTypeDetail::where('board_id',$package->board_id)->where('grade_id',$package->grade_id)->with('teacher')->get();
            }
            return view('admin.live-class.edit-live-class-payment')->with([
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
                $teacher = LiveClassMembershipStudent::where('teacher_id',$request->teacher)->where('id','!=',$id)->where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->first();
                if($teacher){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
                $package = LiveClassMembershipStudent::findOrFail($id);
                $image = "";
                if($request->hasFile('image')) {
                    $image = $request->image->store('liveschedule');
                }else{
                    $image = $package->image;
                }
                $package1 = LiveClassPackage::findOrFail($request->package);
                $data=array(
                    'title' => $request->title,
                    'package_id' => $request->package,
                    'teacher_id' => $request->teacher,
                    'start_time' => DateTime::createFromFormat('g:ia', $request->start_time),
                    'end_time' => DateTime::createFromFormat('g:ia', $request->end_time),
                    'date' => $request->date,
                    'description' => $request->description,
                    'image' => $image,
                    'status' => $request->status,
                    'exam_type' => $package->exam_type,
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
        $package = LiveClassMembershipStudent::findOrFail($id);
        if (isset($package->image) && Storage::exists($package->image)) {
        Storage::delete($package->image);
    }
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->name
            ]);
    }
    public function fetchteacherbypackage($id)
    {
        try{
            $package = LiveClassPackage::findOrFail($id);
            if($package->exam_type == 'course_wise'){
                $teachers = TeacherExamTypeDetail::where('university_id',$package->university_id)->where('course_id',$package->course_id)->where('semester_id',$package->semester_id)->with('teacher')->get();
            }
            if($package->exam_type == 'category_wise'){
                $teachers = TeacherExamTypeDetail::where('exam_category_id',$package->exam_category_id)->with('teacher')->get();
            }
            if($package->exam_type == 'board_wise'){
                $teachers = TeacherExamTypeDetail::where('board_id',$package->board_id)->where('grade_id',$package->grade_id)->with('teacher')->get();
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
}
