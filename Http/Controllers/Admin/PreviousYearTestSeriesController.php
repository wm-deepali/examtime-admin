<?php

namespace App\Http\Controllers\Admin;

use App\CompetitiveCommission;
use App\Http\Controllers\Controller;
use App\ExamCategory;
use App\PreviousYearTestSeries;
use App\PreviousYearTestSeriesDetail;
use App\Test;
use App\TestSeriesCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PreviousYearTestSeriesController extends Controller
{
    public function index(Request $request)
    {
        $test_series = PreviousYearTestSeries::latest()->paginate(10);
        if ($request->ajax()) {
            return view('admin.previous-year-test-series.ajax.manage-previous-year-test-series')->with([
                'test_series' => $test_series,
            ]);
        } else {
            return view('admin.previous-year-test-series.manage-previous-year-test-series')->with([
                'test_series' => $test_series,
            ]);
        }
    }

    public function create()
    {
        $competitive_commissions = CompetitiveCommission::all();
        return view('admin.previous-year-test-series.add-previous-year-test-series')->with([
            'competitive_commissions' => $competitive_commissions,
        ]);
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'competitive_commission' => 'required',
            'exam_category' => 'required',
            'test_series_category' => 'required',
            'name' => 'required',
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gte:0',
            'validity' => 'required|gt:0',
            'show_as_popular' => 'required',
            'total_number_of_tests' => 'required',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'image' => ['required', 'image', 'mimes:jpg,png,jpeg', 'max:128', 'dimensions:max_width=600,max_height=600'],
            // 'video' => 'required',
            'description' => 'required',
            'previous_year' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $data = array(
                    'language' => $request->language,
                    'exam_type' => 'category_wise',
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'test_series_category_id' => $request->test_series_category,
                    'name' => $request->name,
                    'test_type' => $request->test_type,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_cost' => $request->cost_after_discount,
                    'validity' => $request->validity,
                    'show_as_featured' => $request->show_as_popular,
                    'total_number_of_tests' => $request->total_number_of_tests,
                    'number_of_attempt_allowed' => $request->number_of_attempt_allowed,
                    'reshuffle_allowed' => $request->reshuffle_allowed,
                    'status' => $request->status,
                    'description' => $request->description,
                    'video' => $request->video,
                    'previous_year' => $request->previous_year,
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('test-series');
                }
                $test_series = PreviousYearTestSeries::create($data);
                $test_series->update([
                    'test_series_code' => 'PCK' . $test_series->id,
                ]);
                $prev_year_tests = Test::where('exam_type', 'category_wise')
                    ->where("exam_category_id", $request->exam_category)
                    ->where('language', $request->language)
                    ->where('disabled', 'no')
                    ->where('paper_type', 'previous_year')
                    ->where('is_current_version', 1)
                    ->where(function ($query) use ($request) {
                        $query->whereIn('previous_year', explode(',', $request->previous_year))
                            ->orWhere('previous_year', $request->previous_year);
                    })->get();
                foreach ($prev_year_tests as $prev_year_test) {
                    PreviousYearTestSeriesDetail::create([
                        'previous_year_test_series_id' => $test_series->id,
                        'test_level_id' => $prev_year_test->test_level_id,
                        'test_id' => $prev_year_test->id,
                    ]);
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function show($id)
    {
        try {
            $previous_year_test_series = PreviousYearTestSeries::findOrFail($id);
            return view('admin.previous-year-test-series.view-previous-year-test-series')->with([
                'previous_year_test_series' => $previous_year_test_series,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-previous-test-series.index'))->with('error', 'Error Encountered :' . $ex->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $previous_year_test_series = PreviousYearTestSeries::findOrFail($id);
            $competitive_commissions = CompetitiveCommission::all();
            $exam_categories = ExamCategory::where('competitive_commission_id', $previous_year_test_series->competitive_commission_id)->whereNull('parent_id')->get();
            $test_series_categories = TestSeriesCategory::where('exam_category_id', $previous_year_test_series->exam_category_id)->get();
            $prev_year_tests = Test::where('exam_type', $previous_year_test_series->exam_type)
                ->where("exam_category_id", $previous_year_test_series->exam_category_id)
                ->where('language', $previous_year_test_series->language)
                ->where('disabled', 'no')
                ->where('paper_type', 'previous_year')
                ->where('is_current_version', 1)
                ->pluck('previous_year')->toArray();
            $all_prev_years = array();
            foreach ($prev_year_tests as $prev_year_test) {
                $all_prev_years = array_merge($all_prev_years, explode(',', $prev_year_test));
            }
            $all_prev_years = array_unique($all_prev_years);
            return view('admin.previous-year-test-series.edit-previous-year-test-series')->with([
                'competitive_commissions' => $competitive_commissions,
                'exam_categories' => $exam_categories,
                'previous_year_test_series' => $previous_year_test_series,
                'test_series_categories' => $test_series_categories,
                'all_prev_years' => $all_prev_years,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-previous-test-series.index'))->with('error', 'Error Encountered :' . $ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'exam_category' => 'required',
            'competitive_commission' => 'required',
            'test_series_category' => 'required',
            'name' => 'required',
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gte:0',
            'validity' => 'required|gt:0',
            'show_as_popular' => 'required',
            'total_number_of_tests' => 'required',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'image' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif', 'max:128', 'dimensions:max_width=600,max_height=600'],
            // 'video' => 'required',
            'description' => 'required',
            'previous_year' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $test_series = PreviousYearTestSeries::findOrFail($id);
                $data = array(
                    'language' => $request->language,
                    'exam_type' => 'category_wise',
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'test_series_category_id' => $request->test_series_category,
                    'name' => $request->name,
                    'test_type' => $request->test_type,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_cost' => $request->cost_after_discount,
                    'validity' => $request->validity,
                    'show_as_featured' => $request->show_as_popular,
                    'total_number_of_tests' => $request->total_number_of_tests,
                    'number_of_attempt_allowed' => $request->number_of_attempt_allowed,
                    'reshuffle_allowed' => $request->reshuffle_allowed,
                    'status' => $request->status,
                    'description' => $request->description,
                    'video' => $request->video,
                    'previous_year' => $request->previous_year,
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('test-series');
                    if (isset($test_series->image) && Storage::exists($test_series->image)) {
                        Storage::delete($test_series->image);
                    }
                }
                $test_series->update($data);
                $prev_year_tests = Test::where('exam_type', 'category_wise')
                    ->where("exam_category_id", $request->exam_category)
                    ->where('language', $request->language)
                    ->where('disabled', 'no')
                    ->where('paper_type', 'previous_year')
                    ->where('is_current_version', 1)
                    ->where(function ($query) use ($request) {
                        $query->whereIn('previous_year', explode(',', $request->previous_year))
                            ->orWhere('previous_year', $request->previous_year);
                    })->get();
                PreviousYearTestSeriesDetail::where('previous_year_test_series_id', $test_series->id)->delete();
                foreach ($prev_year_tests as $prev_year_test) {
                    PreviousYearTestSeriesDetail::create([
                        'previous_year_test_series_id' => $test_series->id,
                        'test_level_id' => $prev_year_test->test_level_id,
                        'test_id' => $prev_year_test->id,
                    ]);
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function fetchPreviousTestSeriesYearsBySelection(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_category' => 'required',
            'test_series_category' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $exam_type = 'category_wise';
                $prev_year_tests = Test::where('exam_type', $exam_type)
                    ->where('exam_category_id', $request->exam_category)
                    ->where('language', $request->language)
                    ->where('disabled', 'no')
                    ->whereIn('paper_type', ['previous_year', 'normal_and_previous_year'])
                    ->where('is_current_version', 1)
                    ->pluck('previous_year')->toArray();
                $all_prev_years = array();
                foreach ($prev_year_tests as $prev_year_test) {
                    $all_prev_years = array_merge($all_prev_years, explode(',', $prev_year_test));
                }
                $all_prev_years = array_unique($all_prev_years);
                return response()->json([
                    'success' => true,
                    'all_prev_years' => $all_prev_years,
                    'html' => view('admin.ajax.previous-year-options')->with([
                        'all_prev_years' => $all_prev_years
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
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

    public function fetchPreviousTestSeriesCountBySelection(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_category' => 'required',
            'test_series_category' => 'required',
            'previous_year' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $exam_type = 'category_wise';
                $exam_category = $request->exam_category;
                $requestYears = explode(',', $request->previous_year);
                // $prev_year_tests = Test::where('exam_type',$exam_type)
                //     ->where("exam_category_id",$exam_category)
                //     ->where('language',$request->language)
                //     ->where('disabled','no')
                //     ->whereIn('paper_type',['previous_year','normal_and_previous_year'])
                //     // ->where(function($query) use($request){
                //     //     $query->whereRaw('FIND_IN_SET(previous_year, ?)',[explode(',',$request->previous_year)]);
                //     //     // ->orWhere('previous_year',$request->previous_year);
                //     // })
                //     ->where(function ($query) use ($requestYears) {
                //             foreach ($requestYears as $year) {
                //                 $query->orWhereRaw("FIND_IN_SET(?, previous_year)", [$year]);
                //             }
                //         })
                //     ->get();
                $count = DB::table('tests')
                    ->where('exam_type', 'category_wise')
                    ->where('exam_category_id', $exam_category)
                    ->where('language', $request->language)
                    ->where('disabled', 'no')
                    ->whereIn('paper_type', ['previous_year', 'normal_and_previous_year'])
                    ->where('is_current_version', 1)
                    ->where(function ($query) use ($requestYears) {
                        $query->whereIn('previous_year', $requestYears);
                    })
                    ->whereNull('deleted_at')
                    ->count();
                return response()->json([
                    'success' => true,
                    'total_number_of_tests' => $count,
                ]);
            } catch (\Exception $ex) {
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

    public function fetchPreviousYearTestSeriesDetail($id)
    {
        try {
            $test_series = PreviousYearTestSeries::findOrFail($id);
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.previous-year-test-series-detail')->with([
                    'test_series' => $test_series,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchPreviousYearTestSeriesTestsDetail($id)
    {
        try {
            $test_series = PreviousYearTestSeries::findOrFail($id);
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.previous-year-test-series-tests-detail')->with([
                    'test_series' => $test_series,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $test_series = PreviousYearTestSeries::findOrFail($id);
            if (isset($test_series->image) && Storage::exists($test_series->image)) {
                Storage::delete($test_series->image);
            }
            $test_series->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $test_series->name,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
