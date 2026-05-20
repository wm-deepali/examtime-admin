<?php

namespace App\Http\Controllers\Admin;

use App\CompetitiveCommission;
use App\Http\Controllers\Controller;
use App\Question;
use App\Test;
use App\TestDetail;
use App\TestLevel;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSeries;
use App\TestSeriesDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TestLevelController extends Controller
{
    public function index(Request $request)
    {
        
        if($request->type == 'academics') {
            $testlevels = TestLevel::latest()->where('exam_type','board_wise')->paginate(10);
            $filter_type = $request->type;
        } elseif($request->type == 'university') {
            $testlevels = TestLevel::latest()->where('exam_type','course_wise')->paginate(10);
            $filter_type = $request->type;
        } elseif($request->type == 'competitive'){
            $testlevels = TestLevel::latest()->where('exam_type','category_wise')->paginate(10);
            $filter_type = $request->type;
        }else {
            return redirect(route('admin.manage-test-level.index','type=academics'));
        }
        if($request->ajax()) {
            return view('admin.test-level.ajax.manage-test-level')->with([
                'testlevels' => $testlevels,
                'filter_type' => $filter_type,
            ]);
        } else {
            return view('admin.test-level.manage-test-level')->with([
                'testlevels' => $testlevels,
                'filter_type' => $filter_type,
            ]);
        }
    }

    public function create(Request $request)
    {
        try{
            $filter_type = $request->type;
            $competitive_commissions = CompetitiveCommission::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.test-level.ajax.add-test-level')->with([
                    'filter_type' => $filter_type,
                    'competitive_commissions' => $competitive_commissions,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'msgCode' => '400',
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'exam_type' => 'required',
            'name'=>'required|max:255',
            'status'=>'required',
        ]);
        if($validator->passes()) {
            try {
                TestLevel::create([
                    'exam_type' => $request->exam_type,
                    'name' => $request->name,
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

    public function edit($id)
    {
        try{
            $test_level = TestLevel::findOrFail($id);
            return response()->json([
                "success"=>True,
                "html" => view('admin.test-level.ajax.edit-test-level')->with([
                    'test_level' => $test_level,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success"=>False,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'name'=>'required|max:255',
            'status'=>'required',
        ]);
        if($validator->passes()) {
            try {
                $test_level = TestLevel::findOrFail($id);
                $test_level->update([
                    'name' => $request->name,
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

    public function destroy($id)
    {
        DB::beginTransaction();
        try{
            $test_level = TestLevel::findOrFail($id);
            $question_ids = Question::where('test_level_id',$test_level->id)->pluck('id')->toArray();
            $test_ids = TestDetail::whereIn('question_id',$question_ids)->pluck('test_id')->toArray();
            $test_package_ids = TestPackageDetail::whereIn('test_id',$test_ids)->pluck('test_package_id')->toArray();
            TestPackage::whereIn('id',$test_package_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_series_ids = TestSeriesDetail::whereIn('test_id',$test_ids)->pluck('test_series_id')->toArray();
            TestSeries::whereIn('id',$test_series_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Test::whereIn('id',$test_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Question::where('test_level_id',$test_level->id)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_level->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $test_level->name
            ]);
        } catch(\Exception $ex){
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
