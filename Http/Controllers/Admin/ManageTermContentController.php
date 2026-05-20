<?php

namespace App\Http\Controllers\Admin;

use App\ManageTermContent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
class ManageTermContentController extends Controller
{
    public function manageteacherterm(){
        $term = ManageTermContent::where('id',1)->first();
        return view('admin.manage-term.teacher-term',compact('term'));
    }
    public function managecontentwriterterm(){
        $term = ManageTermContent::where('id',2)->first();
        return view('admin.manage-term.contentwriter-term',compact('term'));
    }
    public function manageteacheroncallterm(){
        $term = ManageTermContent::where('id',3)->first();
        return view('admin.manage-term.teacher-on-call-term',compact('term'));
    }
    public function updateterm(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'required',
        ]);
        if($validator->passes()) {
            try{
                ManageTermContent::updateOrCreate(['id'=>$request->id],$request->all());
                
                return response()->json([
                    'success' => true,
                    'message' => "Updated Successfully!",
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
}
