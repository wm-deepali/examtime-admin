<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Events\TeacherLiveClassStatusUpdate;
use App\Http\Controllers\Controller;
use App\Http\Resources\TeacherResource;
use App\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TeacherOnCallController extends Controller
{
    public function fetchTeacherDetail()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return response()->json([
                'teacher' => new TeacherResource($teacher),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function updateTeacherLiveCallStatus(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'teacher_on_call_status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
                $teacher->update([
                    'teacher_on_call_status' => $request->teacher_on_call_status
                ]);
                broadcast(new TeacherLiveClassStatusUpdate($teacher))->toOthers();
                return response()->json([
                    'success' => true,
                ],200);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ],400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }
}