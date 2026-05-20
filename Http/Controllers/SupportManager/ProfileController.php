<?php

namespace App\Http\Controllers\SupportManager;

use App\City;
use App\Http\Controllers\Controller;
use App\State;
use App\SupportManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $support_manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
            $states = State::where('country_id',101)->get();
            $cities = City::where('state_id',$support_manager->state_id)->get();
            return view('support-manager.profile-setting')->with([
                'support_manager' => $support_manager,
                'states' => $states,
                'cities' => $cities,
            ]);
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
        //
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
            'full_name' => 'required|max:255',
            "email"=>["required",Rule::unique('support_managers')->ignore(Auth::guard('support_manager')->user()->id),"email"],
            "mobile_number"=>["required",Rule::unique('support_managers')->ignore(Auth::guard('support_manager')->user()->id),"digits:10"],
            'city' => 'required',
            'profile_image' => 'nullable|image',
        ]);
        if($validator->passes()) {
            try{
                $manager = SupportManager::findOrFail(Auth::guard('support_manager')->user()->id);
                $data = array(
                    'full_name' => $request->full_name,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                );
                if($request->hasFile('profile_image')) {
                    if(isset($manager->profile_image) && Storage::exists($manager->profile_image)) {
                        Storage::delete($manager->profile_image);
                    }
                    $data['profile_image'] = $request->profile_image->store('support-manager/'.$manager->employee_code.'/profile');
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
        //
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
        //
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
}
