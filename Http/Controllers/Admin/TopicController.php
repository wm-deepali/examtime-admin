<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\Grade;
use App\Http\Controllers\Controller;
use App\Question;
use App\Semester;
use App\Subject;
use App\Test;
use App\TestDetail;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSeries;
use App\TestSeriesDetail;
use App\Topic;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TopicController extends Controller
{
    public function index(Request $request)
    {
        $parent_topic = Null;
        if($request->has('parent_topic')) {
            $parent_topic = $request->parent_topic;
            if($request->type == 'academics') {
                $topics = Topic::latest()->where('parent_id',$parent_topic)->where('topic_by','board')->paginate(10);
                $filter_type = $request->type;
            } elseif($request->type == 'university') {
                $topics = Topic::latest()->where('parent_id',$parent_topic)->where('topic_by','course')->paginate(10);
                $filter_type = $request->type;
            }else {
                $topics = Topic::latest()->where('parent_id',$parent_topic)->paginate(10);
                $filter_type = Null;
            }
        } else {
            if($request->type == 'academics') {
                $topics = Topic::latest()->whereNull('parent_id')->where('topic_by','board')->paginate(10);
                $filter_type = $request->type;
            } elseif($request->type == 'university') {
                $topics = Topic::latest()->whereNull('parent_id')->where('topic_by','course')->paginate(10);
                $filter_type = $request->type;
            }else {
                $topics = Topic::latest()->whereNull('parent_id')->paginate(10);
                $filter_type = Null;
            }
        }
        if($request->ajax()) {
            return view('admin.topic.ajax.manage-topic')->with([
                'topics' => $topics,
                'filter_type' => $filter_type,
                'parent_topic' => $parent_topic,
            ]);
        } else {
            return view('admin.topic.manage-topic')->with([
                'topics' => $topics,
                'filter_type' => $filter_type,
                'parent_topic' => $parent_topic,
            ]);
        }
    }

    public function create(Request $request)
    {
        try{
            $universities = University::all();
            $boards = Board::all();
            $filter_type = $request->type;
            $parent_topic = $request->parent_topic;
            return response()->json([
                "success"=>True,
                "html" => view('admin.topic.ajax.add-topic')->with([
                    'universities' => $universities,
                    'boards' => $boards,
                    'filter_type' => $filter_type,
                    'parent_topic' => $parent_topic,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'msgCode' => '400',
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'parent_topic' => 'nullable',
            'topic_by' => 'required_without:parent_topic',
            'board' => 'required_if:topic_by,board',
            'grade' => 'required_with:board',
            'university' => 'required_if:topic_by,course',
            'course' => 'required_with:university',
            'semester' => 'required_with:course',
            'subject' => 'required_without:parent_topic',
            'name' => 'required|max:255',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $parent_topic = Topic::where('id',$request->parent_topic)->first();
                $data = array(
                    'topic_by' => ($parent_topic) ? $parent_topic->topic_by : $request->topic_by,
                    'board_id' => ($parent_topic) ? $parent_topic->board_id : $request->board ?? Null,
                    'grade_id' => ($parent_topic) ? $parent_topic->grade_id : $request->grade ?? Null,
                    'university_id' => ($parent_topic) ? $parent_topic->university_id : $request->university ?? Null,
                    'course_id' => ($parent_topic) ? $parent_topic->course_id : $request->course ?? Null,
                    'semester_id' => ($parent_topic) ? $parent_topic->semester_id : $request->semester ?? Null,
                    'subject_id' => ($parent_topic) ? $parent_topic->subject_id : $request->subject ?? Null,
                    'parent_id' => ($parent_topic) ? $parent_topic->id : Null,
                    'name' => $request->name,
                    'status' => $request->status,
                );
                Topic::create($data);
                return response()->json([
                    'success' => true,
                    'msgText' => 'Topic Created',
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
            $topic = Topic::findOrFail($id);
            return response()->json([
                "success"=>True,
                "html" => view('admin.topic.ajax.edit-topic')->with([
                    'topic' => $topic,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success"=>False,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $topic = Topic::findOrFail($id);
                $topic->update([
                    'name' => $request->name,
                    'status' => $request->status,
                    'disabled' => 'no',
                ]);
                return response()->json([
                    'success' => true,
                    'msgText' => 'Topic Updated',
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
        DB::beginTransaction();
        try {
            $topic=Topic::findOrFail($id);
            $allchilds[]=$topic->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds,$topic->id);
            $allchildtopics = Arr::flatten($allchilds);

            $question_ids = Question::whereIn('topic_id',$allchildtopics)->pluck('id')->toArray();
            $test_ids = TestDetail::whereIn('question_id',$question_ids)->pluck('test_id')->toArray();
            $test_package_ids = TestPackageDetail::whereIn('test_id',$test_ids)->pluck('test_package_id')->toArray();
            TestPackage::whereIn('id',$test_package_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_series_ids = TestSeriesDetail::whereIn('test_id',$test_ids)->pluck('test_series_id')->toArray();
            TestSeries::whereIn('id',$test_series_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Test::whereIn('id',$test_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            TestSeriesDetail::whereIn('test_id',$test_ids)->delete();
            TestPackageDetail::whereIn('test_id',$test_ids)->delete();
            TestDetail::whereIn('question_id',$question_ids)->delete();
            Question::whereIn('topic_id',$allchildtopics)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);

            Topic::whereIn('id',$allchildtopics)->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $topic->name
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchsubjectbycourse(Request $request)
    {
        if($request->filled('id')){
            try{
                $subjects = Subject::where("course_id",$request->id)->where('disabled','no')->get();
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.subject-options')->with([
                        'subjects' => $subjects
                    ])->render(),
                ]);
            }
            catch(\Exception $ex){
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        }
        else{
            return response()->json([
                'msgCode' => '400',
                'msgText' => 'No Course Selected',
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

    public function fetchtopicbysubject(Request $request,$id)
    {
        try {
            $subject = Subject::findOrFail($id);
            if($request->topic_by == 'course') {
                $course = Course::findOrFail($request->course);
                $semester = Semester::findOrFail($request->semester);
                $topics = Topic::where('course_id',$course->id)->where('semester_id',$semester->id)->where('subject_id',$subject->id)->where('disabled','no')->get();
            } else {
                $board = Board::findOrFail($request->board);
                $grade = Grade::findOrFail($request->grade);
                $topics = Topic::where('board_id',$board->id)->where('grade_id',$grade->id)->where('subject_id',$subject->id)->where('disabled','no')->get();
            }
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.topic-options')->with([
                    'topics' => $topics,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
}
