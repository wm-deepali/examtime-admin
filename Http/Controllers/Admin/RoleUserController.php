<?php

namespace App\Http\Controllers\Admin;

use App\City;
use App\Http\Controllers\Controller;
use App\RoleGroup;
use App\RoleGroupType;
use App\State;
use App\User;
use App\UserType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RoleUserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $users = User::where('isAdmin','no')->get();
        return view('admin.role-user.manage-role-user')->with([
            'users' => $users,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try{
            $states = State::where('country_id',101)->get();
            $role_groups = RoleGroup::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.role-user.ajax.add-role-user')->with([
                    'states' => $states,
                    'role_groups' => $role_groups,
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
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'role_group' => 'required',
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users',
            'mobile_number' => 'required|digits:10|unique:users',
            'state' => 'required',
            'city' => 'required',
            'pincode' => 'required|digits:6',
            'password' => 'required|min:8',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try{
                $role_group = RoleGroup::findOrFail($request->role_group);
                $data = array(
                    'role_group_id' => $role_group->id,
                    'name' => $request->name,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'pincode' => $request->pincode,
                    'password' => Hash::make($request->password),
                    'permission' => $role_group->permission,
                    // 'agrement_status' => $role_group->id == 9 ? "pending" : "",
                    'agrement_status' => "pending",
                );
                $user = User::create($data);
                $role_group_types = RoleGroupType::where('role_group_id',$role_group->id)->pluck('role_type')->toArray();
                foreach($role_group_types as $role_group_type) {
                    UserType::create([
                        'user_id' => $user->id,
                        'role_type' => $role_group_type,
                    ]);
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'User Created',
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
        try{
            $user = User::findOrFail($id);
            $states = State::where('country_id',101)->get();
            $cities = City::where('state_id',$user->state_id)->get();
            $role_groups = RoleGroup::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.role-user.ajax.edit-role-user')->with([
                    'user' => $user,
                    'states' => $states,
                    'cities' => $cities,
                    'role_groups' => $role_groups,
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
            'role_group' => 'required',
            'name' => 'required|max:255',
            "email"=>['required',Rule::unique('users')->ignore($id),'email'],
            "mobile_number"=>['required',Rule::unique('users')->ignore($id),'digits:10'],
            'state' => 'required',
            'city' => 'required',
            'pincode' => 'required|digits:6',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try{
                $user = User::findOrFail($id);
                $role_group = RoleGroup::findOrFail($request->role_group);
                $data = array(
                    'role_group_id' => $role_group->id,
                    'name' => $request->name,
                    'agrement_status' => $request->agrement_status,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'pincode' => $request->pincode,
                    'permission' => $role_group->permission,
                );
                $user->update($data);
                UserType::where('user_id',$user->id)->delete();
                $role_group_types = RoleGroupType::where('role_group_id',$role_group->id)->pluck('role_type')->toArray();
                foreach($role_group_types as $role_group_type) {
                    UserType::create([
                        'user_id' => $user->id,
                        'role_type' => $role_group_type,
                    ]);
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'User Updated',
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
            $role_user = User::findOrFail($id);
            $role_user->delete();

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

    public function editCustomPermission($id)
    {
        try {
            $role_user = User::findOrFail($id);
            $role_group_types = UserType::where('user_id',$role_user->id)->pluck('role_type')->toArray();
            return view('admin.role-user.custom-permission-user')->with([
                'role_user' => $role_user,
                'role_group_types' => $role_group_types,
            ]);
        } catch (\Exception $ex) {
            
        }
    }

    public function updateCustomPermission(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'role_type' => 'nullable',
            'permission' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $role_user = User::findOrFail($id);
                $role_user->update([
                    'permission' => $request->permission,
                ]);
                UserType::where('user_id',$role_user->id)->delete();
                $role_types = explode(',',$request->role_type);
                foreach($role_types as $role_type) {
                    UserType::create([
                        'user_id' => $role_user->id,
                        'role_type' => $role_type,
                    ]);
                }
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

    public function changeStatus($id)
    {
        DB::beginTransaction();
        try {
            $role_user = User::findOrFail($id);
            $status = 'active';
            if($role_user->status == 'active') {
                $status = 'block';
            }
            $role_user->update([
                'status' => $status,
            ]);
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

    public function editPassword($id)
    {
        try {
            $user = User::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.role-user.ajax.edit-role-user-password')->with([
                    'user' => $user,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function updatePassword(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'password' => 'required|min:8',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $user = User::findOrFail($id);
                $user->update([
                    'password' => Hash::make($request->password),
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'User Updated',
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
}
