<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Board;
use App\City;
use App\School;
use App\State;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class SchoolController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $schools = School::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.school.ajax.manage-school')->with([
                'schools' => $schools,
            ]);
        } else {
            return view('admin.school.manage-school')->with([
                'schools' => $schools,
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
        try{
            $boards = Board::all();
            $states = State::where('country_id',101)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.school.ajax.add-school')->with([
                    'states' => $states,
                    'boards' => $boards,
                ])->render(),
            ]);
        }catch(\Exception $ex){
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
            'board' => 'required',
            'name' => 'required|max:255',
            'slug' => 'required|unique:schools',
            'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'email' => 'required|unique:schools',
            'contact' => 'required|digits:10|unique:schools',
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
                    'board_id' => $request->board,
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
                    $data['image'] = $request->image->store('admin/schools');
                }
                $school = School::create($data);
                $school->update([
                    'code' => 'SCH'.$school->id,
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
            $school = School::findOrFail($id);
            $states = State::where('country_id',101)->get();
            $cities = City::where('state_id',$school->state_id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.school.ajax.edit-school')->with([
                    'school' => $school,
                    'states' => $states,
                    'cities' => $cities,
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
            'slug' => ['required',Rule::unique('schools','slug')->ignore($id)],
            'image' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'email' => ['required',Rule::unique('schools','email')->ignore($id),'email'],
            'contact' => ['required',Rule::unique('schools','contact')->ignore($id),'digits:10'],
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
            try {
                $school = School::findOrFail($id);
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
                    $data['image'] = $request->image->store('admin/schools');
                    if(isset($school->image) && Storage::exists($school->image)) {
                        Storage::delete($school->image);
                    }
                }
                $school->update($data);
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

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $school = School::findOrFail($id);
            if(isset($school->image) && Storage::exists($school->image)) {
                Storage::delete($school->image);
            }
            $school->delete();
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
