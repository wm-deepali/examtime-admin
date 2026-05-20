<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\TeacherFeedback;
use Auth;

class TeacherFeedbackController extends Controller
{
    public function index()
    {
        $teacher = Auth::guard('teacher')->user();
        $feedbacks = TeacherFeedback::where('teacher_id', $teacher->id)->latest()->paginate(10);

        return view('teacher.feedback.index', compact('feedbacks'));
    }

    public function show($id)
    {
        $fb = TeacherFeedback::where('id', $id)
            ->where('teacher_id', Auth::guard('teacher')->id())
            ->firstOrFail();

        return response()->json($fb);
    }

    public function edit($id)
    {
        return $this->show($id);
    }

    public function store(Request $request)
    {
        $request->validate([
            'rating'   => 'required|integer|min:1|max:5',
            'feedback' => 'required|string|max:1000',
        ]);

        TeacherFeedback::create([
            'teacher_id' => Auth::guard('teacher')->id(),
            'rating'     => $request->rating,
            'feedback'   => $request->feedback,
            'status'     => 'pending',
        ]);

        return response()->json(['success' => true,'message' => 'Feedback submitted successfully!']);
    }

  public function update(Request $request, $id)
{
    $request->validate([
        'rating'   => 'required|integer|min:1|max:5',
        'feedback' => 'required|string|max:1000',
    ]);

    $feedback = TeacherFeedback::where('id',$id)
        ->where('teacher_id', Auth::guard('teacher')->id())
        ->firstOrFail();

    $feedback->update([
        'rating'   => $request->rating,
        'feedback' => $request->feedback,
        'status'   => 'pending', // Reset to pending
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Feedback updated successfully and sent for approval again!',
    ]);
}


    public function destroy($id)
    {
        TeacherFeedback::where('id',$id)
            ->where('teacher_id', Auth::guard('teacher')->id())
            ->delete();

        return response()->json(['success'=>true,'message'=>'Feedback deleted successfully!']);
    }
}

