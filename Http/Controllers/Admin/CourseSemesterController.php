<?php

namespace App\Http\Controllers\Admin;

use App\Course;
use App\CourseSemester;
use App\Http\Controllers\Controller;
use App\Semester;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CourseSemesterController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::latest()->has('semesters')->paginate(10);
        if($request->ajax()) {
            return view('admin.course-semester.ajax.manage-course-semesters')->with([
                'courses' => $courses
            ]);
        } else {
            return view('admin.course-semester.manage-course-semesters')->with([
                'courses' => $courses
            ]);
        }
    }

    public function create()
    {
        try {
            $universities = University::all();
            $semesters = Semester::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.course-semester.ajax.add-course-semesters')->with([
                    'universities' => $universities,
                    'semesters' => $semesters,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $requestData['semesters'] = array_values(array_filter(json_decode($request->semesters)));
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'university' => 'required',
            'course' => 'required',
            'semesters' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $university = University::findOrFail($request->university);
                $course = Course::findOrFail($request->course);
                $semesters = $request->semesters;
                if(isset($semesters) && count($semesters)>0) {
                    foreach($semesters as $semester) {
                        CourseSemester::create([
                            'university_id' => $university->id,
                            'course_id' => $course->id,
                            'semester_id' => $semester
                        ]);
                    }
                }
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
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

    public function edit($id)
    {
        try{
            $course = Course::findOrFail($id);
            $semesters = Semester::all();
            $course_semesters = CourseSemester::where('university_id',$course->university_id)->where('course_id',$course->id)->pluck('semester_id')->toArray();
            return response()->json([
                "success" => true,
                "html" => view('admin.course-semester.ajax.edit-course-semesters')->with([
                    'course' => $course,
                    'semesters' => $semesters,
                    'course_semesters' => $course_semesters,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $requestData['semesters'] = array_values(array_filter(json_decode($request->semesters)));
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'semesters'=>'required',
        ]);
        if($validator->passes()) {
            try {
                $course = Course::findOrFail($id);
                $semesters = $request->semesters;
                if(isset($semesters) && count($semesters)>0) {
                    CourseSemester::where('university_id',$course->university_id)->where('course_id',$course->id)->delete();
                    foreach($semesters as $semester) {
                        CourseSemester::create([
                            'university_id' => $course->university_id,
                            'course_id' => $course->id,
                            'semester_id' => $semester
                        ]);
                    }
                }
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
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

    public function destroy($id)
    {
        try {
            $course = Course::findOrFail($id);
            CourseSemester::where('course_id',$course->id)->delete();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchunmappedcoursebyuniversity($id)
    {
        try {
            $university = University::findOrFail($id);
            $courses = Course::where('university_id',$university->id)->doesntHave('semesters')->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.course-options')->with([
                    'courses' => $courses,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
}
