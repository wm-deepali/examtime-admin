<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\TeacherOnCallReview;
use Illuminate\Http\Request;

class TeacherOnCallReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $teacher_on_call_reviews = TeacherOnCallReview::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.teacher-on-call-review.ajax.manage-teacher-on-call-reviews')->with([
                'teacher_on_call_reviews' => $teacher_on_call_reviews,
            ]);
        } else {
            return view('admin.teacher-on-call-review.manage-teacher-on-call-reviews')->with([
                'teacher_on_call_reviews' => $teacher_on_call_reviews,
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    
    public function create()
    {
        //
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
        //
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

    public function approveTeacherOnCallReview($id)
    {
        try {
            $teacher_on_call_review = TeacherOnCallReview::findOrFail($id);
            $teacher_on_call_review->update([
                'is_approved' => 'yes'
            ]);
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
            ]);
        }
    }
}
