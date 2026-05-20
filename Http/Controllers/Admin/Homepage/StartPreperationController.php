<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\StartPreperation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
class StartPreperationController extends Controller
{
    public function index()
    {
        $datas = StartPreperation::all();
        return view('admin.homepage.manage-start-preperation')->with([
            'datas' => $datas
        ]);
    }

    public function create()
    {
        try{
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.add-start-preperation')->render(),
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
            'background_color' => 'required',
            'heading' => 'required',
            'short_description' => 'required',
            'button_name' => 'required',
            'button_link' => 'required',
            'icon' => ['required','image','mimes:jpg,png,jpeg,gif'],
            'status' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $data=$request->all();
            if($request->hasFile('icon')){
                $data['icon']=$request->icon->store('startpreparations');
            }
            StartPreperation::create($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'data Created',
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
            $data=StartPreperation::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.edit-start-preperation')->with([
                    'data' => $data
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
            'background_color' => 'required',
            'heading' => 'required',
            'short_description' => 'required',
            'button_name' => 'required',
            'button_link' => 'required',
            'icon' => ['nullable','image','mimes:jpg,png,jpeg,gif'],
            'status' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $startpreparations = StartPreperation::findOrFail($id);
            $data=$request->all();
            if($request->hasFile('icon')){
                $data['icon']=$request->icon->store('startpreparations');
                if(isset($startpreparations->icon) && Storage::Exists($startpreparations->icon)) {
                    Storage::delete($startpreparations->icon);
                }
            }
            
            $startpreparations->update($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'data Updated',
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
            $data = StartPreperation::findOrFail($id);
            if(isset($data->icon) && Storage::Exists($data->icon)) {
                Storage::delete($data->icon);
            }
            
            $data->delete();
            return redirect(route('admin.homepage.manage-start-preperation.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-start-preperation.index'))->with('error',$ex->getMessage());
        }
    }
}
