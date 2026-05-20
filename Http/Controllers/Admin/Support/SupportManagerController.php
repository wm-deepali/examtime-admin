<?php

namespace App\Http\Controllers\Admin\Support;

use App\City;
use App\Http\Controllers\Controller;
use App\State;
use App\SupportManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SupportManagerController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $managers = SupportManager::latest()->withCount('support_executives')->paginate(10);
        if($request->ajax()) {
            return view('admin.support.ajax.manage-manager')->with([
                'managers' => $managers,
            ]);
        } else {
            return view('admin.support.manage-manager')->with([
                'managers' => $managers,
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
        $states = State::where('country_id',101)->get();
        return view('admin.support.add-manager')->with([
            'states' => $states,
        ]);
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
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'joining_date' => 'required',
            'full_name' => 'required|max:255',
            'father_name' => 'required|max:255',
            'email' => 'required|email|unique:support_managers',
            'mobile_number' => 'required|digits:10|unique:support_managers',
            'alternate_mobile_number' => 'nullable|digits:10',
            'gender' => 'required',
            'date_of_birth' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'pincode' => 'required|digits:6',
            'adhaar_number' => 'required',
            'adhaar_document' => 'required',
            'pancard_number' => 'required',
            'pancard_document' => 'required',
            'other_document' => 'required',
            'support_type' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);
        if($validator->passes()) {
            try{
                
                while(true) {
                    $employee_code = 'SM'. random_int(100000,999999);
                    if (!SupportManager::where('employee_code',$employee_code)->exists()) {
                        break;
                    }
                }
                $data = array(
                    'employee_code' => $employee_code,
                    'joining_date' => $request->joining_date,
                    'full_name' => $request->full_name,
                    'father_name' => $request->father_name,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'alternate_mobile_number' => $request->alternate_mobile_number,
                    'gender' => $request->gender,
                    'date_of_birth' => $request->date_of_birth,
                    'address' => $request->address,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'pincode' => $request->pincode,
                    'support_type' => $request->support_type,
                    'adhaar_number' => $request->adhaar_number,
                    'pancard_number' => $request->pancard_number,
                    'password' => Hash::make($request->password),
                );
                if($request->hasFile('adhaar_document')) {
                    $data['adhaar_document'] = $request->adhaar_document->store('support/manager/'.$employee_code);
                }
                if($request->hasFile('pancard_document')) {
                    $data['pancard_document'] = $request->pancard_document->store('support/manager/'.$employee_code);
                }
                if($request->hasFile('other_document')) {
                    $data['other_document'] = $request->other_document->store('support/manager/'.$employee_code);
                }
                SupportManager::create($data);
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
        try {
            $manager = SupportManager::findOrFail($id);
            return view('admin.support.show-manager')->with([
                'manager' => $manager,
            ]);
        } catch (\Exception $ex) {

        }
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
            $manager = SupportManager::findOrFail($id);
            $states = State::where('country_id',101)->get();
            $cities = City::where('state_id',$manager->state_id)->get();
            return view('admin.support.edit-manager')->with([
                'manager' => $manager,
                'states' => $states,
                'cities' => $cities,
            ]);
        } catch (\Exception $ex) {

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
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'joining_date' => 'required',
            'full_name' => 'required|max:255',
            'father_name' => 'required|max:255',
            "email"=>["required",Rule::unique('support_managers')->ignore($id),"email"],
            "mobile_number"=>["required",Rule::unique('support_managers')->ignore($id),"digits:10"],
            'alternate_mobile_number' => 'nullable|digits:10',
            'gender' => 'required',
            'date_of_birth' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'pincode' => 'required|digits:6',
            'adhaar_number' => 'required',
            'adhaar_document' => 'nullable',
            'pancard_number' => 'required',
            'pancard_document' => 'nullable',
            'support_type' => 'required',
            'other_document' => 'nullable',
        ]);
        if($validator->passes()) {
            try{
                $manager = SupportManager::findOrFail($id);
                $data = array(
                    'joining_date' => $request->joining_date,
                    'full_name' => $request->full_name,
                    'father_name' => $request->father_name,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'alternate_mobile_number' => $request->alternate_mobile_number,
                    'gender' => $request->gender,
                    'date_of_birth' => $request->date_of_birth,
                    'address' => $request->address,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'pincode' => $request->pincode,
                    'support_type' => $request->support_type,
                    'adhaar_number' => $request->adhaar_number,
                    'pancard_number' => $request->pancard_number,
                );
                if($request->hasFile('adhaar_document')) {
                    if(isset($manager->adhaar_document) && Storage::exists($manager->adhaar_document)) {
                        Storage::delete($manager->adhaar_document);
                    }
                    $data['adhaar_document'] = $request->adhaar_document->store('support/manager/'.$manager->employee_code);
                }
                if($request->hasFile('pancard_document')) {
                    if(isset($manager->pancard_document) && Storage::exists($manager->pancard_document)) {
                        Storage::delete($manager->pancard_document);
                    }
                    $data['pancard_document'] = $request->pancard_document->store('support/manager/'.$manager->employee_code);
                }
                if($request->hasFile('other_document')) {
                    if(isset($manager->other_document) && Storage::exists($manager->other_document)) {
                        Storage::delete($manager->other_document);
                    }
                    $data['other_document'] = $request->other_document->store('support/manager/'.$manager->employee_code);
                }
                $manager->update($data);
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
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $manager = SupportManager::findOrFail($id);
            if(isset($manager->adhaar_document) && Storage::exists($manager->adhaar_document)) {
                Storage::delete($manager->adhaar_document);
            }
            if(isset($manager->pancard_document) && Storage::exists($manager->pancard_document)) {
                Storage::delete($manager->pancard_document);
            }
            if(isset($manager->other_document) && Storage::exists($manager->other_document)) {
                Storage::delete($manager->other_document);
            }
            $manager->delete();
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

    public function changeStatus($id)
    {
        try {
            $manager = SupportManager::findOrFail($id);
            $status = 'active';
            if($manager->status == 'active') {
                $status = 'block';
            }
            $manager->update([
                'status' => $status
            ]);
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

    public function editPassword($id)
    {
        try {
            $manager = SupportManager::findOrFail($id);
            return response()->json([
                'success' => true,
                "html" => view('admin.support.ajax.edit-manager-password')->with([
                    'manager' => $manager,
                ])->render(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function updatePassword(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'password' => 'required|min:8|confirmed'
        ]);
        if($validator->passes()) {
            try{
                $manager = SupportManager::findOrFail($id);
                $manager->update([
                    'password' => Hash::make($request->password),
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
}
