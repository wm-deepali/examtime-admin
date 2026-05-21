<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\Http\Controllers\Controller;
use App\Question;
use App\Subject;
use App\Test;
use App\TestDetail;
use App\TestLevel;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSectionDetail;
use App\University;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class TestPackageController extends Controller
{
    public function index(Request $request)
    {
        if ($request->type == 'academics') {
            $test_packages = TestPackage::latest()->where('exam_type', 'board_wise')->paginate(10);
            $filter_type = $request->type;
        } elseif ($request->type == 'university') {
            $test_packages = TestPackage::latest()->where('exam_type', 'course_wise')->paginate(10);
            $filter_type = $request->type;
        } else {
            return redirect(route('admin.manage-test-package.index', 'type=academics'));
        }
        if ($request->ajax()) {
            return view('admin.test-package.ajax.manage-test-packages')->with([
                'test_packages' => $test_packages,
                'filter_type' => $filter_type,
            ]);
        } else {
            return view('admin.test-package.manage-test-packages')->with([
                'test_packages' => $test_packages,
                'filter_type' => $filter_type,
            ]);
        }
    }

    public function create(Request $request)
    {
        $filter_type = $request->type;
        if ($filter_type == 'academics') {
            $test_levels = TestLevel::where('exam_type', 'board_wise')->get();
            $boards = Board::all();
            return view('admin.test-package.add-test-package')->with([
                'boards' => $boards,
                'test_levels' => $test_levels,
                'filter_type' => $filter_type,
            ]);
        } elseif ($filter_type == 'university') {
            $test_levels = TestLevel::where('exam_type', 'course_wise')->get();
            $universities = University::all();
            return view('admin.test-package.add-test-package')->with([
                'universities' => $universities,
                'test_levels' => $test_levels,
                'filter_type' => $filter_type,
            ]);
        } else {
            return redirect(route('admin.manage-test-package.index', 'type=academics'));
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'exam_type' => 'required',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'numeric|gte:0',
            'cost_after_discount' => 'numeric|gte:0',
            'validity' => 'required|gt:0',
            'total_number_of_tests' => 'required|gt:0|same:sum_of_tests',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'show_as_featured' => 'required',
            'image' => ['required', 'image', 'mimes:jpg,png,jpeg', 'max:128', 'dimensions:max_width=600,max_height=600'],
            'video' => 'nullable',
            'feature' => 'required',
            'sum_of_tests' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $data = array(
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    'test_type' => $request->test_type,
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
                    'status' => $request->status,
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('test-packages');
                }
                $test_package = TestPackage::create($data);
                $test_level_types = json_decode($request->test_level_types);
                $test_package->update([
                    'package_code' => 'PCK' . $test_package->id,
                    'data_details' => $test_level_types,
                ]);
                foreach ($test_level_types as $test_level_type) {
                    $test_level_id = $test_level_type->test_level_id;
                    $number_of_test = $test_level_type->number_of_test;
                    $test_level_test_generated_by = $test_level_type->test_level_test_generated_by;
                    $tests = $test_level_type->tests;
                    if (count($tests) == $number_of_test) {
                        for ($i = 0; $i < count($tests); $i++) {
                            TestPackageDetail::create([
                                'test_package_id' => $test_package->id,
                                'test_level_id' => $test_level_id,
                                'test_id' => $tests[$i],
                                'is_previous' => 'no',
                            ]);
                        }
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'msgText' => 'Selected Test Not Equal to number of tests',
                        ]);
                    }
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Package Created !',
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
            $test_package = TestPackage::findOrFail($id);
            $data_details = json_decode($test_package->data_details, true);
            $subject_ids = array();
            for ($i = 0; $i < count($data_details); $i++) {
                for ($j = 0; $j < count($data_details[$i]['subject_details']); $j++) {
                    $subject_ids[] = $data_details[$i]['subject_details'][$j]['subject_id'];
                }
            }
            $subjects = Subject::whereIn('id', array_unique($subject_ids))->get();
            return view('admin.test-package.view-package-test-papers')->with([
                'test_package' => $test_package,
                'data_details' => $data_details,
                'subjects' => $subjects,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-test-package.index', 'type=academics'))->with('error', 'Error Encountered :' . $ex->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $test_package = TestPackage::findOrFail($id);
            $universities = University::all();
            $courses = Course::where('university_id', $test_package->university_id)->get();
            $course_semesters = Course::find($test_package->university_id);
            $boards = Board::all();
            $board_grades = Board::find($test_package->board_id);
            $test_levels = TestLevel::where('exam_type', $test_package->exam_type)->get();
            if ($test_package->exam_type == 'course_wise') {
                $subjects = Subject::where('university_id', $test_package->university_id)
                    ->where('course_id', $test_package->course_id)
                    ->where('semester_id', $test_package->semester_id)
                    ->where('disabled', 'no')->get();
            } else {
                $subjects = Subject::where('board_id', $test_package->board_id)
                    ->where('grade_id', $test_package->grade_id)
                    ->where('disabled', 'no')->get();
            }
            $data_details = json_decode($test_package->data_details, true);
            $filter_type = 'academics';
            if ($test_package->exam_type == 'course_wise') {
                $filter_type = 'university';
            }
            return view('admin.test-package.edit-test-package')->with([
                'test_package' => $test_package,
                'universities' => $universities,
                'courses' => $courses,
                'course_semesters' => $course_semesters,
                'boards' => $boards,
                'board_grades' => $board_grades,
                'test_levels' => $test_levels,
                'subjects' => $subjects,
                'data_details' => $data_details,
                'filter_type' => $filter_type,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-test-package.index', 'type=academics'))->with('error', 'Error Encountered :' . $ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'exam_type' => 'required',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            'test_type' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'numeric|gte:0',
            'cost_after_discount' => 'numeric|gte:0',
            'validity' => 'required|gt:0',
            'total_number_of_tests' => 'required|gt:0|same:sum_of_tests',
            'number_of_attempt_allowed' => 'required|gt:0',
            'reshuffle_allowed' => 'required',
            'status' => 'required',
            'show_as_featured' => 'required',
            'image' => ['nullable', 'image', 'mimes:jpg,png,jpeg', 'max:128', 'dimensions:max_width=600,max_height=600'],
            'video' => 'nullable',
            'feature' => 'required',
            'sum_of_tests' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $test_package = TestPackage::findOrFail($id);
                $test_level_types = json_decode($request->test_level_types);
                $data = array(
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    'test_type' => $request->test_type,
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
                    'status' => $request->status,
                    'data_details' => $test_level_types,
                    'disabled' => 'no',
                );
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('test-packages');
                    if (isset($test_package->image) && Storage::exists($test_package->image)) {
                        Storage::delete($test_package->image);
                    }
                }
                $test_package->update($data);
                TestPackageDetail::where('test_package_id', $test_package->id)->delete();
                foreach ($test_level_types as $test_level_type) {
                    $test_level_id = $test_level_type->test_level_id;
                    $number_of_test = $test_level_type->number_of_test;
                    $test_level_test_generated_by = $test_level_type->test_level_test_generated_by;
                    $tests = $test_level_type->tests;
                    if (count($tests) == $number_of_test) {
                        for ($i = 0; $i < count($tests); $i++) {
                            TestPackageDetail::create([
                                'test_package_id' => $test_package->id,
                                'test_level_id' => $test_level_id,
                                'test_id' => $tests[$i],
                                'is_previous' => 'no',
                            ]);
                        }
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'msgText' => 'Selected Test Not Equal to number of tests',
                        ]);
                    }
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Package Updated !',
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

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $test_package = TestPackage::findOrFail($id);
            TestPackageDetail::where('test_package_id', $test_package->id)->delete();
            $test_package->delete();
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
    }

    public function fetchtestbycourse(Request $request)
    {
        if ($request->filled('id')) {
            try {
                $test = Test::where("course_id", $request->id)->where('is_current_version', 1)->where('testmode', $request->packagemode)->where('disabled', 'no')->get();
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.testoptions')->with('tests', $test)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '400',
                'msgText' => 'No Course Selected',
            ]);
        }
    }

    public function fetchtestbysubject(Request $request)
    {
        if ($request->filled('subject')) {
            try {
                $tests = Test::where('subject_id', $request->subject)->where('is_current_version', 1)->where('disabled', 'no')->get();
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.testquestionoptions')->with('tests', $tests)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '400',
                'msgText' => 'No Subject Selected',
            ]);
        }
    }

    public function assigntestpackage($id)
    {
        try {
            $testpackage = TestPackage::findOrFail($id);
            return view('admin.test-package.assign-test-package')->with('testpackage', $testpackage);
        } catch (\Exception $ex) {
            return redirect(route('manage-testpackage.index'))->with('error', 'Error Encountered :' . $ex->getMessage());
        }
    }

    public function fetchTestPackageSubjectsAndCountBySelections(Request $request)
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
                $exam_type = $request->exam_type;
                if ($exam_type == 'course_wise') {
                    $subjects = Subject::where('subject_by', 'course')
                        ->where('university_id', $request->university)
                        ->where('course_id', $request->course)
                        ->where('semester_id', $request->semester)
                        ->where('disabled', 'no')
                        ->get();
                } else {
                    $subjects = Subject::where('subject_by', 'board')
                        ->where('board_id', $request->board)
                        ->where('grade_id', $request->grade)
                        ->where('disabled', 'no')
                        ->get();
                }
                $subjectDetails = array();
                $test_levels = TestLevel::where('exam_type', $exam_type)->get();
                foreach ($subjects as $subject) {
                    foreach ($test_levels as $test_level) {
                        $tests = Test::where('language', $request->language)
                            ->where('exam_type', $request->exam_type)
                            ->where('test_level_id', $test_level->id)
                            ->where('board_id', $request->board)
                            ->where('grade_id', $request->grade)
                            ->where('university_id', $request->university)
                            ->where('course_id', $request->course)
                            ->where('semester_id', $request->semester)
                            ->where('subject_id', $subject->id)
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->get();
                        $subjectDetails[$test_level->id][$subject->id] = [
                            'test_level_id' => $test_level->id,
                            'test_level_name' => $test_level->name,
                            'subject_id' => $subject->id,
                            'subject_name' => $subject->name,
                            'test_count' => $tests->count(),
                        ];
                    }
                }
                return response()->json([
                    'success' => true,
                    'subjectDetails' => $subjectDetails,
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

    public function fetchtestpackagetestsbysubjectandexamtype(Request $request, $exam_type)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'testlanguage' => 'required',
            'subject' => 'required',
            'test_level' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $testlanguage = $request->testlanguage;
                $board = $request->board;
                $grade = $request->grade;
                $course = $request->course;
                $subject = $request->subject;
                $test_level = $request->test_level;
                $tests = Test::where('testlanguage', $testlanguage)
                    ->where('exam_type', $exam_type)
                    ->where('test_level_id', $test_level)
                    ->where('subject_id', $subject)
                    ->where('disabled', 'no')
                    ->where('is_current_version', 1)
                    ->get();
                return response()->json([
                    'success' => true,
                    'html' => view('admin.ajax.testquestionoptions')->with('tests', $tests)->render(),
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

    public function fetchTestPackageDetail($id)
    {
        try {
            $test_package = TestPackage::findOrFail($id);
            $data_details = json_decode($test_package->data_details, true);
            $subject_ids = array();
            for ($i = 0; $i < count($data_details); $i++) {
                for ($j = 0; $j < count($data_details[$i]['subject_details']); $j++) {
                    $subject_ids[] = $data_details[$i]['subject_details'][$j]['subject_id'];
                }
            }
            $subjects = Subject::whereIn('id', array_unique($subject_ids))->get();
            return response()->json([
                'success' => true,
                'html' => view('admin.test-package.ajax.test-package-detail')->with([
                    'test_package' => $test_package,
                    'subjects' => $subjects,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchTestPackageTestsDetail($id)
    {
        try {
            $test_package = TestPackage::findOrFail($id);
            $data_details = json_decode($test_package->data_details, true);
            return response()->json([
                'success' => true,
                'html' => view('admin.test-package.ajax.test-package-tests-detail')->with([
                    'test_package' => $test_package,
                    'data_details' => $data_details,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function generateTestPackageTestsBySelections(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_type' => 'required',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'subjectDetails' => 'required',
            'number_of_test' => 'required|gt:0',
            'test_level_test_generated_by' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $subjectDetails = json_decode($request->subjectDetails);
                $allTests = new \Illuminate\Database\Eloquent\Collection;
                if ($request->test_level_test_generated_by == 'manual') {
                    if ($request->exam_type == 'course_wise') {
                        if (isset($subjectDetails) && count($subjectDetails) > 0) {
                            foreach ($subjectDetails as $subjectDetail) {
                                $tests = Test::where('language', $request->language)
                                    ->where('test_level_id', $request->test_level_id)
                                    ->where('university_id', $request->university)
                                    ->where('course_id', $request->course)
                                    ->where('semester_id', $request->semester)
                                    ->where('subject_id', $subjectDetail->subject_id)
                                    ->where('disabled', 'no')
                                    ->where('is_current_version', 1)
                                    ->get();
                                $allTests = $allTests->merge($tests);
                            }
                        }
                    } else {
                        if (isset($subjectDetails) && count($subjectDetails) > 0) {
                            foreach ($subjectDetails as $subjectDetail) {
                                $tests = Test::where('language', $request->language)
                                    ->where('test_level_id', $request->test_level_id)
                                    ->where('board_id', $request->board)
                                    ->where('grade_id', $request->grade)
                                    ->where('subject_id', $subjectDetail->subject_id)
                                    ->where('is_current_version', 1)
                                    ->where('disabled', 'no')->get();
                                $allTests = $allTests->merge($tests);
                            }
                        }
                    }
                } else {
                    if ($request->exam_type == 'course_wise') {
                        if (isset($subjectDetails) && count($subjectDetails) > 0) {
                            foreach ($subjectDetails as $subjectDetail) {
                                $tests = Test::where('language', $request->language)
                                    ->where('test_level_id', $request->test_level_id)
                                    ->where('university_id', $request->university)
                                    ->where('course_id', $request->course)
                                    ->where('semester_id', $request->semester)
                                    ->where('subject_id', $subjectDetail->subject_id)
                                    ->where('disabled', 'no')
                                    ->where('is_current_version', 1)
                                    ->limit($subjectDetail->number_of_test)
                                    ->inRandomOrder()
                                    ->get();
                                $allTests = $allTests->merge($tests);
                            }
                        }
                    } else {
                        if (isset($subjectDetails) && count($subjectDetails) > 0) {
                            foreach ($subjectDetails as $subjectDetail) {
                                $tests = Test::where('language', $request->language)
                                    ->where('test_level_id', $request->test_level_id)
                                    ->where('board_id', $request->board)
                                    ->where('grade_id', $request->grade)
                                    ->where('disabled', 'no')
                                    ->where('is_current_version', 1)
                                    ->limit($subjectDetail->number_of_test)
                                    ->inRandomOrder()
                                    ->get();
                                $allTests = $allTests->merge($tests);
                            }
                        }
                    }
                }
                return response()->json([
                    'success' => true,
                    'html' => view('admin.test-package.ajax.test-options')->with([
                        'tests' => $allTests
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

    public function fetchTestPackageTestsQuestions($test_id)
    {
        try {
            $test = Test::where('id', $test_id)
                ->where('is_current_version', 1)
                ->firstOrFail();
            $mcq_question_ids = TestSectionDetail::where('test_id', $test->id)->whereHas('question', function (Builder $query) {
                $query->where('question_type', 'multiple_choice');
            })->pluck('question_id')->toArray();
            $mcq_question_lists = Question::whereIn('id', $mcq_question_ids)->where('disabled', 'no')->get();
            $mca_question_ids = TestSectionDetail::where('test_id', $test->id)->whereHas('question', function (Builder $query) {
                $query->where('question_type', 'multiple_answer');
            })->pluck('question_id')->toArray();
            $mca_question_lists = Question::whereIn('id', $mca_question_ids)->where('disabled', 'no')->get();
            $digit_numeric_question_ids = TestSectionDetail::where('test_id', $test->id)->whereHas('question', function (Builder $query) {
                $query->where('question_type', 'digit_numeric');
            })->pluck('question_id')->toArray();
            $digit_numeric_question_lists = Question::whereIn('id', $digit_numeric_question_ids)->where('disabled', 'no')->get();
            $reasoning_question_ids = TestSectionDetail::where('test_id', $test->id)->whereHas('question', function (Builder $query) {
                $query->where('question_type', 'reasoning_subjective');
            })->pluck('question_id')->toArray();
            $reasoning_question_lists = Question::whereIn('id', $reasoning_question_ids)->where('disabled', 'no')->get();
            $passage_question_ids = TestSectionDetail::where('test_id', $test->id)->whereHas('question', function (Builder $query) {
                $query->where('question_type', 'passage');
            })->pluck('question_id')->toArray();
            $passage_question_lists = Question::whereIn('id', $passage_question_ids)->where('disabled', 'no')->get();
            $true_false_question_ids = TestSectionDetail::where('test_id', $test->id)->whereHas('question', function (Builder $query) {
                $query->where('question_type', 'true_false');
            })->pluck('question_id')->toArray();
            $true_false_question_lists = Question::whereIn('id', $true_false_question_ids)->where('disabled', 'no')->get();
            return response()->json([
                'success' => true,
                'html' => view('admin.test-package.ajax.test-package-test-questions')->with([
                    'test' => $test,
                    'mcq_question_lists' => $mcq_question_lists,
                    'mca_question_lists' => $mca_question_lists,
                    'digit_numeric_question_lists' => $digit_numeric_question_lists,
                    'reasoning_question_lists' => $reasoning_question_lists,
                    'passage_question_lists' => $passage_question_lists,
                    'true_false_question_lists' => $true_false_question_lists,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchTestPackageTests($test_package_id, $test_level_id)
    {
        try {
            $test_package = TestPackage::findOrFail($test_package_id);
            $test_level = TestLevel::findOrFail($test_level_id);
            $test_package_details = TestPackageDetail::where('test_package_id', $test_package->id)->where('test_level_id', $test_level->id)->get();
            return response()->json([
                'success' => true,
                'html' => view('admin.test-package.ajax.test-package-tests')->with([
                    'test_package' => $test_package,
                    'test_package_details' => $test_package_details,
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