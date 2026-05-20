<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\ExamCategory;
use App\TestSeriesPageContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class CompetitivePackagePageContentController extends Controller
{
    public function show($id)
    {
        try {
            $exam_category = ExamCategory::findOrFail($id);
            $test_series_page_contents = TestSeriesPageContent::where('exam_category_id',$exam_category->id)->get();
            return view('admin.competitive-package-page-content.manage-competitive-package-page-content')->with([
                'exam_category' => $exam_category,
                'test_series_page_contents' => $test_series_page_contents,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function edit($id)
    {
        try{
            $test_series_page_content = TestSeriesPageContent::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.competitive-package-page-content.ajax.edit-test-series-page-content')->with([
                    'test_series_page_content' => $test_series_page_content,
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
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'heading'=>'required',
            'sub_heading'=>'nullable',
            'image'=>'nullable',
            'description'=>'required',
        ]);
        if($validator->passes()) {
            try{
                $test_series_page_content = TestSeriesPageContent::findOrFail($id);
                $data=array(
                    'heading'=>$request->heading,
                    'sub_heading'=>$request->sub_heading,
                    'description'=>$request->description,
                );
                if($request->hasFile('image')){
                    $data['image']=$request->image->store('test-series-page-content');
                    if(isset($test_series_page_content->image) && Storage::exists($test_series_page_content->image)) {
                        Storage::delete($test_series_page_content->image);
                    }
                }
                $test_series_page_content->update($data);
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

    public function changeStatus($id)
    {
        try{
            $test_series_page_content = TestSeriesPageContent::findOrFail($id);
            if($test_series_page_content->status == 'active') {
                $data = array('status'=>'block');
            } else {
                $data = array('status'=>'active');
            }
            $test_series_page_content->update($data);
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
    }
}
