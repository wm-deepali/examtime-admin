<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\DemoClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\CompetitiveCommission; 
use App\ExamCategory; 
class DemoClassController extends Controller
{
    public function index()
    {
        $democlass = DemoClass::latest()->get();
        return view('admin.homepage.manage-demo-class')->with([
            'democlass' => $democlass
        ]);
    }

    public function create()
    {
        try{
             $competitive_commissions = CompetitiveCommission::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.add-demo-class',compact('competitive_commissions'))->render(),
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
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'video' => 'required',
            'competitive_comission' => 'required',
            'exam_category' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif'],
            'duration' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $data=array(
                'title' => $request->title,
                'youtube_url' => $request->video,
                'duration' => $request->duration,
                'exam_category_id' => $request->exam_category,
                'competitive_comission_id' => $request->competitive_comission,
            );
            
            if($request->hasFile('image')){
                $data['image']=$request->image->store('sliders');
            }
            DemoClass::create($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'DemoClass Created',
                ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }

    public function edit($id)
    {
        try{
            $democlass=DemoClass::findOrFail($id);
            $competitive_commissions = CompetitiveCommission::all();
            $exam_categorys = ExamCategory::where('competitive_commission_id',$democlass->competitive_comission_id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.edit-demo-class')->with([
                    'democlass' => $democlass,
                    'competitive_commissions' => $competitive_commissions,
                    'exam_categorys' => $exam_categorys,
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
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'video' => 'required',
            'competitive_comission' => 'required',
            'exam_category' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif'],
            'duration' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $democlass = DemoClass::findOrFail($id);
            $data=array(
                'title' => $request->title,
                'youtube_url' => $request->video,
                'duration' => $request->duration,
                'exam_category_id' => $request->exam_category,
                'competitive_comission_id' => $request->competitive_comission,
            );
            if($request->hasFile('image')){
                $data['image']=$request->image->store('democlass');
                if(isset($democlass->image) && Storage::Exists($democlass->image)) {
                    Storage::delete($democlass->image);
                }
            }
            
            $democlass->update($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Demo Class Updated',
                ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }

    public function destroy($id)
    {
        try {
            $democlass = DemoClass::findOrFail($id);
            if(isset($democlass->image) && Storage::Exists($democlass->image)) {
                Storage::delete($democlass->image);
            }
            $democlass->delete();
            return redirect(route('admin.homepage.manage-demo-class.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-demo-class.index'))->with('error',$ex->getMessage());
        }
    }
}
