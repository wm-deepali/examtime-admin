<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\TeacherType;

class TeacherTypeController extends Controller
{
    public function index()
    {
        $types = TeacherType::paginate(10);
        return view('admin.teacher-type.index', compact('types'));
    }

    public function store(Request $request)
    {
        $request->validate(['name'=>'required']);
        TeacherType::create([
            'name'=>$request->name,
            'status'=>$request->status ?? 'active'
        ]);
        return back()->with('success','Added Successfully');
    }

    public function update(Request $request, TeacherType $teacherType)
    {
        $request->validate(['name'=>'required']);
        $teacherType->update([
            'name'=>$request->name,
            'status'=>$request->status ?? 'active'
        ]);
        return back()->with('success','Updated Successfully');
    }

    public function destroy(TeacherType $teacherType)
    {
        $teacherType->delete();
        return back()->with('success','Deleted Successfully');
    }
}

