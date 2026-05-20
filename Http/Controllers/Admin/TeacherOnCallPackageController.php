<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\TeacherOnCallPackage;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TeacherOnCallPackageController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $packages = TeacherOnCallPackage::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.teacher-on-call.ajax.manage-teacher-on-call-packages')->with([
                'packages' => $packages,
            ]);
        } else {
            return view('admin.teacher-on-call.manage-teacher-on-call-packages')->with([
                'packages' => $packages,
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
        $universities = University::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $boards = Board::all();
        return view('admin.teacher-on-call.create-teacher-on-call-package')->with([
            'universities' => $universities,
            'exam_categories' => $exam_categories,
            'boards' => $boards,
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
            'language' => 'required',
            'exam_type' => 'required',
            'exam_category' => 'required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            'cost_per_minute' => 'required|gt:0',
            'cost' => 'required|gt:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gt:0',
            'gst_enabled' => 'required',
            'total_minutes' => 'required|gt:0',
            'include_option' => 'required',
            'description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                while(true) {
                    $package_code='PCK-'.random_int(1000000, 9999999);
                    if (!TeacherOnCallPackage::where('package_code',$package_code)->exists()) {
                        break;
                    }
                }
                $data=array(
                    'package_code' => $package_code,
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'exam_category_id' => $request->exam_category,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    'cost_per_minute' => $request->cost_per_minute,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'gst_enabled' => $request->gst_enabled,
                    'total_minutes' => $request->total_minutes,
                    'total_minutes_remaining' => $request->total_minutes,
                    'description' => $request->description,
                    'has_live_chat' => (in_array('live_chat',explode(',',$request->include_option))) ? 'yes' : 'no',
                    'has_live_streaming' => (in_array('live_streaming',explode(',',$request->include_option))) ? 'yes' : 'no',
                    'status' => $request->status,
                );
                TeacherOnCallPackage::create($data);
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
            $package = TeacherOnCallPackage::findOrFail($id);
            $universities = University::all();
            $exam_categories = ExamCategory::whereNull('parent_id')->get();
            $boards = Board::all();
            $board_grades = Board::find($package->board_id);
            $courses = Course::where('university_id',$package->university_id)->get();
            $course_semesters = Course::find($package->course_id);
            return view('admin.teacher-on-call.edit-teacher-on-call-package')->with([
                'universities' => $universities,
                'exam_categories' => $exam_categories,
                'boards' => $boards,
                'board_grades' => $board_grades,
                'courses' => $courses,
                'course_semesters' => $course_semesters,
                'package' => $package,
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
            'language' => 'required',
            'exam_type' => 'required',
            'exam_category' => 'required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            'cost_per_minute' => 'required|gt:0',
            'cost' => 'required|gt:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gt:0',
            'gst_enabled' => 'required',
            'total_minutes' => 'required|gt:0',
            'include_option' => 'required',
            'description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $package = TeacherOnCallPackage::findOrFail($id);
                $data=array(
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'exam_category_id' => $request->exam_category,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    'cost_per_minute' => $request->cost_per_minute,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'gst_enabled' => $request->gst_enabled,
                    'total_minutes' => $request->total_minutes,
                    'total_minutes_remaining' => $request->total_minutes,
                    'description' => $request->description,
                    'has_live_chat' => (in_array('live_chat',explode(',',$request->include_option))) ? 'yes' : 'no',
                    'has_live_streaming' => (in_array('live_streaming',explode(',',$request->include_option))) ? 'yes' : 'no',
                    'status' => $request->status,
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
        //
    }
}
