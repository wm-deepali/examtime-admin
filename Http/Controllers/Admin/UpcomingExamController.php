<?php

namespace App\Http\Controllers\Admin;

use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\State;
use App\UpcomingExam;
use App\UpcomingExamState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\CompetitiveCommission;
class UpcomingExamController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $upcoming_exams = UpcomingExam::latest()->get();
        return view('admin.upcoming-exam.manage-upcoming-exams')->with([
            'upcoming_exams' => $upcoming_exams,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $competitive_comission = CompetitiveCommission::all();
        $states = State::where('country_id',101)->get();
        return view('admin.upcoming-exam.add-upcoming-exam')->with([
            'exam_categories' => $exam_categories,
            'states' => $states,
            'competitive_comissions' => $competitive_comission,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $requestData = $request->all();
        $requestData['states'] = array_values(array_filter(json_decode($request->states)));
        $request->replace($requestData);
        $validator = Validator::make($request->all(), [
            'competitive_commission' => 'required',
            'exam_category' => 'required',
            'name' => 'required|max:250',
            // 'start_date' => 'required',
            // 'end_date' => 'required',
            // 'exam_date' => 'required',
            'detail' => 'required',
            'link_url' => 'required',
            'link_text' => 'required',
            'short_description' => 'required',
            'status' => 'required',
            'examination_level' => 'required',
            'states' => 'required_if:examination_level,state_level',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $data = array(
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'name'=>$request->name,
                    'start_date'=>$request->start_date,
                    'exam_date'=>$request->exam_date,
                     'all_time_open'=>$request->all_time_open == "yes" ? "yes" :"no",
                    'end_date'=>$request->end_date,
                    'detail'=>$request->detail,
                    'short_description'=>$request->short_description,
                    'link_url'=>$request->link_url,
                    'link_text'=>$request->link_text,
                    'status'=>$request->status,
                    'examination_level'=>$request->examination_level,
                );
                $upcoming_exam = UpcomingExam::create($data);
                $states = $request->states;
                if(isset($states) && count($states)>0) {
                    $upcoming_exam->states()->sync($states);
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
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
        $upcoming_exam = UpcomingExam::findOrFail($id);
        $exam_categories = ExamCategory::where('competitive_commission_id',$upcoming_exam->competitive_commission_id)->whereNull('parent_id')->get();
        $states = State::where('country_id',101)->get();
        $upcoming_exam_states = UpcomingExamState::where('upcoming_exam_id',$upcoming_exam->id)->pluck('state_id')->toArray();
        
        $competitive_comission = CompetitiveCommission::all();
        
        return view('admin.upcoming-exam.edit-upcoming-exam')->with([
            'exam_categories' => $exam_categories,
            'upcoming_exam' => $upcoming_exam,
            'states' => $states,
            'upcoming_exam_states' => $upcoming_exam_states,
            'competitive_comissions' => $competitive_comission,
        ]);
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
        $requestData = $request->all();
        $requestData['states'] = array_values(array_filter(json_decode($request->states)));
        $request->replace($requestData);
        $validator = Validator::make($request->all(), [
            'competitive_commission' => 'required',
            'exam_category' => 'required',
            'name' => 'required|max:250',
            // 'start_date' => 'required',
            // 'end_date' => 'required',
            // 'exam_date' => 'required',
            'detail' => 'required',
            'link_url' => 'required',
            'link_text' => 'required',
            'short_description' => 'required',
            'status' => 'required',
            'examination_level' => 'required',
            'states' => 'required_if:examination_level,state_level',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $upcoming_exam = UpcomingExam::findOrFail($id);
                $data = array(
                    'exam_category_id' => $request->exam_category,
                    'competitive_commission_id' => $request->competitive_commission,
                    'name'=>$request->name,
                    'start_date'=>$request->start_date,
                    'exam_date'=>$request->exam_date,
                    'end_date'=>$request->end_date,
                    'detail'=>$request->detail,
                    'link_url'=>$request->link_url,
                    'link_text'=>$request->link_text,
                    'all_time_open'=>$request->all_time_open == "yes" ? "yes" :"no",
                    'short_description'=>$request->short_description,
                    'status'=>$request->status,
                    'examination_level'=>$request->examination_level,
                );
                $upcoming_exam->update($data);
                $states = $request->states;
                if(isset($states) && count($states)>0) {
                    $upcoming_exam->states()->sync($states);
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $upcoming_exam = UpcomingExam::findOrFail($id);
            $upcoming_exam->delete();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
