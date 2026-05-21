<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\Course;
use App\ExamCategory;
use App\Grade;
use App\Http\Controllers\Controller;
use App\Question;
use App\Semester;
use App\Subject;
use App\Test;
use App\TestDetail;
use App\TestInstruction;
use App\TestLevel;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSection;
use App\TestSectionDetail;
use App\TestSeries;
use App\TestSeriesDetail;
use App\Topic;
use App\University;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
//use Barryvdh\DomPDF\Facade as PDF;
use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;

class TestController extends Controller
{
    public function index(Request $request)
    {
        try {

            $filter_type = $request->filter_type;
            if ($request->type == 'academics') {
                $test1 = Test::latest()->where('is_current_version', 1)->where('exam_type', 'board_wise');
                $test_levels = TestLevel::where('exam_type', 'board_wise')->get();
            } elseif ($request->type == 'university') {
                $test1 = Test::latest()->where('is_current_version', 1)->where('exam_type', 'course_wise');
                $test_levels = TestLevel::where('exam_type', 'course_wise')->get();
            } elseif ($request->type == 'competitive') {
                $test1 = Test::latest()->where('is_current_version', 1)->where('exam_type', 'category_wise');

                $test_levels = TestLevel::where('exam_type', 'category_wise')->get();
            } else {
                return redirect(route('admin.manage-test.index', 'type=academics'));
            }


            if ($request->ajax()) {

                $search = $request->search;
                $exam_type = $request->exam_type;
                $test_type = $request->test_type;
                $exam_category = $request->exam_category;

                if ($exam_type == 'course_wise') {
                    $university = $request->university;
                    $course = $request->course;
                    $subject = $request->subject;
                    $semester = $request->semester;
                    $board = Null;
                    $grade = Null;
                    $topic = Null;
                } elseif ($exam_type == 'category_wise') {
                    $university = Null;
                    $board = Null;
                    $semester = Null;
                    $grade = Null;
                    $course = Null;
                    $subject = Null;
                    $topic = Null;
                } elseif ($exam_type == 'board_wise') {
                    $board = $request->board;
                    $grade = $request->grade;
                    $subject = $request->subject;
                    $topic = $request->topic;
                    $course = Null;
                    $semester = Null;
                    $university = Null;
                } else {
                    $university = Null;
                    $board = Null;
                    $semester = Null;
                    $grade = Null;
                    $course = Null;
                    $subject = Null;
                    $topic = Null;
                }
                $test_mode = $request->test_mode;
                $test_level = $request->test_level;
                $language = $request->language;
                $from_date = $request->from_date;
                $to_date = $request->to_date;
                $year_type = $request->year_type;
                $year = $request->year_type == "previous_year" ? $request->year : "";

                $competitive_commission_id = $request->competitive_commission;
                //dd($competitive_commission_id);
                $test = $test1->when($search, function ($query00, $search) {
                    return $query00->where(function ($q) use ($search) {
                        $q->whereRaw(
                            "CONVERT(name USING utf8mb4) LIKE ?",
                            ["%{$search}%"]
                        )->orWhereRaw(
                                "CONVERT(test_code USING utf8mb4) LIKE ?",
                                ["%{$search}%"]
                            );
                    });

                })->when($competitive_commission_id, function ($query05, $competitive_commission_id) {
                    return $query05->where('competitive_commission_id', $competitive_commission_id);
                })->when($exam_type, function ($query0, $exam_type) {
                    return $query0->where('exam_type', $exam_type);

                })->when($course, function ($query1, $course_id) {
                    return $query1->where('course_id', $course_id);

                })->when($subject, function ($query2, $subject_id) {
                    return $query2->where('subject_id', $subject_id);

                })->when($topic, function ($query3, $topic_id) {
                    return $query3->where('competitive_topic_ids', $topic_id);

                })->when($test_mode, function ($query4, $testmode) {
                    return $query4->where('testmode', $testmode);

                })->when($test_level, function ($query16, $test_level_id) {
                    return $query16->where('test_level_id', $test_level_id);

                })->when($language, function ($query5, $language) {
                    return $query5->where('language', $language);

                })->when($exam_category, function ($query6, $exam_category_id) {
                    return $query6->where('exam_category_id', $exam_category_id);

                })->when($board, function ($query7, $board_id) {
                    return $query7->where('board_id', $board_id);

                })->when($grade, function ($query8, $grade_id) {
                    return $query8->where('grade_id', $grade_id);

                })->when($from_date, function ($query9, $start_date) {
                    return $query9->whereDate('created_at', '>=', $start_date);
                })->when($to_date, function ($query10, $end_date) {
                    return $query10->whereDate('created_at', '<=', $end_date);
                })->when($year_type, function ($query11, $year_type) {
                    return $query11->where('paper_type', $year_type);
                })->when($year, function ($query12, $year) {
                    return $query12->where('year', $year);
                })->when($university, function ($query13, $university_id) {
                    return $query13->where('university_id', $university_id);

                })->when($semester, function ($query14, $semester_id) {
                    return $query14->where('semester_id', $semester_id);
                })
                    ->when($test_type, function ($query16, $test_type) {
                        return $query16->where('test_type', $test_type);
                    })

                    ->latest()->paginate(10);




                $universities = University::all();
                $boards = Board::all();
                $competitive_commissions = CompetitiveCommission::all();

                return view('admin.test.ajax.manage-tests')->with([
                    'tests' => $test,
                    'filter_type' => $filter_type,
                    'test_levels' => $test_levels,
                    'universities' => $universities,
                    'boards' => $boards,
                    'competitive_commissions' => $competitive_commissions,
                ]);
            } else {
                $filter_type = $request->type;
                $test = $test1->paginate(10);
                $universities = University::all();
                $boards = Board::all();
                $competitive_commissions = CompetitiveCommission::all();
                return view('admin.test.manage-tests')->with([
                    'tests' => $test,
                    'filter_type' => $filter_type,
                    'test_levels' => $test_levels,
                    'universities' => $universities,
                    'boards' => $boards,
                    'competitive_commissions' => $competitive_commissions,
                ]);
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function create(Request $request)
    {
        try {
            $filter_type = $request->type;
            if ($filter_type == 'academics') {
                $test_levels = TestLevel::where('exam_type', 'board_wise')->get();
                $test_instructions = TestInstruction::where('exam_type', 'board_wise')->get();
            } elseif ($filter_type == 'university') {
                $test_levels = TestLevel::where('exam_type', 'course_wise')->get();
                $test_instructions = TestInstruction::where('exam_type', 'course_wise')->get();
            } elseif ($filter_type == 'competitive') {
                $test_levels = TestLevel::where('exam_type', 'category_wise')->get();
                $test_instructions = array();
            } else {
                return redirect(route('admin.manage-question.index', 'type=academics'));
            }
            $universities = University::all();
            $boards = Board::all();
            $competitive_commissions = CompetitiveCommission::all();
            // return view('admin.test.add-test')->with([
            //     'test_levels' => $test_levels,
            //     'test_instructions' => $test_instructions,
            //     'universities' => $universities,
            //     'boards' => $boards,
            //     'competitive_commissions' => $competitive_commissions,
            //     'filter_type' => $filter_type,
            // ]);
            return view('admin.test.add-test')->with([
                'test_levels' => $test_levels,
                'test_instructions' => $test_instructions,
                'universities' => $universities,
                'boards' => $boards,
                'competitive_commissions' => $competitive_commissions,
                'filter_type' => $filter_type,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-test.index'))->with('error', 'Error Encountered ' . $ex->getMessage() . $ex->getLine());
        }
    }

    public function previewTest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_type' => 'required',
            'language' => 'required',
            'exam_type' => 'required',
            'university' => 'nullable|required_if:exam_type,course_wise',
            'course' => 'nullable|required_if:exam_type,course_wise',
            'semester' => 'nullable|required_if:exam_type,course_wise',
            'board' => 'nullable|required_if:exam_type,board_wise',
            'grade' => 'nullable|required_with:board',
            'competitive_commission' => 'nullable|required_if:exam_type,category_wise',
            'exam_category' => 'nullable|required_if:exam_type,category_wise',
            // 'competitive_topic' => 'nullable|required_if:exam_type,category_wise',
            'subject' => 'nullable|required_if:exam_type,board_wise|required_if:exam_type,course_wise',
            'paper_type' => 'required',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
            'name' => 'required|max:255',
            'duration' => 'required|numeric|gt:0',
            'test_level' => 'required|integer',
            'total_questions' => 'required|numeric|gte:0',
            'total_marks' => 'required|numeric|gte:0',
            'test_result_system' => 'required',
            'test_instruction' => 'required',
            'video' => 'nullable',
            // 'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'test_mode' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'numeric|gte:0',
            'cost_after_discount' => 'numeric|gte:0',
            'generate_pdf' => 'required',
            'question_shuffling' => 'required',
            'allow_re_attempt' => 'required',
            'number_of_re_attempt_allowed' => 'required_if:reattempt,yes|gte:0',
            'status' => 'required',
            'has_negative_marks' => 'required',
            'number_of_sections' => 'required|gt:0',
            'section_details' => 'required',
            'total_questions_mcq' => 'required|gte:0',
            // 'total_marks_mcq' => 'required|gte:0',
            'total_questions_mca' => 'required|gte:0',
            // 'total_marks_mca' => 'required|gte:0',
            'total_questions_digit_numeric' => 'required|gte:0',
            // 'total_marks_digit_numeric' => 'required|gte:0',
            'total_questions_passage' => 'required|gte:0',
            // 'total_marks_passage' => 'required|gte:0',
            'total_questions_reasoning' => 'required|gte:0',
            // 'total_marks_reasoning' => 'required|gte:0',
            'total_questions_true_false' => 'required|gte:0',
            // 'total_marks_true_false' => 'required|gte:0',
            'total_question_count_entered' => 'required|gt:0',
            'total_selected_questions_count' => 'required|gt:0',
            'pdf_cost' => [
                'nullable',
                'gte:0',
                Rule::requiredIf(function () use ($request) {
                    return $request->generate_pdf == 'yes' && $request->test_mode != 'free';
                }),
            ],
        ]);
        $total_aat_ques = 0;
        if ($request->has_section == 'yes') {
            foreach (json_decode($request->section_details) as $ddt) {

                $total_aat_ques = $total_aat_ques + $ddt->section_questions_to_attempt;
            }
        }

        $validator->after(function ($validator) use ($request, $total_aat_ques) {
            if ($total_aat_ques > 0) {
                if ($request->total_questions != $total_aat_ques) {
                    $validator->errors()->add('total_questions', 'Selected questions count does not match total questions');
                }
            } else {
                if ($request->total_questions != $request->total_selected_questions_count) {
                    $validator->errors()->add('total_questions', 'Selected questions count does not match total questions');
                }

                if ($request->total_questions != $request->total_question_count_entered) {
                    $validator->errors()->add('total_questions', 'Total questions should be equal to the entered questions count');
                }
            }


        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $previous_year = Null;
                if ($request->paper_type == 'normal_and_previous_year' || $request->paper_type == 'previous_year') {
                    $previous_year = implode(',', array_values(array_filter(Arr::sort(explode(',', $request->previous_year)))));
                }
                $testData = array(
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'university_id' => $request->university,
                    'university_name' => University::find($request->university)->name ?? Null,
                    'course_id' => $request->course,
                    'course_name' => Course::find($request->course)->name ?? Null,
                    'semester_id' => $request->semester,
                    'semester_name' => Semester::find($request->semester)->name ?? Null,
                    'board_id' => $request->board,
                    'board_name' => Board::find($request->board)->name ?? Null,
                    'grade_id' => $request->grade,
                    'grade_name' => Grade::find($request->grade)->name ?? Null,
                    'competitive_commission_id' => $request->competitive_commission,
                    'competitive_commission_name' => CompetitiveCommission::find($request->competitive_commission)->name ?? Null,
                    'exam_category_id' => $request->exam_category,
                    'exam_category_name' => ExamCategory::find($request->exam_category)->name ?? Null,
                    'competitive_topic_ids' => $request->competitive_topic,
                    'competitive_topic_names' => implode(',', CompetitiveTopic::whereIn('id', explode(',', $request->competitive_topic))->pluck('name')->toArray()),
                    'subject_id' => $request->subject,
                    'subject_name' => Subject::find($request->subject)->name ?? Null,
                    'paper_type' => $request->paper_type,
                    'previous_year' => $previous_year,
                    'name' => $request->name,
                    'duration' => $request->duration,
                    'test_level_id' => $request->test_level,
                    'test_level_name' => TestLevel::find($request->test_level)->name ?? Null,
                    'total_questions' => $request->total_questions,
                    'total_marks' => $request->total_marks,
                    'test_result_system' => $request->test_result_system,
                    'test_instruction' => $request->test_instruction,
                    'video' => null,
                    'test_mode' => $request->test_mode,
                    'is_sell_direct' => $request->is_sell_direct,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_cost' => $request->cost_after_discount,
                    'generate_pdf' => $request->generate_pdf,
                    'pdf_cost' => $request->pdf_cost,
                    'question_shuffling' => $request->question_shuffling,
                    'allow_re_attempt' => $request->allow_re_attempt,
                    'number_of_re_attempt_allowed' => $request->number_of_re_attempt_allowed,
                    'has_negative_marks' => $request->has_negative_marks,

                    'has_section' => $request->has_section,
                    'non_section_details' => $request->non_section_details,
                    'number_of_sections' => ($request->has_section == 'no') ? 0 : $request->number_of_sections,
                    'section_details' => $request->section_details,

                    'total_questions_mcq' => $request->total_questions_mcq,
                    'total_marks_mcq' => $request->total_marks_mcq,
                    'total_questions_mca' => $request->total_questions_mca,
                    'total_marks_mca' => $request->total_marks_mca,
                    'total_questions_digit_numeric' => $request->total_questions_digit_numeric,
                    'total_marks_digit_numeric' => $request->total_marks_digit_numeric,
                    'total_questions_passage' => $request->total_questions_passage,
                    'total_marks_passage' => $request->total_marks_passage,
                    'total_questions_reasoning' => $request->total_questions_reasoning,
                    'total_marks_reasoning' => $request->total_marks_reasoning,
                    'total_questions_true_false' => $request->total_questions_true_false,
                    'total_marks_true_false' => $request->total_marks_true_false,
                    'total_questions_fill_in_the_blank' => $request->total_questions_fill_in_the_blank,
                    'total_marks_fill_in_the_blank' => $request->total_marks_fill_in_the_blank,
                    'status' => $request->status,
                    'positive_per_question_marks' => $request->positive_per_question_marks,
                    'negative_marks_per_question' => $request->negative_marks_per_question,
                );
                if (isset($request->test_id) && $request->test_id != "") {
                    return response()->json([
                        'success' => true,
                        'testData' => $testData,
                        'html' => view('admin.test.ajax.preview-test-update')->with([
                            'filter_type' => $request->filter_type,
                            'test_id' => $request->test_id,
                            'testData' => $testData,
                            'section_details' => json_decode($request->section_details, true)
                        ])->render(),
                    ]);
                } else {
                    return response()->json([
                        'success' => true,
                        'testData' => $testData,
                        'html' => view('admin.test.ajax.preview-test')->with([
                            'filter_type' => $request->filter_type,
                            'testData' => $testData,
                            'section_details' => json_decode($request->section_details, true)
                        ])->render(),
                    ]);
                }

            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage() . '-' . $ex->getLine(),
                ]);
            }
        } else {
            DB::rollback();
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'language' => 'required',
            'exam_type' => 'required',
            'university' => 'nullable|required_if:exam_type,course_wise',
            'course' => 'nullable|required_if:exam_type,course_wise',
            'semester' => 'nullable|required_if:exam_type,course_wise',
            'board' => 'nullable|required_if:exam_type,board_wise',
            'grade' => 'nullable|required_with:board',
            'competitive_commission' => 'nullable|required_if:exam_type,category_wise',
            'exam_category' => 'nullable|required_if:exam_type,category_wise',
            // 'competitive_topic' => 'nullable|required_if:exam_type,category_wise',
            'subject' => 'nullable|required_if:exam_type,board_wise|required_if:exam_type,course_wise',
            'paper_type' => 'required',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
            'name' => 'required|max:255',
            'duration' => 'required|numeric|gt:0',
            'test_level' => 'required|integer',
            'total_questions' => 'required|numeric|gte:0',
            'total_marks' => 'required|numeric|gte:0',
            'test_result_system' => 'required',
            'test_instruction' => 'required',
            'test_type' => 'required',
            'video' => 'nullable',
            //'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'test_mode' => 'required',
            'cost' => 'required|gte:0',
            'discount' => 'numeric|gte:0',
            'cost_after_discount' => 'numeric|gte:0',
            'generate_pdf' => 'required',
            'question_shuffling' => 'required',
            'allow_re_attempt' => 'required',
            'number_of_re_attempt_allowed' => 'required_if:reattempt,yes|gte:0',
            'status' => 'required',
            'has_negative_marks' => 'required',
            'number_of_sections' => 'required|gt:0',
            'section_details' => 'required',
            'question_marks_details' => 'required',
            'total_questions_mcq' => 'required|gte:0',
            // 'total_marks_mcq' => 'required|gte:0',
            'total_questions_mca' => 'required|gte:0',
            // 'total_marks_mca' => 'required|gte:0',
            'total_questions_digit_numeric' => 'required|gte:0',
            // 'total_marks_digit_numeric' => 'required|gte:0',
            'total_questions_passage' => 'required|gte:0',
            // 'total_marks_passage' => 'required|gte:0',
            'total_questions_reasoning' => 'required|gte:0',
            // 'total_marks_reasoning' => 'required|gte:0',
            'total_questions_true_false' => 'required|gte:0',
            // 'total_marks_true_false' => 'required|gte:0',
            'total_question_count_entered' => 'required|gt:0',
            'total_selected_questions_count' => 'required|gt:0',
            'total_positive_marks' => 'required|gte:0',
            'total_negative_marks' => 'required|gte:0',
            'cost_after_free_limit' => 'required_if:test_mode,free',
            'cost_discount_after_free_limit' => 'required_if:test_mode,free',
            'cost_after_free_limit_discount' => 'required_if:test_mode,free',
            'pdf_cost' => [
                'nullable',
                'gte:0',
                Rule::requiredIf(function () use ($request) {
                    return $request->generate_pdf == 'yes' && $request->test_mode != 'free';
                }),
            ],

            'pdf_cost_after_free_limit' => [
                'nullable',
                'gte:0',
                Rule::requiredIf(function () use ($request) {
                    return $request->generate_pdf == 'yes' && $request->test_mode == 'free';
                }),
            ],
        ]);
        $total_aat_ques = 0;
        $section_total_marks = 0;
        if ($request->has_section == 'yes') {
            foreach (json_decode($request->section_details) as $ddt) {

                $total_aat_ques = $total_aat_ques + $ddt->section_questions_to_attempt;
                $section_total_marks = $section_total_marks + $ddt->section_total_marks;
            }
        }


        $validator->after(function ($validator) use ($request, $total_aat_ques, $section_total_marks) {
            if ($total_aat_ques > 0) {
                if ($request->total_questions != $total_aat_ques) {
                    $validator->errors()->add('total_questions', 'Selected questions count does not match total questions');
                }
            } else {
                if ($request->total_questions != $request->total_selected_questions_count) {
                    $validator->errors()->add('total_questions', 'Selected questions count does not match total questions');
                }
                if ($request->total_questions != $request->total_question_count_entered) {
                    $validator->errors()->add('total_questions', 'Total questions should be equal to the entered questions count');
                }
            }
            if ($request->has_section == 'no') {
                if (floor($request->total_marks) != $request->total_marks) {
                    $total_p_marks = $request->total_positive_marks;
                } else {
                    $total_p_marks = round($request->total_positive_marks);
                }

                if (round($request->total_marks, 1) != round($total_p_marks, 1)) {
                    $validator->errors()->add('marks_related', 'Total marks and sum of positive marks are not equal');
                }
            }
            if ($request->has_section == 'yes') {
                if ($request->total_marks > $section_total_marks) {
                    $validator->errors()->add('marks_related', 'Enter proper section marks');
                }
            }
        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $previous_year = Null;
                if ($request->paper_type == 'normal_and_previous_year' || $request->paper_type == 'previous_year') {
                    $previous_year = implode(',', array_values(array_filter(Arr::sort(explode(',', $request->previous_year)))));
                }
                $total_marks_mcq = 0;
                $total_marks_mca = 0;
                $total_marks_digit_numeric = 0;
                $total_marks_passage = 0;
                $total_marks_reasoning = 0;
                $total_marks_true_false = 0;
                $total_marks_fill_in_the_blank = 0;
                $positive_marks_per_question_mcq = 0;
                $negative_marks_per_question_mcq = 0;
                $positive_marks_per_question_mca = 0;
                $negative_marks_per_question_mca = 0;
                $positive_marks_per_question_digit_numeric = 0;
                $negative_marks_per_question_digit_numeric = 0;
                $positive_marks_per_question_passage = 0;
                $negative_marks_per_question_passage = 0;
                $positive_marks_per_question_reasoning = 0;
                $negative_marks_per_question_reasoning = 0;
                $positive_marks_per_question_true_false = 0;
                $negative_marks_per_question_true_false = 0;
                $positive_marks_per_question_fill_in_the_blank = 0;
                $negative_marks_per_question_fill_in_the_blank = 0;
                foreach (json_decode($request->question_marks_details) as $dt) {
                    if ($dt->question_type == "multiple_choice") {
                        $total_marks_mcq += $dt->positive_mark;
                        $positive_marks_per_question_mcq = $dt->positive_mark;
                        $negative_marks_per_question_mcq = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "multiple_answer") {
                        $total_marks_mca += $dt->positive_mark;
                        $positive_marks_per_question_mca = $dt->positive_mark;
                        $negative_marks_per_question_mca = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "digit_numeric") {
                        $total_marks_digit_numeric += $dt->positive_mark;
                        $positive_marks_per_question_digit_numeric = $dt->positive_mark;
                        $negative_marks_per_question_digit_numeric = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "passage") {
                        $total_marks_passage += $dt->positive_mark;
                        $positive_marks_per_question_passage = $dt->positive_mark;
                        $negative_marks_per_question_passage = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "reasoning_subjective") {
                        $total_marks_reasoning += $dt->positive_mark;
                        $positive_marks_per_question_reasoning = $dt->positive_mark;
                        $negative_marks_per_question_reasoning = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "true_false") {
                        $total_marks_true_false += $dt->positive_mark;
                        $positive_marks_per_question_true_false = $dt->positive_mark;
                        $negative_marks_per_question_true_false = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "fill_in_the_blank") {
                        $total_marks_fill_in_the_blank += $dt->positive_mark;
                        $positive_marks_per_question_fill_in_the_blank = $dt->positive_mark;
                        $negative_marks_per_question_fill_in_the_blank = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                }
                $testData = array(
                    'language' => $request->language,
                    'test_type' => $request->test_type,
                    'exam_type' => $request->exam_type,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'competitive_topic_ids' => $request->competitive_topic,
                    'subject_id' => $request->subject,
                    'paper_type' => $request->paper_type,
                    'previous_year' => $previous_year,
                    'name' => $request->name,
                    'duration' => $request->duration,
                    'test_level_id' => $request->test_level,
                    'total_questions' => $request->total_questions,
                    'total_marks' => $request->total_marks,
                    'test_result_system' => $request->test_result_system,
                    'test_instruction' => $request->test_instruction,
                    'video' => null,
                    'testmode' => $request->test_mode,
                    'is_sell_direct' => $request->is_sell_direct,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_cost' => $request->cost_after_discount,
                    'generate_pdf' => $request->generate_pdf,
                    'pdf_cost' => $request->pdf_cost,
                    'question_shuffling' => $request->question_shuffling,
                    'allow_re_attempt' => $request->allow_re_attempt,
                    'number_of_re_attempt_allowed' => $request->number_of_re_attempt_allowed,
                    'has_negative_marks' => $request->has_negative_marks,
                    'negative_marks_per_question' => $request->negative_marks_per_question,
                    'has_section' => $request->has_section,
                    'non_section_details' => $request->non_section_details,
                    'number_of_sections' => ($request->has_section == 'no') ? 0 : $request->number_of_sections,
                    'section_details' => $request->section_details,
                    'question_marks_details' => $request->question_marks_details,
                    'total_positive_marks' => $request->total_positive_marks,
                    'total_negative_marks' => $request->total_negative_marks,

                    'total_questions_mcq' => $request->total_questions_mcq,
                    'total_marks_mcq' => $total_marks_mcq,
                    'total_questions_mca' => $request->total_questions_mca,
                    'total_marks_mca' => $total_marks_mca,
                    'total_questions_digit_numeric' => $request->total_questions_digit_numeric,
                    'total_marks_digit_numeric' => $total_marks_digit_numeric,
                    'total_questions_passage' => $request->total_questions_passage,
                    'total_marks_passage' => $total_marks_passage,
                    'total_questions_reasoning' => $request->total_questions_reasoning,
                    'total_marks_reasoning' => $total_marks_reasoning,
                    'total_questions_true_false' => $request->total_questions_true_false,
                    'total_marks_true_false' => $total_marks_true_false,
                    'total_questions_fill_in_the_blank' => $request->total_questions_fill_in_the_blank,
                    'total_marks_fill_in_the_blank' => $total_marks_fill_in_the_blank,
                    'status' => $request->status,
                    'positive_marks_per_question_mcq' => $positive_marks_per_question_mcq,
                    'negative_marks_per_question_mcq' => $negative_marks_per_question_mcq,
                    'positive_marks_per_question_mca' => $positive_marks_per_question_mca,
                    'negative_marks_per_question_mca' => $negative_marks_per_question_mca,
                    'positive_marks_per_question_digit_numeric' => $positive_marks_per_question_digit_numeric,
                    'negative_marks_per_question_digit_numeric' => $negative_marks_per_question_digit_numeric,
                    'positive_marks_per_question_passage' => $positive_marks_per_question_passage,
                    'negative_marks_per_question_passage' => $negative_marks_per_question_passage,
                    'positive_marks_per_question_reasoning' => $positive_marks_per_question_reasoning,
                    'negative_marks_per_question_reasoning' => $negative_marks_per_question_reasoning,
                    'positive_marks_per_question_true_false' => $positive_marks_per_question_true_false,
                    'negative_marks_per_question_true_false' => $negative_marks_per_question_true_false,
                    'positive_marks_per_question_fill_in_the_blank' => $positive_marks_per_question_fill_in_the_blank,
                    'negative_marks_per_question_fill_in_the_blank' => $negative_marks_per_question_fill_in_the_blank,
                    'cost_after_free_limit' => $request->cost_after_free_limit ?? NULL,
                    'cost_discount_after_free_limit' => $request->cost_discount_after_free_limit ?? NULL,
                    'cost_after_free_limit_discount' => $request->cost_after_free_limit_discount ?? NULL,
                    'final_cost_after_free_limit' => $request->cost_after_free_limit_discount ?? NULL,
                    'pdf_cost_after_free_limit' => $request->pdf_cost_after_free_limit ?? NULL,


                );
                // dd($testData);
                if ($request->hasFile('image')) {
                    $testData['image'] = $request->image->store('tests');
                }

                $test = Test::create($testData);
                // print_r((json_decode($request->section_details,true)));
                foreach ((json_decode($request->section_details, true)) as $detail) {
                    // if($request->has_section == "yes"){
                    //     TestSection::create([
                    //         "test_id"=>$test->id,
                    //         "name"=>$detail->section_name,
                    //         "description"=>$detail->section_name,
                    //         "total_marks"=>$detail->section_name,
                    //         "total_questions"=>$detail->section_name,
                    //         "questions_to_attempt"=>$detail->section_name,
                    //         "has_question_type_mcq"=>$detail->section_name,
                    //         "name"=>$detail->section_name,
                    //         "name"=>$detail->section_name,
                    //         "name"=>$detail->section_name,
                    //         "name"=>$detail->section_name,
                    //         "name"=>$detail->section_name,
                    //         "name"=>$detail->section_name,
                    //         "name"=>$detail->section_name,

                    //         ]);
                    // }
                    foreach ($detail['section_question_ids'] as $d) {
                        TestDetail::create([
                            'test_id' => $test->id,
                            'question_id' => $d,
                        ]);
                    }

                    $testDetails = TestDetail::where('test_id', $test->id)
                        ->get()
                        ->keyBy('question_id');

                    foreach (json_decode($request->question_marks_details) as $testmarks) {
                        if (isset($testDetails[$testmarks->question_id])) {
                            $details = $testDetails[$testmarks->question_id];
                            $details->positive_marks = $testmarks->positive_mark ?? null;
                            $details->negative_marks = $testmarks->negative_mark ?? 0;
                            $details->save();
                        }
                    }

                }
                if ($test->generate_pdf == "yes") {
                    $this->generatePaperPdf($test->id);
                }


                $testcode = 'TEST-' . $test->id;
                if ($request->paper_type == "previous_year") {
                    $testcode = "PYQ" . rand(100000, 999999);
                } else {
                    $testcode = "MKP" . rand(100000, 999999);
                }
                $test->update([
                    'test_code' => $testcode,
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Test Created !',
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage() . '-' . $ex->getLine(),
                ]);
            }
        } else {
            DB::rollback();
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
            $test = Test::where('id', $id)
                ->where('is_current_version', 1)
                ->firstOrFail();
            return view('admin.test.manage-test-paper')->with([
                'test' => $test,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-test.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $test = Test::where('id', $id)
                ->where('is_current_version', 1)
                ->firstOrFail();
            //$competitive_topics = CompetitiveTopic::whereIn('id',explode(',',$test->competitive_topic_ids))->get();
            $exam_categories = ExamCategory::whereNull('parent_id')->where('competitive_commission_id', $test->competitive_commission_id)->get();
            $filter_type = 'academics';
            if ($test->exam_type == 'course_wise') {
                $filter_type = 'university';
            }
            if ($test->exam_type == 'category_wise') {
                $filter_type = 'competitive';
            }
            // return view('admin.test.edit-test')->with([
            //     'test' => $test,
            //     'competitive_topics' => $competitive_topics,
            //     'filter_type' => $filter_type,
            // ]);
            $competitive_commissions = CompetitiveCommission::all();

            $exam_category = ExamCategory::findOrFail($test->exam_category_id);
            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);
            $competitive_topics = CompetitiveTopic::whereIn("exam_category_id", $allchildcategories)->whereNull('parent_id')->get();


            return view('admin.test.edit-test')->with([
                'test' => $test,
                'section_details' => json_decode($test->section_details, true),
                //'competitive_topics' => $competitive_topics,
                'exam_categories' => $exam_categories,
                'competitive_commissions' => $competitive_commissions,
                'competitive_topics' => $competitive_topics,
                'filter_type' => $filter_type,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-test.index', 'type=' . $filter_type))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }
    public function update(Request $request, $id)
    {
        //dd($request->all());
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            'test_type' => 'required|max:255',
            'duration' => 'required|numeric|gt:0',
            'test_result_system' => 'required',
            'test_instruction' => 'required',
            'video' => 'nullable',
            'image' => ['nullable', 'image', 'mimes:jpg,png,jpeg', 'max:128', 'dimensions:max_width=600,max_height=600'],
            'test_mode' => 'required',
            'paper_type' => 'required',
            'total_questions' => 'required|numeric|gte:0',
            'total_marks' => 'required|numeric|gte:0',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
            'cost' => 'required|gte:0',
            'discount' => 'numeric|gte:0',
            'cost_after_discount' => 'numeric|gte:0',
            'generate_pdf' => 'required',
            'question_shuffling' => 'required',
            'allow_re_attempt' => 'required',
            'number_of_re_attempt_allowed' => 'required_if:reattempt,yes|gte:0',
            'status' => 'required',
            'cost_after_free_limit' => 'required',
            'cost_discount_after_free_limit' => 'numeric',
            'cost_after_free_limit_discount' => 'numeric',
            'pdf_cost' => [
                'nullable',
                'gte:0',
                Rule::requiredIf(function () use ($request) {
                    return $request->generate_pdf == 'yes' && $request->test_mode != 'free';
                }),
            ],

            'pdf_cost_after_free_limit' => [
                'nullable',
                'gte:0',
                Rule::requiredIf(function () use ($request) {
                    return $request->generate_pdf == 'yes' && $request->test_mode == 'free';
                }),
            ],
        ]);
        $total_aat_ques = 0;
        $section_total_marks = 0;
        if ($request->has_section == 'yes') {
            foreach (json_decode($request->section_details) as $ddt) {

                $total_aat_ques = $total_aat_ques + $ddt->section_questions_to_attempt;
                $section_total_marks = $section_total_marks + $ddt->section_total_marks;
            }
        }


        $validator->after(function ($validator) use ($request, $total_aat_ques, $section_total_marks) {
            if ($total_aat_ques > 0) {
                if ($request->total_questions != $total_aat_ques) {
                    $validator->errors()->add('total_questions', 'Selected questions count does not match total questions');
                }
            } else {
                if ($request->total_questions != $request->total_selected_questions_count) {
                    $validator->errors()->add('total_questions', 'Selected questions count does not match total questions');
                }
                if ($request->total_questions != $request->total_question_count_entered) {
                    $validator->errors()->add('total_questions', 'Total questions should be equal to the entered questions count');
                }
            }
            if ($request->has_section == 'no') {

                if (floor($request->total_marks) != $request->total_marks) {
                    $total_p_marks = $request->total_positive_marks;
                } else {
                    $total_p_marks = round($request->total_positive_marks);
                }

                if (round($request->total_marks, 1) != round($total_p_marks, 1)) {
                    $validator->errors()->add('marks_related', 'Total marks and sum of positive marks are not equal');
                }
            }
            if ($request->has_section == 'yes') {
                if ($request->total_marks > $section_total_marks) {
                    $validator->errors()->add('marks_related', 'Enter proper section marks');
                }
            }
        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $previous_year = Null;
                if ($request->paper_type == 'normal_and_previous_year' || $request->paper_type == 'previous_year') {
                    $previous_year = implode(',', array_values(array_filter(Arr::sort(explode(',', $request->previous_year)))));
                }
                $test = Test::findOrFail($id);

                $total_marks_mcq = 0;
                $total_marks_mca = 0;
                $total_marks_digit_numeric = 0;
                $total_marks_passage = 0;
                $total_marks_reasoning = 0;
                $total_marks_true_false = 0;
                $total_marks_fill_in_the_blank = 0;
                $positive_marks_per_question_mcq = 0;
                $negative_marks_per_question_mcq = 0;
                $positive_marks_per_question_mca = 0;
                $negative_marks_per_question_mca = 0;
                $positive_marks_per_question_digit_numeric = 0;
                $negative_marks_per_question_digit_numeric = 0;
                $positive_marks_per_question_passage = 0;
                $negative_marks_per_question_passage = 0;
                $positive_marks_per_question_reasoning = 0;
                $negative_marks_per_question_reasoning = 0;
                $positive_marks_per_question_true_false = 0;
                $negative_marks_per_question_true_false = 0;
                $positive_marks_per_question_fill_in_the_blank = 0;
                $negative_marks_per_question_fill_in_the_blank = 0;
                foreach (json_decode($request->question_marks_details) as $dt) {
                    if ($dt->question_type == "multiple_choice") {
                        $total_marks_mcq += $dt->positive_mark;
                        $positive_marks_per_question_mcq = $dt->positive_mark;
                        $negative_marks_per_question_mcq = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "multiple_answer") {
                        $total_marks_mca += $dt->positive_mark;
                        $positive_marks_per_question_mca = $dt->positive_mark;
                        $negative_marks_per_question_mca = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "digit_numeric") {
                        $total_marks_digit_numeric += $dt->positive_mark;
                        $positive_marks_per_question_digit_numeric = $dt->positive_mark;
                        $negative_marks_per_question_digit_numeric = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "passage") {
                        $total_marks_passage += $dt->positive_mark;
                        $positive_marks_per_question_passage = $dt->positive_mark;
                        $negative_marks_per_question_passage = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "reasoning_subjective") {
                        $total_marks_reasoning += $dt->positive_mark;
                        $positive_marks_per_question_reasoning = $dt->positive_mark;
                        $negative_marks_per_question_reasoning = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "true_false") {
                        $total_marks_true_false += $dt->positive_mark;
                        $positive_marks_per_question_true_false = $dt->positive_mark;
                        $negative_marks_per_question_true_false = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                    if ($dt->question_type == "fill_in_the_blank") {
                        $total_marks_fill_in_the_blank += $dt->positive_mark;
                        $positive_marks_per_question_fill_in_the_blank = $dt->positive_mark;
                        $negative_marks_per_question_fill_in_the_blank = isset($dt->negative_mark) ? $dt->negative_mark : 0;
                    }
                }
                $testData = array(
                    'language' => $request->language,
                    'test_type' => $request->test_type,
                    'exam_type' => $request->exam_type,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'competitive_commission_id' => $request->competitive_commission,
                    'exam_category_id' => $request->exam_category,
                    'competitive_topic_ids' => $request->competitive_topic,
                    'subject_id' => $request->subject,
                    'paper_type' => $request->paper_type,
                    'previous_year' => $previous_year,
                    'name' => $request->name,
                    'duration' => $request->duration,
                    'test_level_id' => $request->test_level,
                    'total_questions' => $request->total_questions,
                    'total_marks' => $request->total_marks,
                    'test_result_system' => $request->test_result_system,
                    'test_instruction' => $request->test_instruction,
                    'video' => null,
                    'testmode' => $request->test_mode,
                    'is_sell_direct' => $request->is_sell_direct,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'final_cost' => $request->cost_after_discount,
                    'generate_pdf' => $request->generate_pdf,
                    'pdf_cost' => $request->pdf_cost,
                    'question_shuffling' => $request->question_shuffling,
                    'allow_re_attempt' => $request->allow_re_attempt,
                    'number_of_re_attempt_allowed' => $request->number_of_re_attempt_allowed,
                    'has_negative_marks' => $request->has_negative_marks,
                    'negative_marks_per_question' => $request->negative_marks_per_question,
                    'has_section' => $request->has_section,
                    'non_section_details' => $request->non_section_details,
                    'number_of_sections' => ($request->has_section == 'no') ? 0 : $request->number_of_sections,
                    'section_details' => $request->section_details,
                    'question_marks_details' => $request->question_marks_details,
                    'total_positive_marks' => $request->total_positive_marks,
                    'total_negative_marks' => $request->total_negative_marks,

                    'total_questions_mcq' => $request->total_questions_mcq,
                    'total_marks_mcq' => $total_marks_mcq,
                    'total_questions_mca' => $request->total_questions_mca,
                    'total_marks_mca' => $total_marks_mca,
                    'total_questions_digit_numeric' => $request->total_questions_digit_numeric,
                    'total_marks_digit_numeric' => $total_marks_digit_numeric,
                    'total_questions_passage' => $request->total_questions_passage,
                    'total_marks_passage' => $total_marks_passage,
                    'total_questions_reasoning' => $request->total_questions_reasoning,
                    'total_marks_reasoning' => $total_marks_reasoning,
                    'total_questions_true_false' => $request->total_questions_true_false,
                    'total_marks_true_false' => $total_marks_true_false,
                    'total_questions_fill_in_the_blank' => $request->total_questions_fill_in_the_blank,
                    'total_marks_fill_in_the_blank' => $total_marks_fill_in_the_blank,
                    'status' => $request->status,
                    'positive_marks_per_question_mcq' => $positive_marks_per_question_mcq,
                    'negative_marks_per_question_mcq' => $negative_marks_per_question_mcq,
                    'positive_marks_per_question_mca' => $positive_marks_per_question_mca,
                    'negative_marks_per_question_mca' => $negative_marks_per_question_mca,
                    'positive_marks_per_question_digit_numeric' => $positive_marks_per_question_digit_numeric,
                    'negative_marks_per_question_digit_numeric' => $negative_marks_per_question_digit_numeric,
                    'positive_marks_per_question_passage' => $positive_marks_per_question_passage,
                    'negative_marks_per_question_passage' => $negative_marks_per_question_passage,
                    'positive_marks_per_question_reasoning' => $positive_marks_per_question_reasoning,
                    'negative_marks_per_question_reasoning' => $negative_marks_per_question_reasoning,
                    'positive_marks_per_question_true_false' => $positive_marks_per_question_true_false,
                    'negative_marks_per_question_true_false' => $negative_marks_per_question_true_false,
                    'positive_marks_per_question_fill_in_the_blank' => $positive_marks_per_question_fill_in_the_blank,
                    'negative_marks_per_question_fill_in_the_blank' => $negative_marks_per_question_fill_in_the_blank,
                    'status' => $request->status,
                    'cost_after_free_limit' => $request->cost_after_free_limit,
                    'cost_discount_after_free_limit' => $request->cost_discount_after_free_limit,
                    'cost_after_free_limit_discount' => $request->cost_after_free_limit_discount,
                    'final_cost_after_free_limit' => $request->cost_after_free_limit_discount,
                    'pdf_cost_after_free_limit' => $request->pdf_cost_after_free_limit,
                );




                if ($request->hasFile('image')) {
                    $testData['image'] = $request->image->store('tests');
                }


                $newTestData = $test->toArray();

                unset(
                    $newTestData['id'],
                    $newTestData['created_at'],
                    $newTestData['updated_at']
                );

                // overwrite edited values
                $newTestData = array_merge($newTestData, $testData);

                $newTestData['parent_test_id'] =
                    $test->parent_test_id ?: $test->id;

                $newTestData['version_number'] =
                    $test->version_number + 1;

                $newTestData['is_current_version'] = 1;

                $newTest = Test::create($newTestData);

                // mark old version inactive
                $test->update([
                    'is_current_version' => 0,
                ]);

                $incomingQuestionIds = [];

                foreach (json_decode($request->section_details, true) as $detail) {

                    foreach ($detail['section_question_ids'] as $questionId) {

                        $incomingQuestionIds[] = $questionId;
                    }
                }

                $incomingQuestionIds = array_unique($incomingQuestionIds);

                $questionMarks = collect(
                    json_decode($request->question_marks_details)
                )->keyBy('question_id');

                foreach ($incomingQuestionIds as $questionId) {

                    $markDetail = $questionMarks->get($questionId);

                    TestDetail::create([
                        'test_id' => $newTest->id,
                        'question_id' => $questionId,
                        'positive_marks' => $markDetail->positive_mark ?? null,
                        'negative_marks' => $markDetail->negative_mark ?? 0,
                    ]);
                }

                if ($test->generate_pdf == "yes") {
                    $this->generatePaperPdf($newTest->id);
                }


                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Test Update !',
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage() . '-' . $ex->getLine(),
                ]);
            }
        } else {
            DB::rollback();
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
            $test = Test::findOrFail($id);
            $test_package_ids = TestPackageDetail::where('test_id', $test->id)->pluck('test_package_id')->toArray();
            TestPackage::whereIn('id', $test_package_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_series_ids = TestSeriesDetail::where('test_id', $test->id)->pluck('test_series_id')->toArray();
            TestSeries::whereIn('id', $test_series_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            TestSeriesDetail::where('test_id', $test->id)->delete();
            TestPackageDetail::where('test_id', $test->id)->delete();
            TestDetail::where('test_id', $test->id)->delete();
            $test->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $test->name
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function appendTestSection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_level' => 'required',
            'language' => 'required',
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'competitive_commission' => 'required_if:exam_type,category_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            // 'competitive_topic' => 'required_if:exam_type,category_wise',
            'subject' => 'required_if:exam_type,board_wise|required_if:exam_type,course_wise',
            'paper_type' => 'required',
            'previous_year' => 'required_if:paper_type,previous_year',
            'master_question_item_count' => 'required|gte:0',
        ]);
        if ($validator->passes()) {
            try {
                $master_question_item_count = $request->master_question_item_count;
                $paper_type = $request->paper_type;
                $previous_year = array_values(array_filter(explode(',', $request->previous_year)));
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $subject = Subject::findOrFail($request->subject);
                    $mcq_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_choice')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $mca_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_answer')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $digit_numeric_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'digit_numeric')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $passage_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'passage')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $reasoningsubjective_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'reasoning_subjective')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $truefalse_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'true_false')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $fill_in_the_blank_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                } elseif ($request->exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $subject = Subject::findOrFail($request->subject);
                    $mcq_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_choice')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $mca_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_answer')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $digit_numeric_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'digit_numeric')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $passage_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'passage')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $reasoningsubjective_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'reasoning_subjective')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $truefalse_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'true_false')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $fill_in_the_blank_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                } else {
                    $competitive_commission_id = $request->competitive_commission;
                    $exam_category = ExamCategory::findOrFail($request->exam_category);
                    $competitive_topic_ids = array_values(array_filter(explode(',', $request->competitive_topic)));
                    $competitive_topics = CompetitiveTopic::whereIn('id', $competitive_topic_ids)->get();
                    $allChilds = array();
                    foreach ($competitive_topics as $competitive_topic) {
                        $allChilds[] = $competitive_topic->getAllChildren()->pluck('id')->toArray();
                        $allChilds = Arr::prepend($allChilds, $competitive_topic->id);
                    }
                    $all_competitive_topic_ids = array_unique(Arr::flatten($allChilds));

                    $mcq_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('question_type', 'multiple_choice')
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $mca_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'multiple_answer')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $digit_numeric_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'digit_numeric')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $passage_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'passage')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $reasoningsubjective_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'reasoning_subjective')
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $truefalse_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'true_false')
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $fill_in_the_blank_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('exam_category_id', $request->exam_category)
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('language', $request->language)
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                }
                return response()->json([
                    'success' => true,
                    'html' => view('admin.test.ajax.test-section')->with([
                        'mcq_questions_count' => $mcq_questions->count(),
                        'mca_questions_count' => $mca_questions->count(),
                        'digit_numeric_questions_count' => $digit_numeric_questions->count(),
                        'passage_questions_count' => $passage_questions->count(),
                        'reasoning_questions_count' => $reasoningsubjective_questions->count(),
                        'truefalse_questions_count' => $truefalse_questions->count(),
                        'fill_in_the_blank_questions_count' => $fill_in_the_blank_questions->count(),
                        'paper_type' => $paper_type,
                        'previous_years' => Arr::sort($previous_year),
                        'master_question_item_count' => (int) $master_question_item_count + 1,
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

    public function appendTestMasterQuestion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_level' => 'required',
            'language' => 'required',
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'competitive_commission' => 'required_if:exam_type,category_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            // 'competitive_topic' => 'required_if:exam_type,category_wise',
            'subject' => 'required_if:exam_type,board_wise|required_if:exam_type,course_wise',
            'paper_type' => 'required',
            'previous_year' => 'required_if:paper_type,previous_year',
            'master_question_item_count' => 'required|gte:0',
        ]);
        if ($validator->passes()) {
            try {
                $master_question_item_count = $request->master_question_item_count;
                $paper_type = $request->paper_type;
                $previous_year = array_values(array_filter(explode(',', $request->previous_year)));
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $subject = Subject::findOrFail($request->subject);
                    $mcq_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_choice')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $mca_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_answer')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $digit_numeric_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'digit_numeric')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $passage_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'passage')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $reasoningsubjective_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'reasoning_subjective')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $truefalse_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'true_false')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $fill_in_the_blank_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                } elseif ($request->exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $subject = Subject::findOrFail($request->subject);
                    $mcq_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_choice')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $mca_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_answer')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $digit_numeric_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'digit_numeric')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $passage_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'passage')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $reasoningsubjective_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'reasoning_subjective')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $truefalse_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'true_false')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $fill_in_the_blank_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                } else {
                    $competitive_commission_id = $request->competitive_commission;
                    $exam_category = ExamCategory::findOrFail($request->exam_category);
                    $competitive_topic_ids = array_values(array_filter(explode(',', $request->competitive_topic)));
                    $competitive_topics = CompetitiveTopic::whereIn('id', $competitive_topic_ids)->get();
                    $allChilds = array();
                    foreach ($competitive_topics as $competitive_topic) {
                        $allChilds[] = $competitive_topic->getAllChildren()->pluck('id')->toArray();
                        $allChilds = Arr::prepend($allChilds, $competitive_topic->id);
                    }
                    $all_competitive_topic_ids = array_unique(Arr::flatten($allChilds));

                    $mcq_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'multiple_choice')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $mca_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'multiple_answer')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $digit_numeric_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'digit_numeric')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $passage_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'passage')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $reasoningsubjective_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'reasoning_subjective')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $truefalse_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'true_false')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                    $fill_in_the_blank_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'fill_in_the_blank')
                        ->whereNotIn('id', explode(",", $request->question_ids))
                        ->where('exam_category_id', $request->exam_category)
                        ->where('test_level_id', $request->test_level)
                        ->where('language', $request->language)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->get();
                }
                return response()->json([
                    'success' => true,
                    'html' => view('admin.test.ajax.test-master-question')->with([
                        'mcq_questions_count' => $mcq_questions->count(),
                        'mca_questions_count' => $mca_questions->count(),
                        'digit_numeric_questions_count' => $digit_numeric_questions->count(),
                        'passage_questions_count' => $passage_questions->count(),
                        'reasoning_questions_count' => $reasoningsubjective_questions->count(),
                        'truefalse_questions_count' => $truefalse_questions->count(),
                        'fill_in_the_blank_questions_count' => $fill_in_the_blank_questions->count(),
                        'paper_type' => $paper_type,
                        'previous_years' => Arr::sort($previous_year),
                        'master_question_item_count' => (int) $master_question_item_count + 1,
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

    public function fetchtopicbycourse(Request $request)
    {
        if ($request->filled('id')) {
            try {
                $topic = Topic::where("course_id", $request->id)->where('disabled', 'no')->get();
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.topicoptions')->with('topics', $topic)->render(),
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

    public function fetchquestionbysubject(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'testlanguage' => 'required',
            'testlevel' => 'required',
            'subject' => 'required',
            'paper_type' => 'required',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
        ]);
        if ($validator->passes()) {
            try {
                $paper_type = $request->paper_type;
                $previous_year = $request->previous_year;
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $question = Question::where("course_id", $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $request->subject)
                        ->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('is_current_version', 1)
                        ->where('disabled', 'no')
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->where('year', $previous_year);
                        })->get();
                    $subject = Subject::where('course_id', $course->id)->where('semester_id', $semester->id)->where('id', $request->subject)->where('disabled', 'no')->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $question = Question::where("board_id", $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $request->subject)
                        ->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->where('year', $previous_year);
                        })->get();
                    $subject = Subject::where('board_id', $board->id)->where('grade_id', $grade->id)->where('id', $request->subject)->where('disabled', 'no')->get();
                }
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.questionoptions')->with('questions', $question)->render(),
                    'subjectoptions' => view('admin.ajax.subjectoptions')->with('subjects', $subject)->render()
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchquestionbysubjectfilter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'testlanguage' => 'required',
            'testlevel' => 'required',
            'question' => 'nullable|array',
            'subject' => 'nullable|integer',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $question = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->when($request->question, function ($query2, $questionids) {
                            return $query2->whereNotIn('id', $questionids);
                        })->when($request->subject, function ($query1, $id) {
                            return $query1->where('subject_id', $id);
                        })->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('is_current_version', 1)
                        ->where('disabled', 'no')
                        ->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $question = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->when($request->question, function ($query2, $questionids) {
                            return $query2->whereNotIn('id', $questionids);
                        })->when($request->subject, function ($query1, $id) {
                            return $query1->where('subject_id', $id);
                        })->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->get();
                }
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.questionoptions')->with('questions', $question)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchquestionbytopicfilter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'testlanguage' => 'required',
            'testlevel' => 'required',
            'topic' => 'nullable|integer',
            'question' => 'nullable|array',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $question = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->when($request->question, function ($query2, $questionids) {
                            return $query2->whereNotIn('id', $questionids);
                        })->when($request->topic, function ($query1, $id) {
                            return $query1->where('topic_id', $id);
                        })->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $question = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->when($request->question, function ($query2, $questionids) {
                            return $query2->whereNotIn('id', $questionids);
                        })->when($request->topic, function ($query1, $id) {
                            return $query1->where('topic_id', $id);
                        })->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->get();
                }
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.questionoptions')->with('questions', $question)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchquestionbytopic(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'testlanguage' => 'required',
            'testlevel' => 'required',
            'topic' => 'required',
            'paper_type' => 'required',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
        ]);
        if ($validator->passes()) {
            try {
                $paper_type = $request->paper_type;
                $previous_year = $request->previous_year;
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $question = Question::where("course_id", $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('topic_id', $request->topic)
                        ->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->where('year', $previous_year);
                        })->get();
                    $topic = Topic::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('id', $request->topic)
                        ->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $question = Question::where("board_id", $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('topic_id', $request->topic)
                        ->where('questionlanguage', $request->testlanguage)
                        ->where('test_level_id', $request->testlevel)
                        ->where('disabled', 'no')
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->where('year', $previous_year);
                        })->get();
                    $topic = Topic::where("board_id", $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('id', $request->topic)
                        ->where('disabled', 'no')
                        ->get();
                }
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.questionoptions')->with('questions', $question)->render(),
                    'topicoptions' => view('admin.ajax.topicoptions')->with('topics', $topic)->render()
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchsubjectnamebysubject(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'testlanguage' => 'required',
            'subject' => 'required'
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $subject = Subject::where('id', $request->subject)->where('course_id', $course->id)->where('semester_id', $semester->id)->where('disabled', 'no')->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $subject = Subject::where('id', $request->subject)->where('board_id', $board->id)->where('grade_id', $grade->id)->where('disabled', 'no')->get();
                }
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.randomsubjectquestionoptions')->with('subjects', $subject)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchtopicnamebytopic(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'testlanguage' => 'required',
            'topic' => 'required'
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $topic = Topic::where('id', $request->topic)->where('course_id', $course->id)->where('semester_id', $semester->id)->where('disabled', 'no')->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $topic = Topic::where('id', $request->topic)->where('board_id', $board->id)->where('grade_id', $grade->id)->where('disabled', 'no')->get();
                }
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.randomtopicquestionoptions')->with('topics', $topic)->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'msgCode' => '400',
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchquestionbyexamcategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'testlanguage' => 'required',
            'exam_category' => 'required',
            'testlevel' => 'required',
            'paper_type' => 'required',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
        ]);
        if ($validator->passes()) {
            try {
                $paper_type = $request->paper_type;
                $previous_year = $request->previous_year;
                $exam_category = ExamCategory::findOrFail($request->exam_category);
                $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds, $exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $questions = Question::whereIn("exam_category_id", $allchildcategories)
                    ->where('questionlanguage', $request->testlanguage)
                    ->where('test_level_id', $request->testlevel)
                    ->where('disabled', 'no')
                    ->where('is_current_version', 1)
                    ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                        return $query->where('has_year', 'yes')->where('year', $previous_year);
                    })->get();
                $years = array_filter(array_unique($questions->pluck('year')->toArray()));
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.questionoptions')->with([
                        'questions' => $questions
                    ])->render(),
                    'years' => view('admin.ajax.year-options')->with([
                        'years' => $years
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
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchTestPreviousYearsByExamType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'subject' => 'required_if:exam_type,board_wise|required_if:exam_type,course_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'competitive_topic' => 'required_if:exam_type,category_wise',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $subject = Subject::findOrFail($request->subject);
                    $all_prev_year_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('is_current_version', 1)
                        ->where('has_year', 'yes')
                        ->pluck('year')
                        ->toArray();
                } elseif ($request->exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $subject = Subject::findOrFail($request->subject);
                    $all_prev_year_questions = Question::where('board_id', $board->id)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('is_current_version', 1)
                        ->where('has_year', 'yes')
                        ->pluck('year')
                        ->toArray();
                } else {
                    $exam_category = ExamCategory::findOrFail($request->exam_category);
                    $competitive_topic_ids = array_values(array_filter(explode(',', $request->competitive_topic)));
                    $competitive_topics = CompetitiveTopic::whereIn('id', $competitive_topic_ids)->get();
                    $allChilds = array();
                    foreach ($competitive_topics as $competitive_topic) {
                        $allChilds[] = $competitive_topic->getAllChildren()->pluck('id')->toArray();
                        $allChilds = Arr::prepend($allChilds, $competitive_topic->id);
                    }
                    $all_competitive_topic_ids = array_unique(Arr::flatten($allChilds));
                    $all_prev_year_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('is_current_version', 1)
                        ->where('has_year', 'yes')
                        ->pluck('year')
                        ->toArray();
                }
                $all_prev_years = array_unique($all_prev_year_questions);
                return response()->json([
                    "success" => true,
                    "html" => view('admin.ajax.previous-year-options')->with([
                        'all_prev_years' => $all_prev_years,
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

    public function fetchQuestionTypeCountBySelection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_level' => 'required',
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'competitive_commission' => 'required_if:exam_type,category_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            // 'competitive_topic' => 'required_if:exam_type,category_wise',
            'subject' => 'required_if:exam_type,board_wise|required_if:exam_type,course_wise',
            'paper_type' => 'required',
            'previous_year' => 'required_if:paper_type,previous_year',
        ]);
        if ($validator->passes()) {
            try {
                $paper_type = $request->paper_type;
                $previous_year = array_values(array_filter(explode(',', $request->previous_year)));
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $subject = Subject::findOrFail($request->subject);
                    $mcq_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_choice')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $mca_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_answer')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $digit_numeric_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'digit_numeric')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $passage_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'passage')
                        ->where('is_current_version', 1)
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $reasoningsubjective_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'reasoning_subjective')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();

                    $truefalse_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'true_false')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $fill_in_the_blank_questions = Question::where('course_id', $course->id)
                        ->where('semester_id', $semester->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('test_level_id', $request->test_level)
                        ->where('is_current_version', 1)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                } elseif ($request->exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $subject = Subject::findOrFail($request->subject);
                    $mcq_questions = Question::where('board_id', $board->id)
                        ->where('is_current_version', 1)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_choice')
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $mca_questions = Question::where('board_id', $board->id)
                        ->where('is_current_version', 1)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'multiple_answer')
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $digit_numeric_questions = Question::where('board_id', $board->id)
                        ->where('is_current_version', 1)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'digit_numeric')
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $passage_questions = Question::where('board_id', $board->id)
                        ->where('is_current_version', 1)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'passage')
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $reasoningsubjective_questions = Question::where('board_id', $board->id)
                        ->where('is_current_version', 1)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'reasoning_subjective')
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $truefalse_questions = Question::where('board_id', $board->id)
                        ->where('is_current_version', 1)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'true_false')
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $fill_in_the_blank_questions = Question::where('board_id', $board->id)
                        ->where('is_current_version', 1)
                        ->where('grade_id', $grade->id)
                        ->where('subject_id', $subject->id)
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                } else {
                    $competitive_commission_id = $request->competitive_commission;
                    $exam_category = ExamCategory::findOrFail($request->exam_category);
                    $competitive_topic_ids = array_values(array_filter(explode(',', $request->competitive_topic)));
                    $competitive_topics = CompetitiveTopic::whereIn('id', $competitive_topic_ids)->get();
                    $allChilds = array();
                    foreach ($competitive_topics as $competitive_topic) {
                        $allChilds[] = $competitive_topic->getAllChildren()->pluck('id')->toArray();
                        $allChilds = Arr::prepend($allChilds, $competitive_topic->id);
                    }
                    $all_competitive_topic_ids = array_unique(Arr::flatten($allChilds));

                    $mcq_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('question_type', 'multiple_choice')
                        ->where('is_current_version', 1)
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('language', $request->language)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $mca_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('is_current_version', 1)
                        ->where('question_type', 'multiple_answer')
                        ->where('language', $request->language)
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $digit_numeric_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('is_current_version', 1)
                        ->where('question_type', 'digit_numeric')
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $passage_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('is_current_version', 1)
                        ->where('question_type', 'passage')
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $reasoningsubjective_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('is_current_version', 1)
                        ->where('question_type', 'reasoning_subjective')
                        ->where('language', $request->language)
                        ->where('test_level_id', $request->test_level)
                        ->where('exam_category_id', $request->exam_category)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $truefalse_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('is_current_version', 1)
                        ->where('question_type', 'true_false')
                        ->where('exam_category_id', $request->exam_category)
                        ->where('test_level_id', $request->test_level)
                        ->where('language', $request->language)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                    $fill_in_the_blank_questions = Question::when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                    })
                        ->where('is_current_version', 1)
                        ->where('question_type', 'fill_in_the_blank')
                        ->where('language', $request->language)
                        ->where('exam_category_id', $request->exam_category)
                        ->where('test_level_id', $request->test_level)
                        ->when($paper_type == 'normal', function ($query) {
                            return $query->where('has_year', 'no');
                        })
                        ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                            return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                        })->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                            $query->where(function ($q) use ($previous_year) {
                                $q->where('has_year', 'no')
                                    ->orWhere(function ($q) use ($previous_year) {
                                        $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                    });
                            });
                        })
                        ->get();
                }
                return response()->json([
                    "success" => true,
                    'mcq_questions' => $mcq_questions->count(),
                    'mca_questions' => $mca_questions->count(),
                    'digit_numeric_questions' => $digit_numeric_questions->count(),
                    'passage_questions' => $passage_questions->count(),
                    'reasoning_questions' => $reasoningsubjective_questions->count(),
                    'truefalse_questions' => $truefalse_questions->count(),
                    'fill_in_the_blank_questions' => $fill_in_the_blank_questions->count(),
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

    public function fetchquestionbyyearfilter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'year' => 'nullable',
            'exam_type' => 'required',
            'testlanguage' => 'required',
            'testlevel' => 'required',
            'exam_category' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $exam_category = ExamCategory::findOrFail($request->exam_category);
                $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds, $exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $questions = Question::when($request->year, function ($query, $year) {
                    $query->where('year', $year);
                })->whereIn("exam_category_id", $allchildcategories)
                    ->where('questionlanguage', $request->testlanguage)
                    ->where('test_level_id', $request->testlevel)
                    ->where('disabled', 'no')
                    ->where('is_current_version', 1)
                    ->get();
                return response()->json([
                    'msgCode' => '200',
                    'html' => view('admin.ajax.questionoptions')->with([
                        'questions' => $questions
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
                'msgCode' => '401',
                'msgText' => $validator->errors()->all(),
            ]);
        }
    }

    public function fetchtestsubjectsbyexamtype(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $subjects = Subject::where('course_id', $course->id)->where('semester_id', $semester->id)->where('disabled', 'no')->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $subjects = Subject::where('board_id', $board->id)->where('grade_id', $grade->id)->where('disabled', 'no')->get();
                }
                return response()->json([
                    "success" => true,
                    "html" => view('admin.ajax.subject-options')->with([
                        'subjects' => $subjects,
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

    public function fetchtesttopicsbyexamtype(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
        ]);
        if ($validator->passes()) {
            try {
                if ($request->exam_type == 'course_wise') {
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    $topics = Topic::where('course_id', $course->id)->where('semester_id', $semester->id)->where('disabled', 'no')->get();
                } else {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    $topics = Topic::where('board_id', $board->id)->where('grade_id', $grade->id)->where('disabled', 'no')->get();
                }
                return response()->json([
                    "success" => true,
                    "html" => view('admin.ajax.topic-options')->with([
                        'topics' => $topics,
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

    public function viewTestDetail($id)
    {
        try {
            $test = Test::where('id', $id)
                ->where('is_current_version', 1)
                ->firstOrFail();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.view-test-detail')->with([
                    'test' => $test,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function generatetestquestionsbyselectionsedit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'question_generated_by' => 'required',
            'language' => 'required',
            'exam_type' => 'required',
            'question_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'subject' => 'required_if:questioncategory,subjectwise',
            'topic' => 'required_if:questioncategory,topicwise',
            'competitive_commission' => 'required_if:exam_type,exam_category',
            'exam_category' => 'required_if:exam_type,exam_category',
            // 'competitive_topic' => 'required_if:exam_type,exam_category',
            'test_level' => 'required',
            'number_of_questions' => 'required',
            'paper_type' => 'required',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
        ]);
        if ($validator->passes()) {
            try {


                $test_level = TestLevel::findOrFail($request->test_level);
                $question_generated_by = $request->question_generated_by;
                $question_selected_ids_string = $request->question_selected_ids ?? null;
                $question_selected_ids = $idsArray = explode(',', $question_selected_ids_string);

                $language = $request->language;
                $exam_type = $request->exam_type;
                $paper_type = $request->paper_type;
                $previous_year = array_values(array_filter(explode(',', $request->previous_year)));
                $number_of_questions = json_decode($request->number_of_questions);
                if ($request->exam_type == 'course_wise') {
                    $university = University::findOrFail($request->university);
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    if ($question_generated_by == 'manual') {
                        $questions = Question::where('exam_type', $exam_type)
                            ->where('is_current_version', 1)
                            ->where("university_id", $university->id)
                            ->where("course_id", $course->id)
                            ->where("semester_id", $semester->id)
                            ->where('subject_id', $request->subject)
                            ->where('language', $language)
                            ->where('test_level_id', $test_level->id)
                            ->where('question_type', $request->question_type)
                            ->where('disabled', 'no')
                            ->when($paper_type == 'normal', function ($query) {
                                return $query->where('has_year', 'no');
                            })
                            ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                return $query->whereNotIn('id', $question_selected_ids);
                            })
                            ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                                return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                            })

                            ->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                                $query->where(function ($q) use ($previous_year) {
                                    $q->where('has_year', 'no')
                                        ->orWhere(function ($q) use ($previous_year) {
                                            $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                        });
                                });
                            })

                            // ->when($paper_type == 'normal_and_previous_year',function($query) use($previous_year){
                            //     return $query->where('has_year','no')->orWhere(function($query_1) use($previous_year){
                            //         $query_1->where('has_year','yes')->whereIn('year',$previous_year);
                            //     });
                            // })
                            ->get();
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    } else {
                        $questions = new Collection();
                        foreach ($number_of_questions as $number_of_question) {
                            $question_count = $number_of_question->number_of_question;
                            $question_type_normal_or_year = $number_of_question->question_type;
                            if ($paper_type == 'normal') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("university_id", $university->id)
                                    ->where("course_id", $course->id)
                                    ->where("semester_id", $semester->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'no')
                                    ->where('is_current_version', 1)
                                    ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                        return $query->whereNotIn('id', $question_selected_ids);
                                    })
                                    //->limit($question_count)
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'previous_year') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("university_id", $university->id)
                                    ->where("course_id", $course->id)
                                    ->where("semester_id", $semester->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'yes')
                                    ->where('year', $question_type_normal_or_year)
                                    ->where('is_current_version', 1)
                                    //->limit($question_count)
                                    ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                        return $query->whereNotIn('id', $question_selected_ids);
                                    })
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'normal_and_previous_year') {
                                if ($question_type_normal_or_year == 'normal') {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("university_id", $university->id)
                                        ->where("course_id", $course->id)
                                        ->where("semester_id", $semester->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'no')
                                        ->where('is_current_version', 1)
                                        //->limit($question_count)
                                        ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                            return $query->whereNotIn('id', $question_selected_ids);
                                        })
                                        ->inRandomOrder()
                                        ->get();
                                } else {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("university_id", $university->id)
                                        ->where("course_id", $course->id)
                                        ->where("semester_id", $semester->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'yes')
                                        ->where('is_current_version', 1)
                                        ->where('year', $question_type_normal_or_year)
                                        //->limit($question_count)
                                        ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                            return $query->whereNotIn('id', $question_selected_ids);
                                        })
                                        ->inRandomOrder()
                                        ->get();
                                }
                            }
                            $questions = $questions->merge($questions_list);
                        }
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    }
                } elseif ($request->exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    if ($question_generated_by == 'manual') {
                        $questions = Question::where('exam_type', $exam_type)
                            ->where("board_id", $board->id)
                            ->where("grade_id", $grade->id)
                            ->where('subject_id', $request->subject)
                            ->where('language', $language)
                            ->where('test_level_id', $test_level->id)
                            ->where('question_type', $request->question_type)
                            ->where('is_current_version', 1)
                            ->where('disabled', 'no')
                            ->when($paper_type == 'normal', function ($query) {
                                return $query->where('has_year', 'no');
                            })
                            ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                                return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                            })
                            ->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                                $query->where(function ($q) use ($previous_year) {
                                    $q->where('has_year', 'no')
                                        ->orWhere(function ($q) use ($previous_year) {
                                            $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                        });
                                });
                            })
                            ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                return $query->whereNotIn('id', $question_selected_ids);
                            })
                            ->get();
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    } else {
                        $questions = new Collection();
                        foreach ($number_of_questions as $number_of_question) {
                            $question_count = $number_of_question->number_of_question;
                            $question_type_normal_or_year = $number_of_question->question_type;
                            if ($paper_type == 'normal') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("board_id", $board->id)
                                    ->where("grade_id", $grade->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'no')
                                    ->where('is_current_version', 1)
                                    //->limit($question_count)
                                    ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                        return $query->whereNotIn('id', $question_selected_ids);
                                    })
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'previous_year') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("board_id", $board->id)
                                    ->where("grade_id", $grade->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'yes')
                                    ->where('year', $question_type_normal_or_year)
                                    ->where('is_current_version', 1)
                                    //->limit($question_count)
                                    ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                        return $query->whereNotIn('id', $question_selected_ids);
                                    })
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'normal_and_previous_year') {
                                if ($question_type_normal_or_year == 'normal') {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("board_id", $board->id)
                                        ->where("grade_id", $grade->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'no')
                                        ->where('is_current_version', 1)
                                        //->limit($question_count)
                                        ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                            return $query->whereNotIn('id', $question_selected_ids);
                                        })
                                        ->inRandomOrder()
                                        ->get();
                                } else {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("board_id", $board->id)
                                        ->where("grade_id", $grade->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'yes')
                                        ->where('year', $question_type_normal_or_year)
                                        ->where('is_current_version', 1)
                                        //->limit($question_count)
                                        ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                            return $query->whereNotIn('id', $question_selected_ids);
                                        })
                                        ->inRandomOrder()
                                        ->get();
                                }
                            }
                            $questions = $questions->merge($questions_list);
                        }
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    }
                } else {
                    $competitive_commission_id = $request->competitive_commission;
                    $exam_category = ExamCategory::findOrFail($request->exam_category);
                    $competitive_topic_ids = array_values(array_filter(explode(',', $request->competitive_topic)));
                    $competitive_topics = CompetitiveTopic::whereIn('id', $competitive_topic_ids)->get();
                    $allChilds = array();
                    foreach ($competitive_topics as $competitive_topic) {
                        $allChilds[] = $competitive_topic->getAllChildren()->pluck('id')->toArray();
                        $allChilds = Arr::prepend($allChilds, $competitive_topic->id);
                    }
                    $all_competitive_topic_ids = array_unique(Arr::flatten($allChilds));
                    if ($question_generated_by == 'manual') {
                        $questions = Question::where('exam_type', $exam_type)
                            ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                            })
                            ->whereNotIn('id', explode(",", $request->question_ids))
                            ->where('language', $language)
                            ->where('test_level_id', $test_level->id)
                            ->where('question_type', $request->question_type)
                            ->where('exam_category_id', $request->exam_category)
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->when($paper_type == 'normal', function ($query) {
                                return $query->where('has_year', 'no');
                            })
                            ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                                return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                            })
                            ->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                                $query->where(function ($q) use ($previous_year) {
                                    $q->where('has_year', 'no')
                                        ->orWhere(function ($q) use ($previous_year) {
                                            $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                        });
                                });
                            })
                            ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                return $query->whereNotIn('id', $question_selected_ids);
                            })
                            ->get();
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    } else {
                        $questions = new Collection();
                        foreach ($number_of_questions as $number_of_question) {
                            $question_count = $number_of_question->number_of_question;
                            $question_type_normal_or_year = $number_of_question->question_type;
                            if ($paper_type == 'normal') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                    })
                                    ->whereNotIn('id', explode(",", $request->question_ids))
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('exam_category_id', $request->exam_category)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'no')
                                    ->where('is_current_version', 1)
                                    //->limit($question_count)
                                    ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                        return $query->whereNotIn('id', $question_selected_ids);
                                    })
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'previous_year') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                    })
                                    ->whereNotIn('id', explode(",", $request->question_ids))
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'yes')
                                    ->where('exam_category_id', $request->exam_category)
                                    ->where('year', $question_type_normal_or_year)
                                    //->limit($question_count)
                                    ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                        return $query->whereNotIn('id', $question_selected_ids);
                                    })
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'normal_and_previous_year') {
                                if ($question_type_normal_or_year == 'normal') {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                            return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                        })
                                        ->where('language', $language)
                                        ->whereNotIn('id', explode(",", $request->question_ids))
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'no')
                                        ->where('exam_category_id', $request->exam_category)
                                        ->where('is_current_version', 1)
                                        //->limit($question_count)
                                        ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                            return $query->whereNotIn('id', $question_selected_ids);
                                        })
                                        ->inRandomOrder()
                                        ->get();
                                } else {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                            return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                        })
                                        ->where('language', $language)
                                        ->whereNotIn('id', explode(",", $request->question_ids))
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'yes')
                                        ->where('exam_category_id', $request->exam_category)
                                        ->where('year', $question_type_normal_or_year)
                                        ->where('is_current_version', 1)
                                        //->limit($question_count)
                                        ->when($question_selected_ids, function ($query) use ($question_selected_ids) {
                                            return $query->whereNotIn('id', $question_selected_ids);
                                        })
                                        ->inRandomOrder()
                                        ->get();
                                }
                            }
                            $questions = $questions->merge($questions_list);
                        }
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                            'all_competitive_topic_ids' => $all_competitive_topic_ids,

                        ]);
                    }
                }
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


    public function generatetestquestionsbyselections(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'question_generated_by' => 'required',
            'language' => 'required',
            'exam_type' => 'required',
            'question_type' => 'required',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'subject' => 'required_if:questioncategory,subjectwise',
            'topic' => 'required_if:questioncategory,topicwise',
            'competitive_commission' => 'required_if:exam_type,exam_category',
            'exam_category' => 'required_if:exam_type,exam_category',
            // 'competitive_topic' => 'required_if:exam_type,exam_category',
            'test_level' => 'required',
            'number_of_questions' => 'required',
            'paper_type' => 'required',
            'previous_year' => 'nullable|required_if:paper_type,previous_year',
        ]);
        if ($validator->passes()) {
            try {
                $test_level = TestLevel::findOrFail($request->test_level);
                $question_generated_by = $request->question_generated_by;
                $language = $request->language;
                $exam_type = $request->exam_type;
                $paper_type = $request->paper_type;
                $previous_year = array_values(array_filter(explode(',', $request->previous_year)));
                $number_of_questions = json_decode($request->number_of_questions);
                if ($request->exam_type == 'course_wise') {
                    $university = University::findOrFail($request->university);
                    $course = Course::findOrFail($request->course);
                    $semester = Semester::findOrFail($request->semester);
                    if ($question_generated_by == 'manual') {
                        $questions = Question::where('exam_type', $exam_type)
                            ->where("university_id", $university->id)
                            ->where("course_id", $course->id)
                            ->where("semester_id", $semester->id)
                            ->where('subject_id', $request->subject)
                            ->where('language', $language)
                            ->where('test_level_id', $test_level->id)
                            ->where('question_type', $request->question_type)
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->when($paper_type == 'normal', function ($query) {
                                return $query->where('has_year', 'no');
                            })
                            ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                                return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                            })
                            ->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                                $query->where(function ($q) use ($previous_year) {
                                    $q->where('has_year', 'no')
                                        ->orWhere(function ($q) use ($previous_year) {
                                            $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                        });
                                });
                            })
                            ->get();
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    } else {
                        $questions = new Collection();
                        foreach ($number_of_questions as $number_of_question) {
                            $question_count = $number_of_question->number_of_question;
                            $question_type_normal_or_year = $number_of_question->question_type;
                            if ($paper_type == 'normal') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("university_id", $university->id)
                                    ->where("course_id", $course->id)
                                    ->where("semester_id", $semester->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'no')
                                    ->where('is_current_version', 1)
                                    ->limit($question_count)
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'previous_year') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("university_id", $university->id)
                                    ->where("course_id", $course->id)
                                    ->where("semester_id", $semester->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'yes')
                                    ->where('is_current_version', 1)
                                    ->where('year', $question_type_normal_or_year)
                                    ->limit($question_count)
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'normal_and_previous_year') {
                                if ($question_type_normal_or_year == 'normal') {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("university_id", $university->id)
                                        ->where("course_id", $course->id)
                                        ->where("semester_id", $semester->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'no')
                                        ->where('is_current_version', 1)
                                        ->limit($question_count)
                                        ->inRandomOrder()
                                        ->get();
                                } else {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("university_id", $university->id)
                                        ->where("course_id", $course->id)
                                        ->where("semester_id", $semester->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'yes')
                                        ->where('is_current_version', 1)
                                        ->where('year', $question_type_normal_or_year)
                                        ->limit($question_count)
                                        ->inRandomOrder()
                                        ->get();
                                }
                            }
                            $questions = $questions->merge($questions_list);
                        }
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    }
                } elseif ($request->exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board);
                    $grade = Grade::findOrFail($request->grade);
                    if ($question_generated_by == 'manual') {
                        $questions = Question::where('exam_type', $exam_type)
                            ->where("board_id", $board->id)
                            ->where("grade_id", $grade->id)
                            ->where('subject_id', $request->subject)
                            ->where('language', $language)
                            ->where('test_level_id', $test_level->id)
                            ->where('question_type', $request->question_type)
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->when($paper_type == 'normal', function ($query) {
                                return $query->where('has_year', 'no');
                            })
                            ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                                return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                            })
                            ->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                                $query->where(function ($q) use ($previous_year) {
                                    $q->where('has_year', 'no')
                                        ->orWhere(function ($q) use ($previous_year) {
                                            $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                        });
                                });
                            })
                            ->get();
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    } else {
                        $questions = new Collection();
                        foreach ($number_of_questions as $number_of_question) {
                            $question_count = $number_of_question->number_of_question;
                            $question_type_normal_or_year = $number_of_question->question_type;
                            if ($paper_type == 'normal') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("board_id", $board->id)
                                    ->where("grade_id", $grade->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'no')
                                    ->where('is_current_version', 1)
                                    ->limit($question_count)
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'previous_year') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->where("board_id", $board->id)
                                    ->where("grade_id", $grade->id)
                                    ->where('subject_id', $request->subject)
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'yes')
                                    ->where('is_current_version', 1)
                                    ->where('year', $question_type_normal_or_year)
                                    ->limit($question_count)
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'normal_and_previous_year') {
                                if ($question_type_normal_or_year == 'normal') {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("board_id", $board->id)
                                        ->where("grade_id", $grade->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'no')
                                        ->where('is_current_version', 1)
                                        ->limit($question_count)
                                        ->inRandomOrder()
                                        ->get();
                                } else {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->where("board_id", $board->id)
                                        ->where("grade_id", $grade->id)
                                        ->where('subject_id', $request->subject)
                                        ->where('language', $language)
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'yes')
                                        ->where('is_current_version', 1)
                                        ->where('year', $question_type_normal_or_year)
                                        ->limit($question_count)
                                        ->inRandomOrder()
                                        ->get();
                                }
                            }
                            $questions = $questions->merge($questions_list);
                        }
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    }
                } else {
                    $competitive_commission_id = $request->competitive_commission;
                    $exam_category = ExamCategory::findOrFail($request->exam_category);
                    $competitive_topic_ids = array_values(array_filter(explode(',', $request->competitive_topic)));
                    $competitive_topics = CompetitiveTopic::whereIn('id', $competitive_topic_ids)->get();
                    $allChilds = array();
                    foreach ($competitive_topics as $competitive_topic) {
                        $allChilds[] = $competitive_topic->getAllChildren()->pluck('id')->toArray();
                        $allChilds = Arr::prepend($allChilds, $competitive_topic->id);
                    }
                    $all_competitive_topic_ids = array_unique(Arr::flatten($allChilds));
                    if ($question_generated_by == 'manual') {
                        $questions = Question::where('exam_type', $exam_type)
                            ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                            })
                            ->whereNotIn('id', explode(",", $request->question_ids))
                            ->where('language', $language)
                            ->where('test_level_id', $test_level->id)
                            ->where('question_type', $request->question_type)
                            ->where('exam_category_id', $request->exam_category)
                            ->where('disabled', 'no')
                            ->where('is_current_version', 1)
                            ->when($paper_type == 'normal', function ($query) {
                                return $query->where('has_year', 'no');
                            })
                            ->when($paper_type == 'previous_year', function ($query) use ($previous_year) {
                                return $query->where('has_year', 'yes')->whereIn('year', $previous_year);
                            })
                            ->when($paper_type == 'normal_and_previous_year', function ($query) use ($previous_year) {
                                $query->where(function ($q) use ($previous_year) {
                                    $q->where('has_year', 'no')
                                        ->orWhere(function ($q) use ($previous_year) {
                                            $q->where('has_year', 'yes')->whereIn('year', $previous_year);
                                        });
                                });
                            })
                            ->get();
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                        ]);
                    } else {
                        $questions = new Collection();
                        foreach ($number_of_questions as $number_of_question) {
                            $question_count = $number_of_question->number_of_question;
                            $question_type_normal_or_year = $number_of_question->question_type;
                            if ($paper_type == 'normal') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                    })
                                    ->whereNotIn('id', explode(",", $request->question_ids))
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('exam_category_id', $request->exam_category)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'no')
                                    ->where('is_current_version', 1)
                                    ->limit($question_count)
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'previous_year') {
                                $questions_list = Question::where('exam_type', $exam_type)
                                    ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                        return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                    })
                                    ->whereNotIn('id', explode(",", $request->question_ids))
                                    ->where('language', $language)
                                    ->where('test_level_id', $test_level->id)
                                    ->where('question_type', $request->question_type)
                                    ->where('disabled', 'no')
                                    ->where('has_year', 'yes')
                                    ->where('exam_category_id', $request->exam_category)
                                    ->where('year', $question_type_normal_or_year)
                                    ->where('is_current_version', 1)
                                    ->limit($question_count)
                                    ->inRandomOrder()
                                    ->get();
                            }
                            if ($paper_type == 'normal_and_previous_year') {
                                if ($question_type_normal_or_year == 'normal') {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                            return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                        })
                                        ->where('language', $language)
                                        ->whereNotIn('id', explode(",", $request->question_ids))
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'no')
                                        ->where('exam_category_id', $request->exam_category)
                                        ->where('is_current_version', 1)
                                        ->limit($question_count)
                                        ->inRandomOrder()
                                        ->get();
                                } else {
                                    $questions_list = Question::where('exam_type', $exam_type)
                                        ->when(!empty($all_competitive_topic_ids), function ($query) use ($all_competitive_topic_ids) {
                                            return $query->whereIn('competitive_topic_id', $all_competitive_topic_ids);
                                        })
                                        ->where('language', $language)
                                        ->whereNotIn('id', explode(",", $request->question_ids))
                                        ->where('test_level_id', $test_level->id)
                                        ->where('question_type', $request->question_type)
                                        ->where('disabled', 'no')
                                        ->where('has_year', 'yes')
                                        ->where('exam_category_id', $request->exam_category)
                                        ->where('year', $question_type_normal_or_year)
                                        ->where('is_current_version', 1)
                                        ->limit($question_count)
                                        ->inRandomOrder()
                                        ->get();
                                }
                            }
                            $questions = $questions->merge($questions_list);
                        }
                        return response()->json([
                            'success' => true,
                            'html' => view('admin.ajax.questionoptions')->with('questions', $questions)->render(),
                            'questions_count' => $questions->count(),
                            'all_competitive_topic_ids' => $all_competitive_topic_ids,

                        ]);
                    }
                }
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

    public function generatetestsidepanelquestionslist(Request $request)
    {
        try {
            $mcq_questions = array_values(array_filter(explode(',', $request->mcq_questions)));
            $mca_questions = array_values(array_filter(explode(',', $request->mca_questions)));
            $digit_numeric_questions = array_values(array_filter(explode(',', $request->digit_numeric_questions)));
            $passage_questions = array_values(array_filter(explode(',', $request->passage_questions)));
            $reasoning_questions = array_values(array_filter(explode(',', $request->reasoning_questions)));
            $true_false_questions = array_values(array_filter(explode(',', $request->true_false_questions)));
            $mcq_question_lists = Question::whereIn('id', $mcq_questions)->where('disabled', 'no')->get();
            $mca_question_lists = Question::whereIn('id', $mca_questions)->where('disabled', 'no')->get();
            $digit_numeric_question_lists = Question::whereIn('id', $digit_numeric_questions)->where('disabled', 'no')->get();
            $passage_question_lists = Question::whereIn('id', $passage_questions)->where('disabled', 'no')->get();
            $reasoning_question_lists = Question::whereIn('id', $reasoning_questions)->where('disabled', 'no')->get();
            $true_false_question_lists = Question::whereIn('id', $true_false_questions)->where('disabled', 'no')->get();
            return response()->json([
                'success' => true,
                'html' => view('admin.ajax.test-side-panel-questions-list')->with([
                    'mcq_question_lists' => $mcq_question_lists,
                    'mca_question_lists' => $mca_question_lists,
                    'digit_numeric_question_lists' => $digit_numeric_question_lists,
                    'passage_question_lists' => $passage_question_lists,
                    'reasoning_question_lists' => $reasoning_question_lists,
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

    public function examPaperPdf($test_id)
    {
        $testData = Test::with('test_details')->findOrFail($test_id);
        $testmarks = TestDetail::where('test_id', $test_id)
            ->get()
            ->keyBy('question_id');

        $section_details = $testData->section_details
            ? json_decode($testData->section_details, true)
            : [];


        $directory = 'public/test-paper-pdf';
        $fileName = "test-paper-{$test_id}.pdf";
        $path = "{$directory}/{$fileName}";

        $pdfPath = storage_path("app/{$directory}/{$fileName}");

        $fontPath = storage_path('fonts');


        // CREATE DIRECTORY
        if (!Storage::exists($directory)) {
            Storage::makeDirectory($directory);
        }

        // DELETE OLD FILE
        if (file_exists($pdfPath)) {
            unlink($pdfPath);
        }

        // ============================
        // LOAD VIEW HTML
        // ============================
        $html = View::make('admin.test.test-pdf', [
            'testData' => $testData,
            'section_details' => $section_details,
            'testmarks' => $testmarks
        ])->render();

        // ============================
        // MPDF CONFIG
        // ============================
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $defaultFontConfig = (new FontVariables())->getDefaults();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'arial', // English default
            'fontDir' => array_merge(
                (new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'],
                [$fontPath]
            ),
            'fontdata' => (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'] + [
                'nirmala' => [
                    'R' => 'Nirmala.ttf',
                    // optionally: 'B' => 'Nirmala-Bold.ttf', 'I' => 'Nirmala-Italic.ttf'
                ],
            ],
        ]);

        $mpdf->WriteHTML($html);

        // SAVE PDF (ABSOLUTE PATH)
        $mpdf->Output($pdfPath, \Mpdf\Output\Destination::FILE);

        // ============================
        // OPEN IN BROWSER
        // ============================
        return redirect(asset("storage/test-paper-pdf/{$fileName}"));
    }


    public function generatePaperPdf($test_id)
    {

        $testData = Test::with('test_details')->findOrFail($test_id);

        $testmarks = TestDetail::where('test_id', $test_id)
            ->get()
            ->keyBy('question_id');

        $section_details = $testData->section_details
            ? json_decode($testData->section_details, true)
            : [];

        $directory = 'public/test-paper-pdf';
        $fileName = "test-paper-{$test_id}.pdf";
        $path = "{$directory}/{$fileName}";
        $pdfPath = storage_path("app/{$directory}/{$fileName}");

        // ============================
        // CREATE DIRECTORY
        // ============================
        if (!Storage::exists($directory)) {
            Storage::makeDirectory($directory);
        }

        // ============================
        // DELETE OLD FILE
        // ============================
        if (file_exists($pdfPath)) {
            unlink($pdfPath);
        }

        // ✅ Font folder path
        $fontPath = storage_path('fonts');

        // ============================
        // LOAD VIEW HTML
        // ============================
        $html = View::make('admin.test.test-pdf', [
            'testData' => $testData,
            'section_details' => $section_details,
            'testmarks' => $testmarks
        ])->render();

        if (!file_exists(storage_path('app/mpdf-temp'))) {
            mkdir(storage_path('app/mpdf-temp'), 0777, true);
        }
        // ============================
        // MPDF CONFIG (FINAL)
        // ============================
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',

            // ✅ Default Hindi font
            'default_font' => 'notodeva',

            'tempDir' => storage_path('app/mpdf-temp'), // ✅ MUST ADD
            // ✅ Font directory
            'fontDir' => array_merge(
                (new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'],
                [$fontPath]
            ),

            // ✅ Font setup (IMPORTANT)
            'fontdata' => (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'] + [
                'notodeva' => [
                    'R' => 'NotoSansDevanagari-Regular.ttf',
                ],
            ],
        ]);

        // ✅ AUTO LANGUAGE DETECTION (IMPORTANT)
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;

        // ✅ Better rendering
        $mpdf->useSubstitutions = true;

        // ============================
        // OPTIONAL WATERMARK
        // ============================
        $mpdf->SetWatermarkText('THE EXAM TIME');
        $mpdf->showWatermarkText = true;
        $mpdf->watermarkTextAlpha = 0.03;


        // ============================
        // LOAD HTML
        // ============================
        $mpdf->WriteHTML($html);

        // ============================
        // OUTPUT PDF
        // ============================

        // ============================
        // SAVE PDF (NO CHANGE)
        // ============================
        $mpdf->Output($pdfPath, \Mpdf\Output\Destination::FILE);

        return $path; // optional (if you need URL)
    }

    public function previewPaperPdf()
    {
        $test_id = 1579;

        $testData = Test::with('test_details')->findOrFail($test_id);

        $testmarks = TestDetail::where('test_id', $test_id)
            ->get()
            ->keyBy('question_id');

        $section_details = $testData->section_details
            ? json_decode($testData->section_details, true)
            : [];

        // ✅ Font folder path
        $fontPath = storage_path('fonts');

        // ============================
        // LOAD VIEW HTML
        // ============================
        $html = View::make('admin.test.test-pdf', [
            'testData' => $testData,
            'section_details' => $section_details,
            'testmarks' => $testmarks
        ])->render();

        // ============================
        // MPDF CONFIG (FINAL)
        // ============================
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',

            // ✅ Default Hindi font
            'default_font' => 'notodeva',

            // ✅ Font directory
            'fontDir' => array_merge(
                (new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'],
                [$fontPath]
            ),

            // ✅ Font setup (IMPORTANT)
            'fontdata' => (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'] + [
                'notodeva' => [
                    'R' => 'NotoSansDevanagari-Regular.ttf',
                ],
            ],
        ]);

        // ✅ AUTO LANGUAGE DETECTION (IMPORTANT)
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;

        // ✅ Better rendering
        $mpdf->useSubstitutions = true;

        // ============================
        // OPTIONAL WATERMARK
        // ============================
        $mpdf->SetWatermarkText('THE EXAM TIME');
        $mpdf->showWatermarkText = true;
        $mpdf->watermarkTextAlpha = 0.03;

        // ============================
        // LOAD HTML
        // ============================
        $mpdf->WriteHTML($html);

        // ============================
        // OUTPUT PDF
        // ============================
        return $mpdf->Output('test-preview.pdf', \Mpdf\Output\Destination::INLINE);
    }

    public function getallpdftest()
    {
        $new = [];

        $testDatas = Test::where('generate_pdf', 'yes')
            ->where('is_current_version', 1)
            ->latest()
            ->get();

        foreach ($testDatas as $test) {
            $path = "test-paper-pdf/test-paper-{$test->id}.pdf";

            if (!Storage::exists($path)) {
                $new[] = $test->id;
            }
        }

        // Take only 50 IDs
        $new = array_slice($new, 0, 50);

        foreach ($new as $testId) {
            $this->generatePaperPdf($testId);
        }

        return response()->json([
            'total' => count($testDatas),
            'generated' => count($new),
            'ids' => $new
        ]);
    }


}