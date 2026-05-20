<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\MediaPressRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaPressController extends Controller
{
    public function index()
    {
        $records = MediaPressRelease::latest()->get();
        return view('admin.media-press.manage-media-press')->with([
            'records' => $records
        ]);
    }

    public function create()
    {
        return view('admin.media-press.add-media-press');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'   => 'required|max:255',
            'content' => 'nullable',
            'image'   => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
            'status'  => 'required'
        ]);

        try {
            $data = $request->only('title','content','status');

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('media_press', 'public');
            }

            MediaPressRelease::create($data);

            return redirect()->route('admin.manage-media-press.index')
                             ->with('success', 'Media & Press Added Successfully');

        } catch (\Exception $ex) {
            return redirect()->back()->with('error', 'Error: '.$ex->getMessage());
        }
    }

    public function edit($id)
    {
        $record = MediaPressRelease::findOrFail($id);
        return view('admin.media-press.edit-media-press')->with([
            'record'=>$record
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'title'   => 'required|max:255',
            'content' => 'nullable',
            'image'   => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'status'  => 'required'
        ]);

        try {
            $record = MediaPressRelease::findOrFail($id);
            $data = $request->only('title','content','status');

            if ($request->hasFile('image')) {
                if ($record->image && Storage::disk('public')->exists($record->image)) {
                    Storage::disk('public')->delete($record->image);
                }
                $data['image'] = $request->file('image')->store('media_press', 'public');
            }

            $record->update($data);

            return redirect()->route('admin.manage-media-press.index')
                             ->with('success', 'Media & Press Updated Successfully');

        } catch (\Exception $ex) {
            return redirect()->back()->with('error', 'Error: '.$ex->getMessage());
        }
    }

    public function destroy($id)
    {
        $record = MediaPressRelease::findOrFail($id);

        if ($record->image && Storage::disk('public')->exists($record->image)) {
            Storage::disk('public')->delete($record->image);
        }

        $record->delete();

        return redirect()->back()->with('success', 'Deleted Successfully');
    }
}
