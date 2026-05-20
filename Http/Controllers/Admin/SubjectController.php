<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\Http\Controllers\Controller;
use App\Question;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        if($request->type == 'academics') {
            $subjects = Subject::latest()->where('subject_by','board')->paginate(10);
            $filter_type = $request->type;
        } elseif($request->type == 'university') {
            $subjects = Subject::latest()->where('subject_by','course')->paginate(10);
            $filter_type = $request->type;
        } else {
            return redirect(route('admin.manage-subject.index','type=academics'));
        }
        if($request->ajax()) {
            return view('admin.subject.ajax.manage-subject')->with([
                'subjects' => $subjects,
                'filter_type' => $filter_type,
            ]);
        } else {
            return view('admin.subject.manage-subject')->with([
                'subjects' => $subjects,
                'filter_type' => $filter_type,
            ]);
        }
    }

    public function create(Request $request)
    {
        try{
            $universities = University::all();
            $boards = Board::whereHas('grades')->get();
            $filter_type = $request->type;
            return response()->json([
                "success"=>True,
                "html" => view('admin.subject.ajax.add-subject')->with([
                    'filter_type' => $filter_type,
                    'universities' => $universities,
                    'boards' => $boards,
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

    public function store(Request $request)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'subject_by' => 'required',
            'board' => 'required_if:subject_by,board',
            'grade' => 'required_with:board',
            'university' => 'required_if:subject_by,course',
            'course' => 'required_if:subject_by,course',
            'semester' => 'required_if:subject_by,course',
            'name'=>'required|max:255',
            'slug' => 'required|unique:subjects',
            'status'=>'required',
        ]);
        if($validator->passes()) {
            try{
                $subject = Subject::create([
                    'subject_by' => $request->subject_by,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'status' => $request->status,
                ]);
                $subject->update([
                    'code' => 'Subject'.$subject->id,
                ]);
                return response()->json([
                    'success' => true,
                    'msgText' => 'Subject Created',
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
            $subject = Subject::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.subject.ajax.edit-subject')->with([
                    'subject' => $subject,
                ])->render(),
            ]);
        } catch(\Exception $ex){
            return response()->json([
                'msgCode' => '400',
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name'=>'required|max:255',
            'slug' => ['required',Rule::unique('subjects','slug')->ignore($id)],
            'status'=>'required',
        ]);
        if($validator->passes()) {
            try{
                $subject = Subject::findOrFail($id);
                $subject->update([
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'status' => $request->status,
                    'disabled' => 'no',
                ]);
                return response()->json([
                    'success' => true,
                    'msgText' => 'Subject Updated',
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
        try{
            $subject=Subject::findOrFail($id);
            $topic_ids=Topic::where('subject_id',$subject->id)->pluck('id')->toArray();
            $question_ids = Question::whereIn('topic_id',$topic_ids)->pluck('id')->toArray();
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
            Question::whereIn('topic_id',$topic_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Topic::where('subject_id',$subject->id)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);

            $subject->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $subject->name
            ]);
        } catch(\Exception $ex){
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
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
}
