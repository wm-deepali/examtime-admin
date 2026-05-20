<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\RoleGroup;
use App\RoleGroupType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoleGroupController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $role_groups = RoleGroup::all();
        return view('admin.role-group.manage-role-group')->with([
            'role_groups' => $role_groups,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.role-group.add-role-group');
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
            'name' => 'required|max:255',
            'role_type' => 'nullable',
            'permission' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $role_group = RoleGroup::create([
                    'name' => $request->name,
                    'permission' => $request->permission,
                ]);
                $role_types = explode(',',$request->role_type);
                foreach($role_types as $role_type) {
                    RoleGroupType::create([
                        'role_group_id' => $role_group->id,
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

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        return view('admin.role-group.show-role-group-info');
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
            $role_group = RoleGroup::findOrFail($id);
            $role_group_types = RoleGroupType::where('role_group_id',$role_group->id)->pluck('role_type')->toArray();
            return view('admin.role-group.edit-role-group')->with([
                'role_group' => $role_group,
                'role_group_types' => $role_group_types,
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
            'name' => 'required|max:255',
            'role_type' => 'nullable',
            'permission' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $role_group = RoleGroup::findOrFail($id);
                $role_group->update([
                    'name' => $request->name,
                    'permission' => $request->permission,
                ]);
                RoleGroupType::where('role_group_id',$role_group->id)->delete();
                $role_types = explode(',',$request->role_type);
                foreach($role_types as $role_type) {
                    RoleGroupType::create([
                        'role_group_id' => $role_group->id,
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

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function changeStatus($id)
    {
        DB::beginTransaction();
        try {
            $role_group = RoleGroup::findOrFail($id);
            $status = 'active';
            if($role_group->status == 'active') {
                $status = 'block';
            }
            $role_group->update([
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
    
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $role_group = RoleGroup::findOrFail($id);
            $role_group->delete();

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
