<?php

namespace App\Http\Controllers\teacher;

use App\Http\Controllers\Controller;
use App\Student;
use App\StudentTest;
use App\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResultController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $student_tests = StudentTest::has('student')->latest()->where('teacher_id',$teacher->id)->where('result_status','generated')->paginate(10);
            if($request->ajax()) {
                return view('teacher.result.ajax.manage-result')->with([
                    'student_tests' => $student_tests
                ]);
            } else {
                return view('teacher.result.index')->with([
                    'student_tests' => $student_tests
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            $student_test = StudentTest::with(['test' => function ($query) {
                            $query->withTrashed();
                        }])->findOrFail($id);
            $student = Student::findOrFail($student_test->student_id);
            return view('teacher.result.show')->with([
                'student_test' => $student_test,
                'student' => $student,
            ]);
        } catch (\Exception $ex) {

        }
        
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
