<?php

namespace App\Http\Controllers\Admin;

use App\CompetitiveCommission;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\Test;
use App\TestDetail;
use App\TestLevel;
use Intervention\Image\Facades\Image;
use App\TestSectionDetail;
use App\TestSeries;
use App\TestSeriesCategory;
use App\TestSeriesDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TestSeriesController extends Controller
{
    public function index(Request $request)
    {
        $test_series = TestSeries::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.test-series.ajax.manage-test-series')->with([
                'test_series' => $test_series,
            ]);
        } else {
            return view('admin.test-series.manage-test-series')->with([
                'test_series' => $test_series,
            ]); 
        }
    } 

    public function create()
    {
        $test_levels = TestLevel::where('exam_type','category_wise')->get();
        $competitive_commissions = CompetitiveCommission::all();
        return view('admin.test-series.add-test-series')->with([
            'test_levels' => $test_levels,
            'competitive_commissions' => $competitive_commissions,
        ]);
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'competitive_commission' => 'required',
            'exam_category' => 'required',
            // 'test_series_category' => 'required',
            'name' => 'required',
            'slug' => 'required|unique:test_series',
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gte:0',
            'validity' => 'required|gt:0',
            'show_as_popular' => 'required',
            'total_number_of_tests'=>'required|gt:0|same:sum_of_tests',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif,webp,png'],
            // 'vide' => 'nullable',
            'description' => 'required',
            'sum_of_tests' => 'required',
            'display_student_count' => 'nullable|integer|min:0',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $data=array(
                    'language' => $request->language,
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'test_series_category_id' => $request->test_series_category,
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'test_type' => 'paid',
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_price' => $request->cost_after_discount,
                    'validity' => $request->validity,
                    'show_as_popular' => $request->show_as_popular,
                    'total_number_of_tests' => $request->total_number_of_tests,
                    'number_of_attempt_allowed' => $request->number_of_attempt_allowed,
                    'reshuffle_allowed' => $request->reshuffle_allowed,
                    'status' => $request->status,
                    'description' => $request->description,
                    'display_student_count' => $request->display_student_count,
                    'video' => $request->video,
                );
                if($request->hasFile('image')) {
                    $data['image'] = $this->convertToWebp($request->image); //$request->image->store('test-series');
                }
                $test_series = TestSeries::create($data);
                $test_level_types = json_decode($request->test_level_types);
                $test_series->update([
                    'test_series_code' => 'PCK'.$test_series->id,
                    'data_details' => $test_level_types,
                ]);

                foreach($test_level_types as $test_level_type) {
                    $test_level_id = $test_level_type->test_level_id;
                    $number_of_test = $test_level_type->number_of_test;
                    $test_level_test_generated_by = $test_level_type->test_level_test_generated_by;
                    $tests = $test_level_type->tests;
                    if(count($tests) == $number_of_test) {
                        for($i=0;$i<count($tests);$i++) {
                            $test = Test::where('id',$tests[$i])->where('disabled','no')->firstOrFail();
                            if($test_level_id == 'previous_year') {
                                TestSeriesDetail::create([
                                    'test_series_id' => $test_series->id,
                                    'test_level_id' => $test->test_level_id,
                                    'test_id' => $test->id,
                                    'is_previous' => 'yes',
                                ]);
                            } else {
                                TestSeriesDetail::create([
                                    'test_series_id' => $test_series->id,
                                    'test_level_type' => $test_level_id,
                                    'test_level_id' => $test->test_level_id,
                                    'test_id' => $test->id,
                                    'is_previous' => 'no',
                                ]);
                            }
                        }
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'msgText'=>'Selected Test Not Equal to number of tests',
                        ]);
                    }
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function show($id)
    {
        try {
            $test_series = TestSeries::findOrFail($id);
            $test_series_details = TestSeriesDetail::where('test_series_id',$id)->get();
            $data_details = json_decode($test_series->data_details,true);
            return view('admin.test-series.view-test-series')->with([
                'test_series' => $test_series,
                'test_series_details' => $test_series_details,
                'data_details' => $data_details,
            ]);
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-test-series.index'))->with('error',$ex->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $test_series = TestSeries::findOrFail($id);
            $competitive_commissions = CompetitiveCommission::all();
            $exam_categories = ExamCategory::whereNull('parent_id')->where('competitive_commission_id',$test_series->competitive_commission_id)->get();
            $test_series_categories = TestSeriesCategory::where('exam_category_id',$test_series->exam_category->id)->get();
            $test_levels = TestLevel::where('exam_type','category_wise')->get();
            $data_details = json_decode($test_series->data_details,true);
            return view('admin.test-series.edit-test-series')->with([
                'test_series' => $test_series,
                'competitive_commissions' => $competitive_commissions,
                'exam_categories' => $exam_categories,
                'test_series_categories' => $test_series_categories,
                'test_levels' => $test_levels,
                'data_details' => $data_details,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'competitive_commission' => 'required',
            'exam_category' => 'required',
           // 'test_series_category' => 'required',
            'name' => 'required',
            'slug' => ['required',Rule::unique('test_series')->ignore($id),'max:250'],
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gte:0',
            'validity' => 'required|gt:0',
            'show_as_popular' => 'required',
            'total_number_of_tests' => 'required|gt:0|same:sum_of_tests',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif,webp,png'],
            'video' => 'nullable',
            'description' => 'required',
            'sum_of_tests' => 'required',
            'display_student_count' => 'nullable|integer|min:0',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $test_series = TestSeries::findOrFail($id);
                $data=array(
                    'language' => $request->language,
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'test_series_category_id' => $request->test_series_category,
                    'name' => $request->name,
                    'slug' => $request->slug,
                    'test_type' => $request->test_type,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_price' => $request->cost_after_discount,
                    'validity' => $request->validity,
                    'show_as_popular' => $request->show_as_popular,
                    'total_number_of_tests' => $request->total_number_of_tests,
                    'number_of_attempt_allowed' => $request->number_of_attempt_allowed,
                    'reshuffle_allowed' => $request->reshuffle_allowed,
                    'video' => $request->video,
                    'status' => $request->status,
                    'description' => $request->description,
                    'display_student_count' => $request->display_student_count,
                    'disabled' => 'no',
                );
                if($request->hasFile('image')) {
                    $data['image'] = $this->convertToWebp($request->image);//$request->image->store('test-series');
                    if(isset($test_series->image) && Storage::exists($test_series->image)) {
                        Storage::delete($test_series->image);
                    }
                }
                $test_series->update($data);
                $test_level_types = json_decode($request->test_level_types);
                $test_series->update([
                    'data_details' => $test_level_types,
                ]);
                TestSeriesDetail::where('test_series_id',$test_series->id)->delete();
                foreach($test_level_types as $test_level_type) {
                    $test_level_id = $test_level_type->test_level_id;
                    $number_of_test = $test_level_type->number_of_test;
                    $test_level_test_generated_by = $test_level_type->test_level_test_generated_by;
                    $tests = $test_level_type->tests;
                    if(count($tests) == $number_of_test) {
                        for($i=0;$i<count($tests);$i++) {
                            $test = Test::where('id',$tests[$i])->where('disabled','no')->firstOrFail();
                            if($test_level_id == 'previous_year') {
                                TestSeriesDetail::create([
                                    'test_series_id' => $test_series->id,
                                    'test_level_id' => $test->test_level_id,
                                    'test_id' => $test->id,
                                    'is_previous' => 'yes',
                                ]);
                            } else {
                                TestSeriesDetail::create([
                                    'test_series_id' => $test_series->id,
                                    'test_level_type' => $test_level_id,
                                    'test_level_id' => $test->test_level_id,
                                    'test_id' => $test->id,
                                    'is_previous' => 'no',
                                ]);
                            }
                        }
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'msgText'=>'Selected Test Not Equal to number of tests',
                        ]);
                    }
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
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $test_series = TestSeries::findOrFail($id);
            $test_series->delete();
            TestSeriesDetail::where('test_series_id',$test_series->id)->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $test_series->name,
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'msgCode' => '400',
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchtestbyexamcategorylevelandyearcustom(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_language' => 'required',
            'exam_category' => 'required',
            'test_level' => 'nullable',
            'year' => 'nullable',
            'tests' => 'nullable',
        ]);
        if($validator->passes()){
            try {
                $exam_category= ExamCategory::findOrFail($request->exam_category);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $tests=Test::where('testlanguage',$request->test_language)
                ->whereIn('exam_category_id',$allchildcategories)
                ->when($request->test_level,function($query,$testlevel){
                    $query->where('test_level_id',$testlevel);
                })->when($request->year,function($query,$year){
                    $query->where('year',$year);
                })->when($request->tests,function($query,$tests){
                    $query->whereNotIn('id',$tests);
                })->where('exam_type','category_wise')
                ->where('disabled','no')
                ->get();
                return response()->json([
                    'success' => true,
                    'html' => view('admin.ajax.test-options')->with([
                        'tests' => $tests
                    ])->render(),
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode'=>'401',
                'msgText'=>$validator->errors()->all(),
            ]);
        }
    }

    public function fetchalltestbylanguagecustom(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_language' => 'required',
            'exam_category' => 'required',
        ]);
        if($validator->passes()){
            try {
                $exam_category= ExamCategory::findOrFail($request->exam_category);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $tests=Test::where('testlanguage',$request->test_language)
                ->whereIn('exam_category_id',$allchildcategories)
                ->where('exam_type','category_wise')
                ->where('disabled','no')
                ->get();
                $years = array_filter(array_unique($tests->pluck('year')->toArray()));
                $test_levels = TestLevel::all();
                return response()->json([
                    'success' => true,
                    'html' => view('admin.ajax.test-series-custom-test')->with([
                        'tests' => $tests,
                        'years' => $years,
                        'test_levels' => $test_levels,
                    ])->render(),
                ]);
            } catch(\Exception $ex) {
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

    public function fetchtestseriesrandomdiv(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_language' => 'required',
            'exam_category' => 'required',
        ]);
        if($validator->passes()){
            try {
                $exam_category= ExamCategory::findOrFail($request->exam_category);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $tests=Test::where('testlanguage',$request->test_language)
                ->whereIn('exam_category_id',$allchildcategories)
                ->where('exam_type','category_wise')
                ->where('disabled','no')
                ->get();
                $years = array_filter(array_unique($tests->pluck('year')->toArray()));
                $test_levels = TestLevel::all();
                return response()->json([
                    'success' => true,
                    'html' => view('admin.ajax.test-series-random-test')->with([
                        'tests' => $tests,
                        'years' => $years,
                        'test_levels' => $test_levels,
                    ])->render(),
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors'=> $validator->errors(),
            ]);
        }
    }

    public function fetchtestbyexamcategorylevelandyearrandom(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_language' => 'required',
            'exam_category' => 'required',
            'year' => 'nullable',
        ]);
        if($validator->passes()) {
            try {
                $exam_category= ExamCategory::findOrFail($request->exam_category);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $tests=Test::where('language',$request->test_language)
                ->whereIn('exam_category_id',$allchildcategories)
                ->when($request->year,function($query,$year){
                    $query->where('year',$year);
                })->where('exam_type','category_wise')
                ->where('disabled','no')
                ->get();
                $test_levels = TestLevel::all();
                return response()->json([
                    'success' => true,
                    'html' => view('admin.ajax.test-level-options-random')->with([
                        'tests' => $tests,
                        'test_levels' => $test_levels,
                    ])->render(),
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode'=>'401',
                'msgText'=>$validator->errors()->all(),
            ]);
        }
    }

    public function fetchtestseriescategorybyexamcategory($id)
    {
        try {
            $exam_category = ExamCategory::findOrFail($id);
             $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
            $test_series_categories = TestSeriesCategory::whereIn('exam_category_id',$allchildcategories)->get();
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.test-series-category-option')->with([
                    'test_series_categories' => $test_series_categories,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'msgCode' => '400',
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    
    
    
    public function generateTestSeriesTestsBySelectionsDefault(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'test_series_id' => 'required',
            'language' => 'required',
            'exam_category' => 'required',
            // 'test_series_category' => 'required',
            'number_of_test' => 'required|gt:0',
            'test_level_test_generated_by' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $exam_category= ExamCategory::findOrFail($request->exam_category);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $previous_year_selected_tests = [];
                $previous_year_not_selected_tests = [];
                $preTestId = TestSeriesDetail::where('test_series_id', $request->test_series_id)->where('test_level_type', $request->test_level_id)->pluck('test_id')->toArray();
                
                         
                                        
                                            $tests = Test::where('language', $request->language)
                                                    ->where('exam_type', 'category_wise')
                                                    ->whereIn('exam_category_id', $allchildcategories)
                                                    ->where('test_type', $request->test_level_id)
                                                    ->where('disabled', 'no');
                                        
                                        
                                        if (!empty($preTestId)) {
                                            $tests->whereNotIn('id', $preTestId);
                                        }
                                        $test1 = $tests->get();
                                        
                                        if($request->test_level_id == "current_affairs"){
                                            $test1 = Test::where('language', $request->language)
                                                    // ->where('exam_type', 'category_wise')
                                                    // ->whereIn('exam_category_id', $allchildcategories)
                                                    ->where('test_type', 'current_affairs')
                                                    ->where('disabled', 'no')->inRandomOrder()->get();
                                        }
                                        
                                       

                       
                  
                return response()->json([
                    'success' => true,
                    'test1' => $test1,
                    'html' => view('admin.ajax.test-series-test-options')->with([
                        'tests' => $test1,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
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
    
    public function generateTestSeriesTestsBySelections(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_category' => 'required',
            // 'test_series_category' => 'required',
            'number_of_test' => 'required|gt:0',
            'test_level_test_generated_by' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $exam_category= ExamCategory::findOrFail($request->exam_category);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $previous_year_selected_tests = [];
                $previous_year_not_selected_tests = [];
                
                         $tests = Test::where('language', $request->language)
                                                    ->where('exam_type', 'category_wise')
                                                    ->whereIn('exam_category_id', $allchildcategories)
                                                    ->where('test_type', $request->test_level_id)
                                                    ->where('disabled', 'no');
                                        
                                        if ($request->test_level_test_generated_by == 'manual') {
                                            $test1 = $tests->get();
                                        } else {
                                            $previousYearTests = collect(); // Initialize an empty collection for previous year tests
                                            $remainingTests = collect(); // Initialize an empty collection for normal year tests
                                            $easyTests = collect(); // Initialize an empty collection for easy tests
                                            $moderateTests = collect(); // Initialize an empty collection for moderate tests
                                            $difficultTests = collect(); // Initialize an empty collection for moderate tests
                                        
                                            // Get the required number of tests with 'previous_year' paper_type
                                            if ($request->number_of_test_pyq > 0) {
                                                $previousYearTestsQuery = clone $tests;
                                                if (isset($request->previous_year)) {
                                                    $previousYears = explode(',', $request->previous_year);
                                                    $previousYearTestsQuery->where(function($query) use ($previousYears) {
                                                        foreach ($previousYears as $year) {
                                                            $query->orWhere('year', 'LIKE', '%' . trim($year) . '%');
                                                        }
                                                    });
                                                }
                                                $previousYearTests = $previousYearTestsQuery->where('paper_type', 'previous_year')
                                                                                            ->inRandomOrder()
                                                                                            ->limit($request->number_of_test_pyq)
                                                                                            ->get();
                                            }
                                        
                                            // Calculate the remaining number of tests needed
                                            $remainingTestsCount = $request->number_of_test - $previousYearTests->count();
                                        
                                            // Get the remaining tests with 'normal_year' paper_type
                                            if ($remainingTestsCount > 0) {
                                                $remainingTestsQuery = clone $tests;
                                                $remainingTests = $remainingTestsQuery->where('paper_type', 'normal')
                                                                                      ->inRandomOrder()
                                                                                      ->limit($remainingTestsCount)
                                                                                      ->get();
                                            }
                                         
                                            // Get the required number of easy tests
                                            if ($request->number_of_test_easy > 0) {
                                                $easyTestsQuery = clone $tests;
                                                $easyTests = $easyTestsQuery->where('test_level_id', 4) // Assuming test_type=4 for easy tests
                                                                            ->inRandomOrder()
                                                                            ->limit($request->number_of_test_easy)
                                                                            ->get();
                                            }
                                        
                                            // Get the required number of moderate tests
                                            if ($request->number_of_test_moderate > 0) {
                                                $moderateTestsQuery = clone $tests;
                                                $moderateTests = $moderateTestsQuery->where('test_level_id', 5) // Assuming test_type=5 for moderate tests
                                                                                    ->inRandomOrder()
                                                                                    ->limit($request->number_of_test_moderate)
                                                                                    ->get();
                                            }
                                             if ($request->number_of_test_difficult > 0) {
                                                $difficultTestsQuery = clone $tests;
                                                $difficultTests = $difficultTestsQuery->where('test_level_id', 6) // Assuming test_type=6 for difficult tests
                                                                                    ->inRandomOrder()
                                                                                    ->limit($request->number_of_test_difficult)
                                                                                    ->get();
                                            }
                                        
                                            // Merge all the collections
                                            $test1 = $remainingTests->merge($previousYearTests)
                                                                       ->merge($easyTests)
                                                                       ->merge($moderateTests)
                                                                       ->merge($difficultTests);
                                        }
                                        if($request->test_level_id == "current_affairs"){
                                            $test1 = Test::where('language', $request->language)
                                                    // ->where('exam_type', 'category_wise')
                                                    // ->whereIn('exam_category_id', $allchildcategories)
                                                    ->where('test_type', 'current_affairs')
                                                    ->where('disabled', 'no')->inRandomOrder()->get();
                                        }
                                        
                                       

                       
                    //   $test1 =  $tests->get();
                // if($request->test_level_test_generated_by == 'manual') {
                //     if($request->test_level_id == 'previous_year') {
                //         $tests = Test::where('language',$request->language)
                //         ->where('exam_type','category_wise')
                //         ->whereIn('exam_category_id',$allchildcategories)
                //         ->whereIn('paper_type',['previous_year','normal_and_previous_year'])
                //         ->where('disabled','no')
                //         ->get();
                //     } else {
                //         $tests = Test::where('language',$request->language)
                //         ->where('exam_type','category_wise')
                //         ->where('test_type',$request->test_level_id)
                //         ->whereIn('exam_category_id',$allchildcategories)
                //         ->whereIn('paper_type',['normal'])
                //         ->where('disabled','no')
                //         ->get();
                //     }
                // } else {
                //     if($request->test_level_id == 'previous_year') {
                //         $tests = Test::where('language',$request->language)
                //         ->where('exam_type','category_wise')
                //         ->whereIn('exam_category_id',$allchildcategories)
                //         ->whereIn('paper_type',['previous_year','normal_and_previous_year'])
                //         ->where('disabled','no')
                //         ->limit($request->number_of_test)
                //         ->inRandomOrder()
                //         ->get();
                //     } else {
                //         $tests = Test::where('language',$request->language)
                //         ->where('exam_type','category_wise')
                //         ->where('test_type',$request->test_level_id)
                //         ->whereIn('exam_category_id',$allchildcategories)
                //         ->whereIn('paper_type',['normal'])
                //         ->where('disabled','no')
                //         ->limit($request->number_of_test)
                //         ->inRandomOrder()
                //         ->get();
                //     }
                // }
                return response()->json([
                    'success' => true,
                    'test1' => $test1,
                    'html' => view('admin.ajax.test-series-test-options')->with([
                        'tests' => $test1,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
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

    public function fetchtestseriesdetail($id)
    {
        try{
            $test_series = TestSeries::findOrFail($id);
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.test-series-detail')->with([
                    'test_series' => $test_series,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchtestseriestestsdetail($id)
    {
        try{
            $test_series = TestSeries::findOrFail($id);
            $data_details = json_decode($test_series->data_details,true);
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.test-series-tests-detail')->with([
                    'test_series' => $test_series,
                    'data_details' => $data_details,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchtestseriestestsquestions($test_id)
    {
        try{
            $test = Test::findOrFail($test_id);
            $mcq_question_lists = TestDetail::where('test_id',$test->id)->whereHas('question',function(Builder $query){
                $query->where('question_type','multiple_choice');
            })->get();
            $mca_question_lists = TestDetail::where('test_id',$test->id)->whereHas('question',function(Builder $query){
                $query->where('question_type','multiple_answer');
            })->get();
            $digit_numeric_question_lists = TestDetail::where('test_id',$test->id)->whereHas('question',function(Builder $query){
                $query->where('question_type','digit_numeric');
            })->get();
            $reasoning_question_lists = TestDetail::where('test_id',$test->id)->whereHas('question',function(Builder $query){
                $query->where('question_type','reasoning_subjective');
            })->get();
            $passage_question_lists = TestDetail::where('test_id',$test->id)->whereHas('question',function(Builder $query){
                $query->where('question_type','passage');
            })->get();
            $true_false_question_lists = TestDetail::where('test_id',$test->id)->whereHas('question',function(Builder $query){
                $query->where('question_type','true_false');
            })->get();
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.test-series-test-questions')->with([
                    'test' => $test,
                    'mcq_question_lists' => $mcq_question_lists,
                    'mca_question_lists' => $mca_question_lists,
                    'digit_numeric_question_lists' => $digit_numeric_question_lists,
                    'reasoning_question_lists' => $reasoning_question_lists,
                    'passage_question_lists' => $passage_question_lists,
                    'true_false_question_lists' => $true_false_question_lists,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchtestseriestests($test_series_id,$test_level_id)
    {
        try{
            $test_series = TestSeries::findOrFail($test_series_id);
            if($test_level_id == 'previous_year') {
                $test_series_details = TestSeriesDetail::where('test_series_id',$test_series->id)->where('is_previous','yes')->get();
            } else {
                $testlevel = TestLevel::findOrFail($test_level_id);
                $test_series_details = TestSeriesDetail::where('test_series_id',$test_series->id)->where('test_level_id',$testlevel->id)->where('is_previous','no')->get();
            }
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.test-series-tests')->with([
                    'test_series' => $test_series,
                    'test_series_details' => $test_series_details,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchTestLevelWiseCountInTestSeries(Request $request)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'competitive_commission' => 'required',
            'exam_category' => 'required',
            // 'test_series_category' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $countData = array();
                $count = array();
                 $exam_category= ExamCategory::findOrFail($request->exam_category);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                
               
                // $tests = Test::where('language',$request->language)
                //         ->where('exam_type','category_wise')
                //         ->whereIn('exam_category_id',$allchildcategories)
                //         ->whereIn('paper_type',['normal_and_previous_year','previous_year'])
                //         ->where('disabled','no')
                //         ->get();
                // $countData['previous_year_count'] = array(
                //     'label' => 'Previous Year('.$tests->count().')',
                // ); 
                $testtypes = [
           'full_test'=>'Full Test',
            'subject_wise'=>'Subject Wise',
            'chapter_wise'=>'Chapter Wise',
            'topic_wise'=>'Topic Wise',
            // 'current_affairs'=>'Current Affairs',
        ];
                // $test_levels = TestLevel::where('exam_type','category_wise')->get();
                foreach($testtypes as $key=>$testtype) {
                    $tests = Test::where('language',$request->language)
                        ->where('exam_type','category_wise')
                        ->whereIn('exam_category_id',$allchildcategories)
                        ->where('test_type',$key)
                        ->whereIn('paper_type',['normal','normal_and_previous_year','previous_year'])
                        ->where('disabled','no')
                        ->get();
                        
                     $tests_pyq = Test::where('language',$request->language)
                        ->where('exam_type','category_wise')
                        ->whereIn('exam_category_id',$allchildcategories)
                        ->where('test_type',$key)
                        ->where('paper_type', 'previous_year')
                        ->where('disabled','no')
                        ->get();
                        $count[$key.'_max'] = $tests->count();
                        $count[$key.'_pyq_max'] = $tests_pyq->count();
                    $countData[$key.'_count'] = array(
                        'label' => $testtype.'('.$tests->count().')',
                    );
                    
                    $tests_normal = Test::where('language',$request->language)
                        ->where('exam_type','category_wise')
                        ->whereIn('exam_category_id',$allchildcategories)
                        ->where('test_type',$key)
                        ->where('paper_type', 'normal')
                        ->where('disabled','no')
                        ->get();
                        
                        $count[$key.'_max'] = $tests->count();
                       
                    $countData[$key.'_count'] = array(
                        'label' => $testtype.'('.$tests->count().')',
                    );
                    $pyqData[$key.'_count'] = array(
                        'label' => 'PYP'.'('.$tests_pyq->count().')',
                    );
                    $normalData[$key.'_count'] = array(
                        'label' => 'Normal'.'('.$tests_normal->count().')',
                    );
                    
                }
                $tests1 = Test::where('language',$request->language)
                        //->where('exam_type','category_wise')
                        // ->whereIn('exam_category_id',$allchildcategories)
                        ->whereIn('test_type',['current_affairs'])
                        ->where('disabled','no')
                        ->get();
                $countData['current_affairs_count'] = array(
                    'label' => 'Current Affairs('.$tests1->count().')',
                ); 
                 $count['current_affairs_max'] = $tests1->count();
                 $pyqData[$key.'_count'] = array();
                $normalData[$key.'_count'] = array();
                return response()->json([
                    'success' => true,
                    'count' => $count,
                    'count_data' => $countData,
                    'pyq_data' => $pyqData,
                    'normal_data' => $normalData,
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }
    
    public function convertToWebp($file)
    {
        $directory = 'test-series';
        $quality = 70;
        // Create filename
        $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '.webp';

        // Convert & compress
        $webpImage = Image::make($file)->encode('webp', $quality);

        // Save the file
        Storage::disk('public')->put("$directory/$filename", $webpImage);

        // Return the stored path
        return "$directory/$filename";
    }
}