<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\ContactReason;
use App\ContactReasonUserType;

class ContactReasonController extends Controller
{
    public function index()
    {
        $reasons = ContactReason::with('userTypes')
        ->whereNull('deleted_at')   // exclude soft deleted
        ->latest()
        ->paginate(10);
        return view('admin.contact-reason.index', compact('reasons'));
    }

    public function create()
    {
        return view('admin.contact-reason.create');
    }

   public function store(Request $request)
{
    $request->validate([
        'reason' => 'required|string|max:255',
        'user_type' => 'required|array|min:1'
    ]);

    $reason = ContactReason::create(['reason' => $request->reason]);

    foreach($request->user_type as $type){
        ContactReasonUserType::create([
            'contact_reason_id' => $reason->id,
            'user_type' => $type
        ]);
    }

    return redirect()->route('admin.contact-reason.index')
            ->with('success','Reason added successfully!');
}


    public function edit($id)
    {
        $reason = ContactReason::with('userTypes')->findOrFail($id);
        return view('admin.contact-reason.edit', compact('reason'));
    }

   public function update(Request $request, $id)
{
    $request->validate([
        'reason' => 'required|string|max:255',
        'user_type' => 'required|array|min:1'
    ]);

    $reason = ContactReason::findOrFail($id);
    $reason->update(['reason' => $request->reason]);

    // Remove old values
    $reason->userTypes()->delete();

    foreach($request->user_type as $type){
        ContactReasonUserType::create([
            'contact_reason_id' => $reason->id,
            'user_type' => $type
        ]);
    }

    return redirect()->route('admin.contact-reason.index')
            ->with('success','Reason updated successfully!');
}


    public function destroy($id)
    {
        $reason = ContactReason::findOrFail($id);
        $reason->userTypes()->delete();
        $reason->delete();

        return back()->with('success','Reason deleted!');
    }
    
    public function changeStatus($id)
{
    try {
        $reason = ContactReason::findOrFail($id);

        // Toggle status
        $reason->status = ($reason->status == 'active') ? 'inactive' : 'active';
        $reason->save();

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully!'
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
            'message' => 'Something went wrong!',
            'error'   => $ex->getMessage()
        ], 500);
    }
}

    
}
