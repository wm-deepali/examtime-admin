<?php

namespace App\Http\Controllers;

use App\Board;
use App\CompetitiveCommission;
use App\Country;
use App\Course;
use App\ExamCategory;
use App\Grade;
use App\Semester;
use App\State;
use App\Subject;
use App\SupportTopic;
use App\Topic;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Storage;
class CommonController extends Controller
{
    public function editorimageupload(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'upload' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);
        if ($validator->passes()) {
            try {
                $upload=$request->upload->store('contents');
                $CKEditorFuncNum=$request->input('CKEditorFuncNum');
                $url=asset('storage/'.$upload);
                $msg='Image Upload SuccessFull';
                $response="<script>window.parent.CKEDITOR.tools.callFunction($CKEditorFuncNum,'$url','$msg')</script>";
                @header('Content-type: text/html; charset=utf-8');
                echo $response;
            } catch(\Exception $ex) {
                return $ex->getMessage();
            }
        } else {
            return $validator->errors();
        }
    }
    public function browseImages(Request $request)
    {
         $CKEditorFuncNum=$request->CKEditorFuncNum;
        $imageUrls = ['https://themetoaster.site/examtime/public/storage/test-series/F8KQQHysVy5JZOjRBRtSDkt9pWETqtHrpmmDlNdx.jpg','https://themetoaster.site/examtime/public/storage/banner/ZsHKyr1jMbF8CMnpjIdKMa43oklBc3QjllizglE0.png'];
        // $files = Storage::disk('public')->allFiles('images');
        // foreach ($files as $file) {
        //     $imageUrls[] = Storage::url($file);
        // }
            //     $url='https://themetoaster.site/examtime/public/storage/test-series/F8KQQHysVy5JZOjRBRtSDkt9pWETqtHrpmmDlNdx.jpg';
            //     $msg='Image Upload SuccessFull';
            // $response="<script>window.parent.CKEDITOR.tools.callFunction(1,'$url','')</script>";
          //  @header('Content-type: text/html; charset=utf-8');
              //  echo $response;
        return response()->json($imageUrls); 

    }
    public function fetchcoursebyuniversity($id) 
    {
        try {
            $university = University::findOrFail($id);
            $courses = Course::where('university_id',$university->id)->has('semesters')->get();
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

    public function fetchsemesterbycourse($id) 
    {
        try {
            $course = Course::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.semester-options')->with([
                    'course' => $course,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchsubjectsbycourseandsemester($course,$semester)
    {
        try{
            $course = Course::findOrFail($course);
            $semester = Semester::findOrFail($semester);
            $subjects =Subject::where('course_id',$course->id)->where('semester_id',$semester->id)->where('disabled','no')->get();
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.subject-options')->with([
                    'subjects' => $subjects,
                ])->render(),
            ]);
        } catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchStateByCountry($id)
    {
        try {
            $country = Country::findOrFail($id);
            $states = State::where('country_id',$country->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.state-options')->with([
                    'states' => $states,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchSupportTopicBySubject($subject)
    {
        try {
            $support_topics = SupportTopic::where('subject',$subject)->where('status','active')->get();
            return response()->json([
                "success" => true,
                "html" => view('front.student.ajax.support-topic-options')->with([
                    'support_topics' => $support_topics,
                ])->render(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchgradesbyboard($id)
    {
        try{
            $board = Board::findOrFail($id);
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.grade-options')->with([
                    'board' => $board,
                ])->render(),
            ]);
        } catch(\Exception $ex){
            return response()->json([
                'msgCode' => '400',
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchsubjectsbyboardandgrade($board,$grade)
    {
        try{
            $board = Board::findOrFail($board);
            $grade = Grade::findOrFail($grade);
            $subjects =Subject::where('board_id',$board->id)->where('grade_id',$grade->id)->where('disabled','no')->get();
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.subject-options')->with([
                    'subjects' => $subjects,
                ])->render(),
            ]);
        } catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchquestiontopicsbysubject(Request $request,$id)
    {
        try {
            $subject = Subject::findOrFail($id);
            if($request->exam_type == 'course_wise') {
                $course = Course::findOrFail($request->course);
                $semester = Semester::findOrFail($request->semester);
                $topics = Topic::where('course_id',$course->id)->where('semester_id',$semester->id)->where('subject_id',$subject->id)->where('disabled','no')->get();
            } else {
                $board = Board::findOrFail($request->board);
                $grade = Grade::findOrFail($request->grade);
                $topics = Topic::where('board_id',$board->id)->where('grade_id',$grade->id)->where('subject_id',$subject->id)->where('disabled','no')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.topic-options')->with([
                    'topics' => $topics,
                ])->render(),
            ]);
        } catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchExamCategoryByCommission($commission)
    {
        try{
            $competitive_commission = CompetitiveCommission::findOrFail($commission);
            $exam_categories = ExamCategory::whereNull('parent_id')->where('competitive_commission_id',$competitive_commission->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.exam-category-by-commission-list')->with([
                    'competitive_commission' => $competitive_commission,
                    'exam_categories' => $exam_categories,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
}