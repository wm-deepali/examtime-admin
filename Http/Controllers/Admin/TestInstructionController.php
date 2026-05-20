<?php

namespace App\Http\Controllers\Admin;

use App\CompetitiveCommission;
use App\Http\Controllers\Controller;
use App\Test;
use App\TestInstruction;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSeries;
use App\TestSeriesDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TestInstructionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $filter_type = 'academics';
        if($request->type == 'academics') {
            $test_instructions = TestInstruction::where('exam_type','board_wise')->get();
            $filter_type = $request->type;
        } elseif($request->type == 'university') {
            $test_instructions = TestInstruction::where('exam_type','course_wise')->get();
            $filter_type = $request->type;
        } elseif($request->type == 'competitive'){
            $test_instructions = TestInstruction::where('exam_type','category_wise')->get();
            $filter_type = $request->type;
        }else {
            return redirect(route('admin.manage-test-instruction.index','type=academics'));
        }
        return view('admin.test-instruction.manage-test-instruction')->with([
            'test_instructions' => $test_instructions,
            'filter_type' => $filter_type,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $filter_type = 'academics';
        if($request->type == 'university') {
            $filter_type = $request->type;
        } elseif($request->type == 'competitive') {
            $filter_type = $request->type;
        } else {
            return redirect(route('admin.manage-test-instruction.index','type=academics'));
        }
        $competitive_commissions = CompetitiveCommission::all();
        return view('admin.test-instruction.add-test-instruction')->with([
            'filter_type' => $filter_type,
            'competitive_commissions' => $competitive_commissions,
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
        $validator = Validator::make($requestData, [
            'exam_type' => 'required',
            'competitive_commission' => 'required_if:exam_type,category_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'name' => 'required|max:255',
            'instruction' => 'required',
            'status' => 'required',
        ]);
        if($validator->passes()) {
            try {
                TestInstruction::create([
                    'exam_type' => $request->exam_type,
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'name' => $request->name,
                    'instruction' => $request->instruction,
                    'status' => $request->status,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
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
        try {
            $test_instruction = TestInstruction::findOrFail($id);
            return view('admin.test-instruction.edit-test-instruction')->with('test_instruction',$test_instruction);
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-test-instruction.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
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
        $request->validate([
            'name'=>'required|max:255',
            'instruction'=>'required',
            'status'=>'required',
        ]);
        try {
            $test_instruction = TestInstruction::findOrFail($id);
            if($test_instruction->exam_type == 'board_wise') {
                $exam_type = 'academics';
            }
            if($test_instruction->exam_type == 'course_wise') {
                $exam_type = 'university';
            }
            if($test_instruction->exam_type == 'category_wise') {
                $exam_type = 'competitive';
            }
            $test_instruction->update([
                'name'=>$request->name,
                'instruction'=>$request->instruction,
                'status'=>$request->status,
            ]);
            return redirect(route('admin.manage-test-instruction.index','type='.$exam_type))->with('success','Update Successfull');
        } catch(\Exception $ex){
            return redirect(route('admin.manage-test-instruction.index','type='.$exam_type))->with('error','Error Encountered '.$ex->getMessage());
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
        DB::beginTransaction();
        try {
            $test_instruction = TestInstruction::findOrFail($id);
            if($test_instruction->exam_type == 'board_wise') {
                $exam_type = 'academics';
            }
            if($test_instruction->exam_type == 'course_wise') {
                $exam_type = 'university';
            }
            if($test_instruction->exam_type == 'category_wise') {
                $exam_type = 'competitive';
            }
            $test_ids = Test::where('test_instruction_id',$test_instruction->id)->pluck('id')->toArray();
            $testpackage_ids = TestPackageDetail::whereIn('test_id',$test_ids)->pluck('testpackage_id')->toArray();
            TestPackage::whereIn('id',$testpackage_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_series_ids = TestSeriesDetail::whereIn('test_id',$test_ids)->pluck('test_series_id')->toArray();
            TestSeries::whereIn('id',$test_series_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Test::where('test_instruction_id',$test_instruction->id)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_instruction->delete();
            DB::commit();
            return redirect(route('admin.manage-test-instruction.index','type='.$exam_type))->with('success','Delete Successfull');
        } catch(\Exception $ex) {
            DB::rollback();
            return redirect(route('admin.manage-test-instruction.index','type='.$exam_type))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
