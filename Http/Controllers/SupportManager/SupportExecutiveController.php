<?php

namespace App\Http\Controllers\SupportManager;

use App\City;
use App\Http\Controllers\Controller;
use App\State;
use App\SupportExecutive;
use App\SupportManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SupportExecutiveController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $executives = SupportExecutive::latest()->where('support_manager_id',$support_manager->id)->withCount(['student_support_tickets','teacher_support_tickets'])->paginate(10);
            if($request->ajax()) {
                return view('support-manager.support-executive.ajax.manage-executive')->with([
                    'support_manager' => $support_manager,
                    'executives' => $executives,
                ]);
            } else {
                return view('support-manager.support-executive.index')->with([
                    'support_manager' => $support_manager,
                    'executives' => $executives,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $states = State::where('country_id',101)->get();
            return view('support-manager.support-executive.create')->with([
                'support_manager' => $support_manager,
                'states' => $states,
            ]);
        } catch (\Exception $ex) {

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
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'joining_date' => 'required',
            'full_name' => 'required|max:255',
            'father_name' => 'required|max:255',
            'email' => 'required|email|unique:support_executives',
            'mobile_number' => 'required|digits:10|unique:support_executives',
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
            'password' => 'required|min:8|confirmed',
        ]);
        if($validator->passes()) {
            try{
                $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
                while(true) {
                    $employee_code = 'SE'. random_int(100000,999999);
                    if (!SupportExecutive::where('employee_code',$employee_code)->exists()) {
                        break;
                    }
                }
                $data = array(
                    'support_manager_id' => $support_manager->id,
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
                    'adhaar_number' => $request->adhaar_number,
                    'pancard_number' => $request->pancard_number,
                    'password' => Hash::make($request->password),
                );
                if($request->hasFile('adhaar_document')) {
                    $data['adhaar_document'] = $request->adhaar_document->store('support-executive/'.$employee_code);
                }
                if($request->hasFile('pancard_document')) {
                    $data['pancard_document'] = $request->pancard_document->store('support-executive/'.$employee_code);
                }
                if($request->hasFile('other_document')) {
                    $data['other_document'] = $request->other_document->store('support-executive/'.$employee_code);
                }
                SupportExecutive::create($data);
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $executive = SupportExecutive::where('id',$id)->where('support_manager_id',$support_manager->id)->firstOrFail();
            return view('support-manager.support-executive.show')->with([
                'support_manager' => $support_manager,
                'executive' => $executive,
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $executive = SupportExecutive::where('id',$id)->where('support_manager_id',$support_manager->id)->firstOrFail();
            $states = State::where('country_id',101)->get();
            $cities = City::where('state_id',$executive->state_id)->get();
            return view('support-manager.support-executive.edit')->with([
                'support_manager' => $support_manager,
                'executive' => $executive,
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
            "email"=>["required",Rule::unique('support_executives')->ignore($id),"email"],
            "mobile_number"=>["required",Rule::unique('support_executives')->ignore($id),"digits:10"],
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
            'other_document' => 'nullable',
        ]);
        if($validator->passes()) {
            try{
                $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
                $executive = SupportExecutive::where('id',$id)->where('support_manager_id',$support_manager->id)->firstOrFail();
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
                    'adhaar_number' => $request->adhaar_number,
                    'pancard_number' => $request->pancard_number,
                );
                if($request->hasFile('adhaar_document')) {
                    if(isset($executive->adhaar_document) && Storage::exists($executive->adhaar_document)) {
                        Storage::delete($executive->adhaar_document);
                    }
                    $data['adhaar_document'] = $request->adhaar_document->store('support-executive/'.$executive->employee_code);
                }
                if($request->hasFile('pancard_document')) {
                    if(isset($executive->pancard_document) && Storage::exists($executive->pancard_document)) {
                        Storage::delete($executive->pancard_document);
                    }
                    $data['pancard_document'] = $request->pancard_document->store('support-executive/'.$executive->employee_code);
                }
                if($request->hasFile('other_document')) {
                    if(isset($executive->other_document) && Storage::exists($executive->other_document)) {
                        Storage::delete($executive->other_document);
                    }
                    $data['other_document'] = $request->other_document->store('support-executive/'.$executive->employee_code);
                }
                $executive->update($data);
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
        //
    }

    public function changeStatus($id)
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $executive = SupportExecutive::where('id',$id)->where('support_manager_id',$support_manager->id)->firstOrFail();
            $status = 'active';
            if($executive->status == 'active') {
                $status = 'block';
            }
            $executive->update([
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
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $executive = SupportExecutive::where('id',$id)->where('support_manager_id',$support_manager->id)->firstOrFail();
            return response()->json([
                'success' => true,
                "html" => view('support-manager.support-executive.ajax.edit-password')->with([
                    'executive' => $executive,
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
                $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
                $executive = SupportExecutive::where('id',$id)->where('support_manager_id',$support_manager->id)->firstOrFail();
                $executive->update([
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
