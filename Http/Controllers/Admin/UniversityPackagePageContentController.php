<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Course;
use App\PackagePageContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;

class UniversityPackagePageContentController extends Controller
{
    public function show($id)
    {
        try {
            $course = Course::findOrFail($id);
            $package_page_contents = PackagePageContent::where('course_id',$course->id)->where('exam_type','course_wise')->get();
            return view('admin.university-package-page-content.manage-university-package-page-content')->with([
                'course' => $course,
                'package_page_contents' => $package_page_contents,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function edit($id)
    {
        try{
            $package_page_content = PackagePageContent::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.university-package-page-content.ajax.edit-package-page-content')->with([
                    'package_page_content' => $package_page_content,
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
                $package_page_content = PackagePageContent::findOrFail($id);
                $data=array(
                    'heading'=>$request->heading,
                    'sub_heading'=>$request->sub_heading,
                    'description'=>$request->description,
                );
                if($request->hasFile('image')){
                    $imagehash=$request->image->hashName();
                    $data['image']=$request->image->store('package-page-content');
                    $path = storage_path('app/public/package-page-content/'.$imagehash);
                    Image::make($request->image)->resize(600,600,function($constraint){
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    })->save($path);
                    if(isset($package_page_content->image) && Storage::exists($package_page_content->image)) {
                        Storage::delete($package_page_content->image);
                    }
                }
                $package_page_content->update($data);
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
            $package_page_content = PackagePageContent::findOrFail($id);
            if($package_page_content->status == 'active') {
                $data = array('status'=>'block');
            } else {
                $data = array('status'=>'active');
            }
            $package_page_content->update($data);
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
