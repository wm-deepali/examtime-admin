<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\CallbackRequest;
use App\Http\Controllers\Controller;
class RequestController extends Controller
{
    public function index()
    {
        $studentRequests = CallbackRequest::where('user_type', 'student')->latest()->get();
        $teacherRequests = CallbackRequest::where('user_type', 'teacher')->latest()->get();
        
        return view('admin.general.callback_requests', compact('studentRequests', 'teacherRequests'));
    }

    public function destroy($id)
    {
        $request = CallbackRequest::findOrFail($id);
        $request->delete();

        return redirect()->route('admin.requests.index')->with('success', 'Request deleted successfully');
    }
}
