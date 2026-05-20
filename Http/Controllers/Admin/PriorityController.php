<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Priority;
use Illuminate\Http\Request;

class PriorityController extends Controller
{
    public function index()
    {
        $priorities = Priority::latest()->paginate(10);
        return view('admin.priority.index', compact('priorities'));
    }

    public function create()
    {
        return view('admin.priority.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|max:255|unique:priorities,name',
        ]);

        Priority::create([
            'name' => $request->name,
            'status' => 'active',
        ]);

        return redirect()->route('admin.priority.index')
            ->with('success', 'Priority Added Successfully!');
    }

    public function edit($id)
    {
        $priority = Priority::findOrFail($id);
        return view('admin.priority.edit', compact('priority'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'  => "required|max:255|unique:priorities,name,$id",
        ]);

        $priority = Priority::findOrFail($id);
        $priority->update([
            'name' => $request->name,
        ]);

        return redirect()->route('admin.priority.index')
            ->with('success', 'Priority Updated Successfully!');
    }

    public function destroy($id)
    {
        $priority = Priority::findOrFail($id);
        $priority->delete();

        return redirect()->back()->with('success','Priority Deleted!');
    }

    public function changeStatus($id)
    {
        $priority = Priority::findOrFail($id);
        $priority->status = $priority->status == 'active' ? 'inactive' : 'active';
        $priority->save();

        return redirect()->back()->with('success','Status Updated!');
    }
}
