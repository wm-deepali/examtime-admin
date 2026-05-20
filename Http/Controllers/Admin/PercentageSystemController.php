<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\PercentageSystem;
use Illuminate\Http\Request;

class PercentageSystemController extends Controller
{
    public function index()
    {
        $divisions = PercentageSystem::latest()->get();
        return view('admin.percentage-system.manage-percentage-system')->with([
            'divisions' => $divisions
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'division'=>'required',
            'from_percentage'=>'required|numeric|gte:0',
            'to_percentage'=>'required|numeric|gt:0',
        ]);
        try {
            PercentageSystem::create([
                'division'=>$request->division,
                'from_percentage'=>$request->from_percentage,
                'to_percentage'=>$request->to_percentage
            ]);
            return redirect(route('admin.manage-percentage-system.index'))->with('success','Add Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-percentage-system.index'))->with('error','Error Encountered :'.$ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'division'=>'required',
            'from_percentage'=>'required|numeric|gte:0',
            'to_percentage'=>'required|numeric|gt:0',
            'status'=>'required'
        ]);
        try {
            PercentageSystem::findOrFail($id);
            PercentageSystem::where('id',$id)->update([
                'division'=>$request->division,
                'from_percentage'=>$request->from_percentage,
                'to_percentage'=>$request->to_percentage,
                'status'=>$request->status
            ]);
            return redirect(route('admin.manage-percentage-system.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-percentage-system.index'))->with('error','Error Encountered :'.$ex->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            PercentageSystem::findOrFail($id);
            PercentageSystem::where('id',$id)->delete();
            return redirect(route('admin.manage-percentage-system.index'))->with('success','Delete Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-percentage-system.index'))->with('error','Error Encountered :'.$ex->getMessage());
        }
    }
}
