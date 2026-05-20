<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Http\Controllers\Controller;
use App\PackagePageContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AcademicPackagePageContentController extends Controller
{
    public function show($id)
    {
        try {
            $board = Board::findOrFail($id);
            $package_page_contents = PackagePageContent::where('board_id',$board->id)->where('exam_type','board_wise')->get();
            return view('admin.academic-package-page-content.manage-academic-package-page-content')->with([
                'board' => $board,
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
                "html" => view('admin.academic-package-page-content.ajax.edit-package-page-content')->with([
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
            'image' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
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
                    $data['image']=$request->image->store('package-page-content');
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
