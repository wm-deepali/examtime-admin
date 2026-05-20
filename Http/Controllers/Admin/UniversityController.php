<?php

namespace App\Http\Controllers\Admin;

use App\City;
use App\Http\Controllers\Controller;
use App\State;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UniversityController extends Controller
{
    public function index(Request $request)
    {
        $universities = University::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.university.ajax.manage-university')->with([
                'universities' => $universities,
            ]);
        } else {
            return view('admin.university.manage-university')->with([
                'universities' => $universities,
            ]);
        }
    }

    public function create()
    {
        try{
            $states = State::where('country_id',101)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.university.ajax.add-university')->with([
                    'states' => $states,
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
            'name' => 'required|max:255',
            'slug' => 'required|unique:universities',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'email' => 'required|unique:universities',
            'contact' => 'required|digits:10|unique:universities',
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
            DB::beginTransaction();
            try{
                $data=array(
                    'name'=>$request->name,
                    'slug'=>$request->slug,
                    'email'=>$request->email,
                    'contact'=>$request->contact,
                    'description'=>$request->description,
                    'state_id'=>$request->state,
                    'city_id'=>$request->city,
                    'address'=>$request->address,
                    'meta_title'=>$request->meta_title,
                    'meta_tag'=>$request->meta_tag,
                    'meta_description'=>$request->meta_description,
                    'status'=>$request->status,
                );
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('universities');
                }
                $university = University::create($data);
                $university->update([
                    'code' => 'UNI'.$university->id,
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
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
            $university = University::findOrFail($id);
            $states = State::where('country_id',101)->get();
            $cities = City::where('state_id',$university->state_id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.university.ajax.edit-university')->with([
                    'university' => $university,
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
            'slug' => ['required',Rule::unique('universities','slug')->ignore($id)],
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'email' => ['required',Rule::unique('universities','email')->ignore($id),'email'],
            'contact' => ['required',Rule::unique('universities','contact')->ignore($id),'digits:10'],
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
                $university = University::findOrFail($id);
                $data = array(
                    'name'=>$request->name,
                    'slug'=>$request->slug,
                    'email'=>$request->email,
                    'contact'=>$request->contact,
                    'description'=>$request->description,
                    'state_id'=>$request->state,
                    'city_id'=>$request->city,
                    'address'=>$request->address,
                    'meta_title'=>$request->meta_title,
                    'meta_tag'=>$request->meta_tag,
                    'meta_description'=>$request->meta_description,
                    'status'=>$request->status,
                );
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('universities');
                    if(isset($university->image) && Storage::exists($university->image)) {
                        Storage::delete($university->image);
                    }
                }
                $university->update($data);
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
            $university = University::findOrFail($id);
            if(isset($university->image) && Storage::exists($university->image)) {
                Storage::delete($university->image);
            }
            $university->delete();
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
