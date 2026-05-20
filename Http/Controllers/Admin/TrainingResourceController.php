<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Board;
use App\Course;
use App\ExamCategory;
use App\TrainingResource;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class TrainingResourceController extends Controller
{
    public function index(Request $request)
    {
        if($request->type == 'academics') {
            $training_resources = TrainingResource::latest()->where('exam_type','board_wise')->paginate(10);
            $filter_type = $request->type;
        } elseif($request->type == 'university') {
            $training_resources = TrainingResource::latest()->where('exam_type','course_wise')->paginate(10);
            $filter_type = $request->type;
        }elseif($request->type == 'competitive'){
            $training_resources = TrainingResource::latest()->where('exam_type','category_wise')->paginate(10);
            $filter_type = $request->type;
        } else {
            $training_resources = TrainingResource::latest()->paginate(10);
            $filter_type = Null;
        }
        if($request->ajax()) {
            return view('admin.training-resource.ajax.manage-training-resource')->with([
                'training_resources' => $training_resources,
                'filter_type' => $filter_type,
            ]);
        } else {
            return view('admin.training-resource.manage-training-resource')->with([
                'training_resources' => $training_resources,
                'filter_type' => $filter_type,
            ]);
        }
    }

    public function create(Request $request)
    {
        try{
            $exam_categories = ExamCategory::whereNull('parent_id')->get();
            $universities = University::all();
            $boards = Board::all();
            $filter_type = $request->type;
            return view('admin.training-resource.add-training-resource')->with([
                'exam_categories' => $exam_categories,
                'universities' => $universities,
                'boards' => $boards,
                'filter_type' => $filter_type,
            ]);
        }catch(\Exception $ex){
            
        }
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'exam_type' => 'required',
            'exam_category' =>'required_if:exam_type,category_wise',
            'board' =>'required_if:exam_type,board_wise',
            'grade' =>'required_if:exam_type,board_wise',
            'university' =>'required_if:exam_type,course_wise',
            'course' =>'required_if:exam_type,course_wise',
            'title' => 'required|max:255',
            'type' => 'required',
            'status' => 'required',
            'mode' => 'required',
            'video' => 'required_if:type,video|required_if:type,pdf+video|required_if:type,link+video|max:255',
            'link' => 'required_if:type,link|required_if:type,pdf+link|required_if:type,link+video|max:255',
            'pdf' => 'required_if:type,pdf|required_if:type,pdf+link|required_if:type,pdf+video',
        ]);
        if($validator->passes()) {
            try{
                $data=array(
                    'exam_type' => $request->exam_type,
                    'exam_category_id' => $request->exam_category,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'title' => $request->title,
                    'type' => $request->type,
                    'status' => $request->status,
                    'video' => $request->video,
                    'link' => $request->link,
                    'mode' => $request->mode,
                    'short_description' => $request->short_description,
                    'content' => $request->content,
                );
                if($request->hasFile('pdf')) {
                    $data['pdf'] = $request->pdf->store('admin/training-resource');
                }
                TrainingResource::create($data);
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
            $training_resource = TrainingResource::findOrFail($id);
            $exam_categories = ExamCategory::whereNull('parent_id')->get();
            $universities = University::all();
            $courses = Course::where('university_id',$training_resource->university_id)->get();
            $boards = Board::all();
            $board_grade = Board::find($training_resource->board_id);
            $filter_type = 'academics';
            if($training_resource->exam_type == 'course_wise') {
                $filter_type = 'university';
            }
            if($training_resource->exam_type == 'category_wise') {
                $filter_type = 'competitive';
            }
            return view('admin.training-resource.edit-training-resource')->with([
                'training_resource' => $training_resource,
                'exam_categories' => $exam_categories,
                'universities' => $universities,
                'courses' => $courses,
                'boards' => $boards,
                'board_grade' => $board_grade,
                'filter_type' => $filter_type,
            ]);
        }catch(\Exception $ex){
            
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'exam_type' => 'required',
            'exam_category' =>'required_if:exam_type,category_wise',
            'board' =>'required_if:exam_type,board_wise',
            'grade' =>'required_if:exam_type,board_wise',
            'university' =>'required_if:exam_type,course_wise',
            'course' =>'required_if:exam_type,course_wise',
            'title' => 'required|max:255',
            'type' => 'required',
            'status' => 'required',
            'video' => 'required_if:type,video|required_if:type,pdf+video|required_if:type,link+video|max:255',
            'link' => 'required_if:type,link|required_if:type,pdf+link|required_if:type,link+video|max:255',
            'pdf' => 'nullable',
        ]);
        if($validator->passes()) {  
            try{
                $training_resource = TrainingResource::findOrFail($id);
                $data=array(
                    'exam_type' => $request->exam_type,
                    'exam_category_id' => $request->exam_category,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'title' => $request->title,
                    'type' => $request->type,
                    'status' => $request->status,
                    'video' => $request->video,
                    'link' => $request->link,
                    'mode' => $request->mode,
                    'short_description' => $request->short_description,
                    'content' => $request->content,
                );
                if($request->hasFile('pdf')) {
                    $data['pdf'] = $request->pdf->store('training-resource');
                    if(isset($training_resource->pdf) && Storage::exists($training_resource->pdf)) {
                        Storage::delete($training_resource->pdf);
                    }
                }
                $training_resource->update($data);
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
            $training_resource = TrainingResource::findOrFail($id);
            if(isset($training_resource->pdf) && Storage::exists($training_resource->pdf)) {
                Storage::delete($training_resource->pdf);
            }
            $training_resource->delete();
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
}
