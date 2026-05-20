<?php

namespace App\Http\Controllers\Api\Front;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeacherResource;
use App\Teacher;
use Illuminate\Http\Request;

class TeacherOnCallController extends Controller
{
    public function fetchTeacherList()
    {
        try {
            $teachers = Teacher::where('status','active')->get();
            return response()->json([
                'teachers' => TeacherResource::collection($teachers),
            ]);
        } catch (\Exception $ex) {

        }
    }
}
