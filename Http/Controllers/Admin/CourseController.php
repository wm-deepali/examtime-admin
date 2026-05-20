<?php

namespace App\Http\Controllers\Admin;

use App\Course;
use App\Http\Controllers\Controller;
use App\PackagePageContent;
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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Intervention\Image\Facades\Image;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.course.ajax.manage-course')->with('courses',$courses);
        } else {
            return view('admin.course.manage-course')->with('courses',$courses);
        }
    }

    public function create()
    {
        try{
            $universities = University::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.course.ajax.add-course')->with([
                    'universities' => $universities,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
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
            'university' => 'required',
            'name' => 'required|max:255',
            'slug' => 'required|unique:courses',
            'logo' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try{
                $data=array(
                    'university_id' => $request->university,
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'description' => $request->description,
                    'status' => $request->status,
                );
                if($request->hasFile('logo')){
                    $data['logo']=$request->logo->store('courses');
                }
                $course = Course::create($data);
                $course->update([
                    'code' => 'Course'.$course->id,
                ]);
                $contentData = array([
                    'exam_type' => 'course_wise',
                    'course_id' => $course->id,
                    'name' => 'Section 1',
                    'heading_tag' => 'Enter %ClassName% if you want class name',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],[
                    'exam_type' => 'course_wise',
                    'course_id' => $course->id,
                    'name' => 'Section 2',
                    'heading_tag' => Null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],[
                    'exam_type' => 'course_wise',
                    'course_id' => $course->id,
                    'name' => 'Section 3',
                    'heading_tag' => Null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],[
                    'exam_type' => 'course_wise',
                    'course_id' => $course->id,
                    'name' => 'Section 4',
                    'heading_tag' => Null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                PackagePageContent::insert($contentData);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Course Created',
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

    public function edit($id)
    {
        try{
            $course=Course::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.course.ajax.edit-course')->with([
                    'course' => $course,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success" => false,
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
            'name' => 'required|max:255',
            'slug' => ['required',Rule::unique('courses','slug')->ignore($id)],
            'image' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $course = Course::findOrFail($id);
                $data = array(
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'description' => $request->description,
                    'status' => $request->status,
                );
                if($request->hasFile('logo')){
                    $data['logo']=$request->logo->store('courses');
                }
                $course->update($data);
                return response()->json([
                    'success' => true,
                    'msgText' => 'Course Updated',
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
            $course=Course::findOrFail($id);
            $subject_ids=Subject::where('course_id',$course->id)->pluck('id')->toArray();

            $topic_ids=Topic::whereIn('subject_id',$subject_ids)->pluck('id')->toArray();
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
            Topic::whereIn('subject_id',$subject_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            
            Subject::where('course_id',$course->id)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $course->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $course->name
            ]);
        } catch(\Exception $ex){
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        }
    }
}
