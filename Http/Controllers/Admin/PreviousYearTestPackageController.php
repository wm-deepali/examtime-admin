<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\Http\Controllers\Controller;
use App\PreviousYearTestPackage;
use App\PreviousYearTestPackageDetail;
use App\Test;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PreviousYearTestPackageController extends Controller
{
    public function index(Request $request)
    {
        if ($request->type == 'academics') {
            $filter_type = $request->type;
            $test_packages = PreviousYearTestPackage::latest()->where('exam_type', 'board_wise')->paginate(10);
        } elseif ($request->type == 'university') {
            $filter_type = $request->type;
            $test_packages = PreviousYearTestPackage::latest()->where('exam_type', 'course_wise')->paginate(10);
        } else {
            return redirect(route('admin.manage-previous-test-package.index', 'type=academics'));
        }
        if ($request->ajax()) {
            return view('admin.previous-year-test-package.ajax.manage-previous-year-test-package')->with([
                'filter_type' => $filter_type,
                'test_packages' => $test_packages,
            ]);
        } else {
            return view('admin.previous-year-test-package.manage-previous-year-test-package')->with([
                'filter_type' => $filter_type,
                'test_packages' => $test_packages,
            ]);
        }
    }

    public function create(Request $request)
    {
        $universities = University::all();
        $boards = Board::all();
        $filter_type = $request->type;
        return view('admin.previous-year-test-package.add-previous-year-test-package')->with([
            'universities' => $universities,
            'boards' => $boards,
            'filter_type' => $filter_type,
        ]);
    }

    public function store(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'name' => 'required',
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gte:0',
            'validity' => 'required|gte:0',
            'total_number_of_tests' => 'required|gt:0',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'show_as_featured' => 'required',
            'feature' => 'required',
            'image' => ['required', 'image', 'mimes:jpg,png,jpeg,gif', 'max:128', 'dimensions:max_width=600,max_height=600'],
            'video' => 'required',
            'previous_year' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $previous_years = array_values(array_filter(explode(',', $request->previous_year)));
                $language = $request->language;
                $exam_type = $request->exam_type;
                $university = $request->university;
                $course = $request->course;
                $semester = $request->semester;
                $board = $request->board;
                $grade = $request->grade;
                $data = array(
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_cost' => $request->cost_after_discount,
                    'validity' => $request->validity,
                    'total_number_of_tests' => $request->total_number_of_tests,
                    'number_of_attempt_allowed' => $request->number_of_attempt_allowed,
                    'reshuffle_allowed' => $request->reshuffle_allowed,
                    'show_as_featured' => $request->show_as_featured,
                    'feature' => $request->feature,
                    'video' => $request->video,
                    'previous_year' => $request->previous_year,
                    'status' => $request->status,
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('previous-year-test-packages');
                }
                $previous_year_test_package = PreviousYearTestPackage::create($data);
                $previous_year_test_package->update([
                    'test_package_code' => 'PCK' . $previous_year_test_package->id,
                ]);
                if ($exam_type == 'course_wise') {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("university_id", $university)
                        ->where("course_id", $course)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->where(function ($query) use ($request) {
                            $query->whereIn('previous_year', explode(',', $request->previous_year))
                                ->orWhere('previous_year', $request->previous_year);
                        })->get();
                } else {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("board_id", $board)
                        ->where("grade_id", $grade)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->where(function ($query) use ($request) {
                            $query->whereIn('previous_year', explode(',', $request->previous_year))
                                ->orWhere('previous_year', $request->previous_year);
                        })->get();
                }
                foreach ($prev_year_tests as $prev_year_test) {
                    PreviousYearTestPackageDetail::create([
                        'previous_year_test_package_id' => $previous_year_test_package->id,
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

    public function show($id)
    {
        try {
            $previous_year_test_package = PreviousYearTestPackage::findOrFail($id);
            return view('admin.previous-year-test-package.view-previous-year-test-package')->with([
                'previous_year_test_package' => $previous_year_test_package,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('manage-previous-test-package.index'))->with('error', 'Error Encountered :' . $ex->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $previous_year_test_package = PreviousYearTestPackage::findOrFail($id);
            if ($previous_year_test_package->exam_type == 'course_wise') {
                $prev_year_tests = Test::where('exam_type', $previous_year_test_package->exam_type)
                    ->where("university_id", $previous_year_test_package->university_id)
                    ->where("course_id", $previous_year_test_package->course_id)
                    ->where("semester_id", $previous_year_test_package->semester_id)
                    ->where('language', $previous_year_test_package->language)
                    ->where('disabled', 'no')
                    ->where('paper_type', 'previous_year')
                    ->where('is_current_version', 1)
                    ->pluck('previous_year')->toArray();
            } else {
                $prev_year_tests = Test::where('exam_type', $previous_year_test_package->exam_type)
                    ->where("board_id", $previous_year_test_package->board_id)
                    ->where("grade_id", $previous_year_test_package->grade_id)
                    ->where("semester_id", $previous_year_test_package->semester_id)
                    ->where('language', $previous_year_test_package->language)
                    ->where('disabled', 'no')
                    ->where('paper_type', 'previous_year')
                    ->where('is_current_version', 1)
                    ->pluck('previous_year')->toArray();
            }
            $all_prev_years = array();
            foreach ($prev_year_tests as $prev_year_test) {
                $all_prev_years = array_merge($all_prev_years, explode(',', $prev_year_test));
            }
            $all_prev_years = array_unique($all_prev_years);
            $filter_type = 'academics';
            if ($previous_year_test_package->exam_type == 'course_wise') {
                $filter_type = 'university';
            }
            return view('admin.previous-year-test-package.edit-previous-year-test-package')->with([
                'previous_year_test_package' => $previous_year_test_package,
                'all_prev_years' => $all_prev_years,
                'filter_type' => $filter_type,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('manage-previous-test-package.index'))->with('error', 'Error Encountered :' . $ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'name' => 'required',
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gte:0',
            'validity' => 'required|gte:0',
            'total_number_of_tests' => 'required|gt:0',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'show_as_featured' => 'required',
            'feature' => 'required',
            'image' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif', 'max:128', 'dimensions:max_width=600,max_height=600'],
            'video' => 'required',
            'previous_year' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $previous_year_test_package = PreviousYearTestPackage::findOrFail($id);
                $previous_years = array_values(array_filter(explode(',', $request->previous_year)));
                $language = $request->language;
                $exam_type = $request->exam_type;
                $university = $request->university;
                $course = $request->course;
                $semester = $request->semester;
                $board = $request->board;
                $grade = $request->grade;
                $data = array(
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_cost' => $request->cost_after_discount,
                    'validity' => $request->validity,
                    'total_number_of_tests' => $request->total_number_of_tests,
                    'number_of_attempt_allowed' => $request->number_of_attempt_allowed,
                    'reshuffle_allowed' => $request->reshuffle_allowed,
                    'show_as_featured' => $request->show_as_featured,
                    'feature' => $request->feature,
                    'video' => $request->video,
                    'previous_year' => $request->previous_year,
                    'status' => $request->status,
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('previous-year-test-packages');
                }
                $previous_year_test_package->update($data);
                if ($exam_type == 'course_wise') {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("university_id", $university)
                        ->where("course_id", $course)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->where(function ($query) use ($request) {
                            $query->whereIn('previous_year', explode(',', $request->previous_year))
                                ->orWhere('previous_year', $request->previous_year);
                        })->get();
                } else {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("board_id", $board)
                        ->where("grade_id", $grade)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->where(function ($query) use ($request) {
                            $query->whereIn('previous_year', explode(',', $request->previous_year))
                                ->orWhere('previous_year', $request->previous_year);
                        })->get();
                }
                PreviousYearTestPackageDetail::where('previous_year_test_package_id', $previous_year_test_package->id)->delete();
                foreach ($prev_year_tests as $prev_year_test) {
                    PreviousYearTestPackageDetail::create([
                        'previous_year_test_package_id' => $previous_year_test_package->id,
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

    public function fetchPreviousYearTestPackageYearsAndCountBySelections(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
        ]);
        if ($validator->passes()) {
            try {
                $language = $request->language;
                $exam_type = $request->exam_type;
                $university = $request->university;
                $course = $request->course;
                $semester = $request->semester;
                $board = $request->board;
                $grade = $request->grade;
                if ($exam_type == 'course_wise') {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("university_id", $university)
                        ->where("course_id", $course)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->pluck('previous_year')->toArray();
                } else {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("board_id", $board)
                        ->where("grade_id", $grade)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->pluck('previous_year')->toArray();
                }
                $all_prev_years = array();
                foreach ($prev_year_tests as $prev_year_test) {
                    $all_prev_years = array_merge($all_prev_years, explode(',', $prev_year_test));
                }
                $all_prev_years = array_unique($all_prev_years);
                return response()->json([
                    'success' => true,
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

    public function fetchPreviousYearTestPackageTotalTestCountBySelections(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'previous_year' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $previous_years = array_values(array_filter(Arr::sort(explode(',', $request->previous_year))));
                $language = $request->language;
                $exam_type = $request->exam_type;
                $university = $request->university;
                $course = $request->course;
                $semester = $request->semester;
                $board = $request->board;
                $grade = $request->grade;
                if ($exam_type == 'course_wise') {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("university_id", $university)
                        ->where("course_id", $course)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->where(function ($query) use ($previous_years) {
                            $query->whereIn('previous_year', $previous_years)
                                ->orWhere('previous_year', implode(',', $previous_years));
                        })->get();
                } else {
                    $prev_year_tests = Test::where('exam_type', $exam_type)
                        ->where("board_id", $board)
                        ->where("grade_id", $grade)
                        ->where("semester_id", $semester)
                        ->where('language', $language)
                        ->where('disabled', 'no')
                        ->where('paper_type', 'previous_year')
                        ->where('is_current_version', 1)
                        ->where(function ($query) use ($previous_years) {
                            $query->whereIn('previous_year', $previous_years)
                                ->orWhere('previous_year', implode(',', $previous_years));
                        })->get();
                }
                return response()->json([
                    'success' => true,
                    'total_number_of_tests' => $prev_year_tests->count(),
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

    public function fetchPreviousYearTestPackageDetail($id)
    {
        try {
            $testpackage = PreviousYearTestPackage::findOrFail($id);
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.previous-year-test-package-detail')->with([
                    'testpackage' => $testpackage,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchPreviousYearTestPackageTestsDetail($id)
    {
        try {
            $testpackage = PreviousYearTestPackage::findOrFail($id);
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.previous-year-test-package-tests-detail')->with([
                    'testpackage' => $testpackage,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
