<?php

namespace App\Http\Controllers\Admin;

use App\City;
use App\College;
use App\Http\Controllers\Controller;
use App\State;
use App\University;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class CollegeController extends Controller
{
    public function index(Request $request)
    {
        $colleges = College::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.college.ajax.manage-college')->with([
                'colleges' => $colleges,
            ]);
        } else {
            return view('admin.college.manage-college')->with([
                'colleges' => $colleges,
            ]);
        }
    }

    public function create()
    {
        try{
            $universities = University::all();
            $states = State::where('country_id',101)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.college.ajax.add-college')->with([
                    'states' => $states,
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
            'slug' => 'required|unique:colleges',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'email' => 'required|unique:colleges',
            'contact' => 'required|digits:10|unique:colleges',
            'description' => 'required',
            'state' => 'required',
            'city' => 'required',
            'address' => 'required',
            'meta_title' => 'required',
            'meta_tag' => 'required',
            'meta_description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $data=array(
                    'university_id' => $request->university,
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'email' => $request->email,
                    'contact' => $request->contact,
                    'description' => $request->description,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'address' => $request->address,
                    'meta_title' => $request->meta_title,
                    'meta_tag' => $request->meta_tag,
                    'meta_description' => $request->meta_description,
                    'status' => $request->status,
                );
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('colleges');
                }
                $college = College::create($data);
                $college->update([
                    'code' => 'COL'.$college->id,
                ]);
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
            $college = College::findOrFail($id);
            $states = State::where('country_id',101)->get();
            $cities = City::where('state_id',$college->state_id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.college.ajax.edit-college')->with([
                    'college' => $college,
                    'states' => $states,
                    'cities' => $cities,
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
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'slug' => ['required',Rule::unique('colleges','slug')->ignore($id)],
            'image' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'email' => ['required',Rule::unique('colleges','email')->ignore($id),'email'],
            'contact' => ['required',Rule::unique('colleges','contact')->ignore($id),'digits:10'],
            'description' => 'required',
            'state' => 'required',
            'city' => 'required',
            'address' => 'required',
            'meta_title' => 'required',
            'meta_tag' => 'required',
            'meta_description' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try{
                $college = College::findOrFail($id);
                $data = array(
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'email' => $request->email,
                    'contact' => $request->contact,
                    'description' => $request->description,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'address' => $request->address,
                    'meta_title' => $request->meta_title,
                    'meta_tag' => $request->meta_tag,
                    'meta_description' => $request->meta_description,
                    'status' => $request->status,
                );
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('colleges');
                    if(isset($college->image) && Storage::exists($college->image)) {
                        Storage::delete($college->image);
                    }
                }
                $college->update($data);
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
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $college = College::findOrFail($id);
            if(isset($college->image) && Storage::exists($college->image)) {
                Storage::delete($college->image);
            }
            $college->delete();
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
