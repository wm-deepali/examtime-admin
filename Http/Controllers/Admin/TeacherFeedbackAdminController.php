<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\TeacherFeedback;
use Illuminate\Http\Request;

class TeacherFeedbackAdminController extends Controller
{
    public function index()
    {
        $feedbacks = TeacherFeedback::with('teacher:id,first_name,last_name')
            ->latest()
            ->paginate(20);

        return view('admin.teacher-feedback.index', compact('feedbacks'));
    }

 public function show($id)
{
    $fb = TeacherFeedback::with('teacher:id,first_name,last_name')
        ->findOrFail($id);

    return response()->json([
        'id'         => $fb->id,
        'rating'     => $fb->rating,
        'feedback'   => $fb->feedback,
        'status'     => $fb->status,
        'created_at' => $fb->created_at,
        'teacher'    => [
            'first_name' => $fb->teacher->first_name ?? null,
            'last_name'  => $fb->teacher->last_name ?? null
        ]
    ]);
}


    public function changeStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,published,unpublished'
        ]);

        $feedback = TeacherFeedback::findOrFail($id);
        $feedback->status = $request->status;
        $feedback->save();

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully!'
        ]);
    }
}
