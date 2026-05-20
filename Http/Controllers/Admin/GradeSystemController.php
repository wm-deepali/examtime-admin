<?php

namespace App\Http\Controllers\Admin;

use App\GradeSystem;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GradeSystemController extends Controller
{
    public function index()
    {
        $grades=GradeSystem::latest()->get();
        return view('admin.grade-system.manage-grade-system')->with([
            'grades' => $grades
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'grade'=>'required',
            'board_type'=>'required',
            'from_percentage'=>'required|numeric|gte:0',
            'to_percentage'=>'required|numeric|gt:0',
        ]);
        try {
            GradeSystem::create([
                'grade'=>$request->grade,
                'board_type'=>$request->board_type,
                'from_percentage'=>$request->from_percentage,
                'to_percentage'=>$request->to_percentage
            ]);
            return redirect(route('admin.manage-grade-system.index'))->with('success','Add Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-grade-system.index'))->with('error','Error Encountered :'.$ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'grade'=>'required',
            'board_type'=>'required',
            'from_percentage'=>'required|numeric|gte:0',
            'to_percentage'=>'required|numeric|gt:0',
            'status'=>'required'
        ]);
        try {
            GradeSystem::findOrFail($id);
            GradeSystem::where('id',$id)->update([
                'grade'=>$request->grade,
                'board_type'=>$request->board_type,
                'from_percentage'=>$request->from_percentage,
                'to_percentage'=>$request->to_percentage,
                'status'=>$request->status
            ]);
            return redirect(route('admin.manage-grade-system.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-grade-system.index'))->with('error','Error Encountered :'.$ex->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            GradeSystem::findOrFail($id);
            GradeSystem::where('id',$id)->delete();
            return redirect(route('admin.manage-grade-system.index'))->with('success','Delete Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-grade-system.index'))->with('error','Error Encountered :'.$ex->getMessage());
        }
    }
}
