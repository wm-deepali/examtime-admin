<?php

namespace App\Http\Controllers\Admin;

use App\BoardGrade;
use App\Grade;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $grades = Grade::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.grade.ajax.manage-grades')->with([
                'grades' => $grades,
            ]);
        } else {
            return view('admin.grade.manage-grades')->with([
                'grades' => $grades,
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
        try {
            return response()->json([
                "success" => true,
                "html" => view('admin.grade.ajax.add-grade')->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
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
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'slug' => 'required|unique:grades',
            'description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $data=array(
                    'name'=>$request->name,
                    'slug'=>$request->slug,
                    'description'=>$request->description,
                    'status'=>$request->status,
                );
                if($request->hasFile('image')){
                    $data['image']=$request->image->store('grades');
                }
                Grade::create($data);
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
            $grade = Grade::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.grade.ajax.edit-grade')->with([
                    'grade' => $grade,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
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
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'image' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'slug' => ['required',Rule::unique('grades','slug')->ignore($id)],
            'description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $grade = Grade::findOrFail($id);
                $data = array(
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'description' => $request->description,
                    'status' => $request->status,
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('grades');
                    if (isset($grade->image) && Storage::Exists($grade->image)) {
                        Storage::delete($grade->image);
                    }
                }
                $grade->update($data);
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
                'errors' => $validator->errors(),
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
        DB::beginTransaction();
        try{
            $grade = Grade::findOrFail($id);
            $subject_ids = Subject::where('grade_id',$grade->id)->pluck('id')->toArray();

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
            Subject::where('grade_id',$grade->id)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            BoardGrade::where('grade_id',$grade->id)->delete();
            $grade->delete();
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex){
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
