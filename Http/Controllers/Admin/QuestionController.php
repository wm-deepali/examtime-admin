<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\Course;
use App\ExamCategory;
use App\Grade;
use App\Http\Controllers\Controller;
use App\Imports\QuestionsImport;
use App\Question;
use App\QuestionDetail;
use App\Semester;
use App\Subject;
use App\Teacher;
use App\TeacherQuestionPayment;
use App\Test;
use App\TestDetail;
use App\TestLevel;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSeries;
use App\TestSeriesDetail;
use App\Topic;
use App\University;
use App\User;
use App\RejectedQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPHtmlParser\Dom;
use Illuminate\Support\Arr;
class QuestionController extends Controller
{
    public function index(Request $request)
    {
        try {
            if ($request->ajax()) {
                $filter_type = $request->filter_type;
                $search = $request->search;
                $exam_type = $request->exam_type;
                if ($exam_type == 'course_wise') {
                    $exam_category = Null;
                    $board = Null;
                    $grade = Null;
                    $course = $request->course;
                    $subject = $request->subject;
                    $topic = $request->topic;
                } elseif ($exam_type == 'category_wise') {
                    $exam_category = $request->exam_category;
                    $board = Null;
                    $grade = Null;
                    $course = Null;
                    $subject = Null;
                    $topic = Null;
                } elseif ($exam_type == 'board_wise') {
                    $exam_category = Null;
                    $board = $request->board;
                    $grade = $request->grade;
                    $course = Null;
                    $subject = $request->subject;
                    $topic = $request->topic;
                } else {
                    $exam_category = Null;
                    $board = Null;
                    $grade = Null;
                    $course = Null;
                    $subject = Null;
                    $topic = Null;
                }
                $question_type = $request->question_type;
                $language = $request->language;
                $from_date = $request->from_date;
                $to_date = $request->to_date;
                $type = $request->type;
                $year = $request->type == "previous_year" ? $request->year : "";

                $questions = Question::where('marked_for_approval', 'yes')->where('is_approved', 'yes')->when($search, function ($query0, $search) {
                    return $query0->where('question', 'like', "%{$search}%");
                })
                    ->when($exam_type, function ($query0, $exam_type) {
                        return $query0->where('exam_type', $exam_type);
                    })->when($course, function ($query1, $course_id) {
                        return $query1->where('course_id', $course_id);
                    })->when($subject, function ($query2, $subject_id) {
                        return $query2->where('subject_id', $subject_id);
                    })->when($topic, function ($query3, $topic_id) {
                        return $query3->where('topic_id', $topic_id);
                    })->when($question_type, function ($query4, $question_type) {
                        return $query4->where('question_type', $question_type);
                    })->when($language, function ($query5, $language) {
                        return $query5->where('language', $language);
                    })->when($exam_category, function ($query6, $exam_category_id) {

                        return $query6->where(function ($query22) use ($exam_category_id) {
                            $query22->where('exam_category_id', $exam_category_id)
                                ->orWhere('competitive_commission_id', $exam_category_id);
                        });


                        //  ('competitive_commission_id',$exam_category_id)->orWhere('competitive_commission_id', $exam_category_id);
    
                    })->when($board, function ($query7, $board_id) {
                        return $query7->where('board_id', $board_id);
                    })->when($grade, function ($query8, $grade_id) {
                        return $query8->where('grade_id', $grade_id);
                    })->when($from_date, function ($query9, $start_date) {
                        return $query9->whereDate('created_at', '>=', $start_date);
                    })->when($to_date, function ($query10, $end_date) {
                        return $query10->whereDate('created_at', '<=', $end_date);
                    })->when($type, function ($query11, $type) {
                        return $query11->where('has_year', '=', $type == "normal" ? "no" : "yes");
                    })->when($year, function ($query12, $year) {
                        return $query12->where('year', $year);
                    })->latest()->paginate(10);
                return view('admin.question.ajax.manage-questions')->with([
                    'questions' => $questions,
                    'filter_type' => $filter_type,
                ]);
            } else {
                $courses = Course::all();
                $boards = Board::all();
                $exam_categories = ExamCategory::whereNull('parent_id')->get();
                $exam_commissions = ExamCategory::with('competitive_commission')->whereNull('parent_id')->groupBy('competitive_commission_id')->get();

                if ($request->type == 'academics') {
                    $questions = Question::where('is_current_version', 1)->latest()->where('marked_for_approval', 'yes')->where('is_approved', 'yes')->where('exam_type', 'board_wise')->paginate(10);
                    $filter_type = $request->type;
                } elseif ($request->type == 'university') {
                    $questions = Question::where('is_current_version', 1)->latest()->where('marked_for_approval', 'yes')->where('is_approved', 'yes')->where('exam_type', 'course_wise')->paginate(10);
                    $filter_type = $request->type;
                } elseif ($request->type == 'competitive') {
                    $questions = Question::where('is_current_version', 1)->where('marked_for_approval', 'yes')->where('is_approved', 'yes')->where('exam_type', 'category_wise')->latest()->paginate(10);
                    $filter_type = $request->type;
                } else {
                    return redirect(route('admin.manage-question.index', 'type=academics'));
                }
                return view('admin.question.manage-questions')->with([
                    'courses' => $courses,
                    'boards' => $boards,
                    'exam_categories' => $exam_categories,
                    'questions' => $questions,
                    'filter_type' => $filter_type,
                    'exam_commissions' => $exam_commissions,
                ]);
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function create(Request $request)
    {
        // $question = 'What is the @BLANK@ of the @BLANK@ in the @BLANK@';
        // $blank_count = substr_count($question,'@BLANK@');
        // dump($blank_count);
        // $replaced = preg_replace('/@BLANK@/', 'ANSWER1', $question, 1);
        // dump($replaced);
        // dd($question);
        $filter_type = $request->type;
        $universities = University::all();
        $boards = Board::all();
        if ($filter_type == 'academics') {
            $test_levels = TestLevel::where('exam_type', 'board_wise')->get();
        } elseif ($filter_type == 'university') {
            $test_levels = TestLevel::where('exam_type', 'course_wise')->get();
        } elseif ($filter_type == 'competitive') {
            $test_levels = TestLevel::where('exam_type', 'category_wise')->get();
        } else {
            return redirect(route('admin.manage-question.index', 'type=academics'));
        }
        $competitive_commissions = CompetitiveCommission::all();
        return view('admin.question.add-questions')->with([
            'universities' => $universities,
            'boards' => $boards,
            'test_levels' => $test_levels,
            'competitive_commissions' => $competitive_commissions,
            'filter_type' => $filter_type,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'question_created_for' => 'required',
            'competitive_commission' => 'required_if:exam_type,category_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'competitive_topic' => 'required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'subject' => 'required_if:exam_type,course_wise,board_wise',
            'topic' => 'nullable',
            'level' => 'required',
            'has_year' => 'required',
            'year' => 'nullable|required_if:has_year,yes|digits:4',
            'question_type' => 'required',
            'language' => 'required',
            'status' => 'required',
            'has_instruction' => 'required',
            'instruction' => 'required_if:has_instruction,yes',
            'has_option_e' => 'required',
            'option_e' => 'required_if:has_option_e,yes',
            'has_solution' => 'required',
            'solution' => 'required_if:has_solution,yes',
            'image' => 'nullable|image',
            'question' => 'required',
            'single_answer' => 'required_if:question_type,multiple_choice',
            'single_option_a' => 'required_if:question_type,multiple_choice',
            'single_option_b' => 'required_if:question_type,multiple_choice',
            'single_option_c' => 'required_if:question_type,multiple_choice',
            'single_option_d' => 'required_if:question_type,multiple_choice',
            'multiple_answer' => 'required_if:question_type,multiple_answer',
            'multiple_option_a' => 'required_if:question_type,multiple_answer',
            'multiple_option_b' => 'required_if:question_type,multiple_answer',
            'multiple_option_c' => 'required_if:question_type,multiple_answer',
            'multiple_option_d' => 'required_if:question_type,multiple_answer',
            'digit_numeric_answer' => 'required_if:question_type,digit_numeric',
            'true_false_answer' => 'required_if:question_type,true_false',
            'fill_in_the_blank_answer' => 'required_if:question_type,fill_in_the_blank',
            'passage_question_type' => 'required_if:question_type,passage',
            'true_false_passage_question' => 'required_if:passage_question_type,true_false',
            'true_false_passage_answer' => 'required_if:passage_question_type,true_false',
            'multiple_choice_passage_question' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_answer' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_a' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_b' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_c' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_d' => 'required_if:passage_question_type,multiple_choice',
            'reasoning_subjective_passage_question' => 'required_if:passage_question_type,reasoning_subjective',
            'answer_format' => 'required_if:question_type,practical_assignment|required_if:question_type,reasoning_subjective|required_if:passage_question_type,reasoning_subjective',
        ]);
        if ($request->question_type == 'multiple_choice') {
            $validator->sometimes(['single_answer'], ['required_if:question_type,multiple_choice|nullable', Rule::in(['a', 'b', 'c', 'd', 'A', 'B', 'C', 'D'])], function ($request) {
                return $request->has_option_e != 'yes';
            });
            $validator->sometimes(['single_answer'], ['required_if:question_type,multiple_choice|nullable', Rule::in(['a', 'b', 'c', 'd', 'e', 'A', 'B', 'C', 'D', 'E'])], function ($request) {
                return $request->has_option_e == 'yes';
            });
        }

        $validator->after(function ($validator) use ($request) {
            if ($request->question_type == 'multiple_answer') {
                if ($request->has_option_e == 'yes') {
                    $collection = collect(['a', 'b', 'c', 'd', 'e', 'A', 'B', 'C', 'D', 'E']);
                    $answer = collect(explode(',', $request->multiple_answer));
                    for ($i = 0; $i < count($answer); $i++) {
                        if (!$collection->contains($answer[$i])) {
                            $validator->errors()->add('multiple_answer', 'Answer is not valid');
                        }
                    }
                } else {
                    $collection = collect(['a', 'b', 'c', 'd', 'A', 'B', 'C', 'D']);
                    $answer = collect(explode(',', $request->multiple_answer));
                    for ($i = 0; $i < count($answer); $i++) {
                        if (!$collection->contains($answer[$i])) {
                            $validator->errors()->add('multiple_answer', 'Answer is not valid');
                        }
                    }
                }
            }
            if ($request->question_type == 'digit_numeric') {
                $answer = explode('|', $request->digit_numeric_answer);
                for ($i = 0; $i < count($answer); $i++) {
                    if (!is_numeric($answer[$i])) {
                        $validator->errors()->add('digit_numeric_answer', 'Answer Should be numeric');
                    }
                }
            }
            if ($request->question_type == 'fill_in_the_blank') {
                $question = $request->question;
                $answer_count = substr_count($question, '#BLANK#');
                // $replaced = preg_replace('/#BLANK#/', 'ANSWER1', $question, 1);
                if ($answer_count == 0) {
                    $validator->errors()->add('question', 'Question should contain atleast 1 blank to fill');
                }
                $answer = explode(',', $request->fill_in_the_blank_answer);
                if ($answer_count != count($answer)) {
                    $validator->errors()->add('fill_in_the_blank_answer', 'Number of Blanks and answers should be equal');
                }
            }
        });
        if ($validator->passes()) {
            try {
                DB::beginTransaction();
                $data = array(
                    'exam_type' => $request->exam_type,
                    'question_created_for' => $request->question_created_for,
                    'competitive_commission_id' => $request->competitive_commission ?? Null,
                    'exam_category_id' => $request->exam_category ?? Null,
                    'competitive_topic_id' => $request->competitive_topic ?? Null,
                    'board_id' => $request->board ?? Null,
                    'grade_id' => $request->grade ?? Null,
                    'university_id' => $request->university ?? Null,
                    'course_id' => $request->course ?? Null,
                    'semester_id' => $request->semester ?? Null,
                    'subject_id' => $request->subject ?? Null,
                    'topic_id' => $request->topic ?? Null,
                    'test_level_id' => $request->level,
                    'has_year' => $request->has_year,
                    'year' => $request->year,
                    'has_instruction' => $request->has_instruction,
                    'has_option_e' => $request->has_option_e,
                    'option_e' => ($request->has_option_e == 'yes') ? $request->option_e : null,
                    'has_solution' => $request->has_solution,
                    'question_type' => $request->question_type,
                    'language' => $request->language,
                    'instruction' => $request->instruction,
                    'solution' => $request->solution,
                    'question' => $request->question,
                    'passage_question_type' => $request->passage_question_type,
                    'teacher_id' => Null,
                    'marked_for_approval' => 'yes',
                    'is_approved' => 'yes',
                    'approval_date' => now(),
                    'payment_status' => 'paid',
                    'status' => $request->status,
                );
                $data['answer'] = Null;
                $data['option_a'] = Null;
                $data['option_b'] = Null;
                $data['option_c'] = Null;
                $data['option_d'] = Null;
                $data['answer_format'] = Null;
                if ($request->question_type == 'multiple_choice') {
                    $data['answer'] = strtoupper($request->single_answer);
                    $data['option_a'] = $request->single_option_a;
                    $data['option_b'] = $request->single_option_b;
                    $data['option_c'] = $request->single_option_c;
                    $data['option_d'] = $request->single_option_d;
                } elseif ($request->question_type == 'multiple_answer') {
                    $data['answer'] = strtoupper($request->multiple_answer);
                    $data['option_a'] = $request->multiple_option_a;
                    $data['option_b'] = $request->multiple_option_b;
                    $data['option_c'] = $request->multiple_option_c;
                    $data['option_d'] = $request->multiple_option_d;
                } elseif ($request->question_type == 'digit_numeric') {
                    $data['answer'] = $request->digit_numeric_answer;
                } elseif ($request->question_type == 'passage') {
                    $data['answer_format'] = $request->answer_format;
                } elseif ($request->question_type == 'reasoning_subjective') {
                    $data['answer_format'] = $request->answer_format;
                    if ($request->hasFile('answer_format_solution')) {
                        $data['answer'] = $request->answer_format_solution->store('answerformatsolution');
                    }
                } elseif ($request->question_type == 'true_false') {
                    $data['answer'] = strtoupper($request->true_false_answer);
                } elseif ($request->question_type == 'fill_in_the_blank') {
                    $data['answer'] = strtoupper($request->fill_in_the_blank_answer);
                } elseif ($request->question_type == 'practical_assignment') {
                    $data['answer_format'] = $request->answer_format;
                    if ($request->hasFile('answer_format_solution')) {
                        $data['answer'] = $request->answer_format_solution->store('answerformatsolution');
                    }
                }
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('questions');
                }

                $question = Question::create($data);

                $question->update([
                    'parent_question_id' => $question->id,
                    'version_number' => 1,
                    'is_current_version' => 1,
                ]);

                if ($request->question_type == 'passage') {
                    if ($request->passage_question_type == 'true_false') {
                        $questions = json_decode($request->true_false_passage_question);
                        $answers = json_decode($request->true_false_passage_answer);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $question->id,
                                'question' => $questions[$i],
                                'answer' => strtoupper($answers[$i]),
                            ]);
                        }
                    }
                    if ($request->passage_question_type == 'reasoning_subjective') {
                        $questions = json_decode($request->reasoning_subjective_passage_question);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $question->id,
                                'question' => $questions[$i],
                            ]);
                        }
                    }
                    if ($request->passage_question_type == 'multiple_choice') {
                        $questions = json_decode($request->multiple_choice_passage_question);
                        $answers = json_decode($request->multiple_choice_passage_answer);
                        $option_a = json_decode($request->multiple_choice_passage_option_a);
                        $option_b = json_decode($request->multiple_choice_passage_option_b);
                        $option_c = json_decode($request->multiple_choice_passage_option_c);
                        $option_d = json_decode($request->multiple_choice_passage_option_d);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $question->id,
                                'question' => $questions[$i],
                                'answer' => strtoupper($answers[$i]),
                                'option_a' => $option_a[$i],
                                'option_b' => $option_b[$i],
                                'option_c' => $option_c[$i],
                                'option_d' => $option_d[$i],
                            ]);
                        }
                    }
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Question Added Successfully',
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
                'code' => '422',
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function edit(Request $request, $id)
    {
        try {
            if ($request->type && $request->type == "rejected") {
                $question = RejectedQuestion::findOrFail($id);
            } else {
                $question = Question::where('id', $id)
                    ->where('is_current_version', 1)
                    ->firstOrFail();
            }
            $type = $request->type;
            // $test_levels = TestLevel::all();
            $universities = University::all();
            $courses = Course::all();
            $boards = Board::all();
            $board_grades = Board::find($question->board_id);
            $course_semesters = Course::find($question->course_id);
            $competitive_commissions = CompetitiveCommission::all();
            $exam_categories = ExamCategory::whereNull('parent_id')->where('competitive_commission_id', $question->competitive_commission_id)->get();
            $competitive_topics = CompetitiveTopic::where('exam_category_id', $question->exam_category_id)->whereNull('parent_id')->get();
            $test_levels = TestLevel::where('exam_type', 'category_wise')->get();
            if ($question->exam_type == 'course_wise') {
                $subjects = Subject::where('course_id', $question->course_id)->where('semester_id', $question->semester_id)->where('disabled', 'no')->get();
                $topics = Topic::where('course_id', $question->course_id)->where('semester_id', $question->semester_id)->where('subject_id', $question->subject_id)->where('disabled', 'no')->get();
                $test_levels = TestLevel::where('exam_type', 'course_wise')->get();
            } else {
                $subjects = Subject::where('board_id', $question->board_id)->where('grade_id', $question->grade_id)->where('disabled', 'no')->get();
                $topics = Topic::where('board_id', $question->board_id)->where('grade_id', $question->grade_id)->where('subject_id', $question->subject_id)->where('disabled', 'no')->get();
                $test_levels = TestLevel::where('exam_type', 'board_wise')->get();
            }
            $filter_type = 'academics';
            if ($question->exam_type == 'course_wise') {
                $filter_type = 'university';
            }
            if ($question->exam_type == 'category_wise') {
                $filter_type = 'competitive';


            }
            $test_levels = TestLevel::where('exam_type', 'category_wise')->get();
            return view('admin.question.edit-question')->with([
                'universities' => $universities,
                'question' => $question,
                'courses' => $courses,
                'subjects' => $subjects,
                'topics' => $topics,
                'test_levels' => $test_levels,
                'exam_categories' => $exam_categories,
                'boards' => $boards,
                'board_grades' => $board_grades,
                'course_semesters' => $course_semesters,
                'competitive_commissions' => $competitive_commissions,
                'competitive_topics' => $competitive_topics,
                'filter_type' => $filter_type,
                'type' => $type,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-question.index'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'question_created_for' => 'required',
            'competitive_commission' => 'required_if:exam_type,category_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'competitive_topic' => 'required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'subject' => 'required_if:exam_type,course_wise,board_wise',
            'topic' => 'nullable',
            'level' => 'required',
            'has_year' => 'required',
            'year' => 'nullable|required_if:has_year,yes|digits:4',
            'question_type' => 'required',
            'language' => 'required',
            'status' => 'required',
            'has_instruction' => 'required',
            'instruction' => 'required_if:has_instruction,yes',
            'has_option_e' => 'required',
            'option_e' => 'required_if:has_option_e,yes',
            'has_solution' => 'required',
            'solution' => 'required_if:has_solution,yes',
            'image' => 'nullable|image',
            'question' => 'required',
            'single_answer' => 'required_if:question_type,multiple_choice',
            'single_option_a' => 'required_if:question_type,multiple_choice',
            'single_option_b' => 'required_if:question_type,multiple_choice',
            'single_option_c' => 'required_if:question_type,multiple_choice',
            'single_option_d' => 'required_if:question_type,multiple_choice',
            'multiple_answer' => 'required_if:question_type,multiple_answer',
            'multiple_option_a' => 'required_if:question_type,multiple_answer',
            'multiple_option_b' => 'required_if:question_type,multiple_answer',
            'multiple_option_c' => 'required_if:question_type,multiple_answer',
            'multiple_option_d' => 'required_if:question_type,multiple_answer',
            'digit_numeric_answer' => 'required_if:question_type,digit_numeric',
            'true_false_answer' => 'required_if:question_type,true_false',
            'fill_in_the_blank_answer' => 'required_if:question_type,fill_in_the_blank',
            'passage_question_type' => 'required_if:question_type,passage',
            'true_false_passage_question' => 'required_if:passage_question_type,true_false',
            'true_false_passage_answer' => 'required_if:passage_question_type,true_false',
            'multiple_choice_passage_question' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_answer' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_a' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_b' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_c' => 'required_if:passage_question_type,multiple_choice',
            'multiple_choice_passage_option_d' => 'required_if:passage_question_type,multiple_choice',
            'reasoning_subjective_passage_question' => 'required_if:passage_question_type,reasoning_subjective',
            'answer_format' => 'required_if:question_type,practical_assignment|required_if:question_type,reasoning_subjective|required_if:passage_question_type,reasoning_subjective',
        ]);
        if ($request->question_type == 'multiple_choice') {
            $validator->sometimes(['single_answer'], ['required_if:question_type,multiple_choice|nullable', Rule::in(['a', 'b', 'c', 'd', 'A', 'B', 'C', 'D'])], function ($request) {
                return $request->has_option_e != 'yes';
            });
            $validator->sometimes(['single_answer'], ['required_if:question_type,multiple_choice|nullable', Rule::in(['a', 'b', 'c', 'd', 'e', 'A', 'B', 'C', 'D', 'E'])], function ($request) {
                return $request->has_option_e == 'yes';
            });
        }

        $validator->after(function ($validator) use ($request) {
            if ($request->question_type == 'multiple_answer') {
                if ($request->has_option_e == 'yes') {
                    $collection = collect(['a', 'b', 'c', 'd', 'e', 'A', 'B', 'C', 'D', 'E']);
                    $answer = collect(explode(',', $request->multiple_answer));
                    for ($i = 0; $i < count($answer); $i++) {
                        if (!$collection->contains($answer[$i])) {
                            $validator->errors()->add('multiple_answer', 'Answer is not valid');
                        }
                    }
                } else {
                    $collection = collect(['a', 'b', 'c', 'd', 'A', 'B', 'C', 'D']);
                    $answer = collect(explode(',', $request->multiple_answer));
                    for ($i = 0; $i < count($answer); $i++) {
                        if (!$collection->contains($answer[$i])) {
                            $validator->errors()->add('multiple_answer', 'Answer is not valid');
                        }
                    }
                }
            }
            if ($request->question_type == 'digit_numeric') {
                $answer = explode('|', $request->digit_numeric_answer);
                for ($i = 0; $i < count($answer); $i++) {
                    if (!is_numeric($answer[$i])) {
                        $validator->errors()->add('digit_numeric_answer', 'Answer Should be numeric');
                    }
                }
            }
            if ($request->question_type == 'fill_in_the_blank') {
                $question = $request->question;
                $answer_count = substr_count($question, '#BLANK#');
                // $replaced = preg_replace('/#BLANK#/', 'ANSWER1', $question, 1);
                if ($answer_count == 0) {
                    $validator->errors()->add('question', 'Question should contain atleast 1 blank to fill');
                }
                $answer = explode(',', $request->fill_in_the_blank_answer);
                if ($answer_count != count($answer)) {
                    $validator->errors()->add('fill_in_the_blank_answer', 'Number of Blanks and answers should be equal');
                }
            }
        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                if ($request->type == "rejected") {
                    $question = RejectedQuestion::findOrFail($id);
                } else {
                    $question = Question::where('id', $id)
                        ->where('is_current_version', 1)
                        ->firstOrFail();
                }

                $data = array(
                    'exam_type' => $request->exam_type,
                    'question_created_for' => $request->question_created_for,
                    'competitive_commission_id' => $request->competitive_commission ?? Null,
                    'exam_category_id' => $request->exam_category ?? Null,
                    'competitive_topic_id' => $request->competitive_topic ?? Null,
                    'board_id' => $request->board ?? Null,
                    'grade_id' => $request->grade ?? Null,
                    'university_id' => $request->university ?? Null,
                    'course_id' => $request->course ?? Null,
                    'semester_id' => $request->semester ?? Null,
                    'subject_id' => $request->subject ?? Null,
                    'topic_id' => $request->topic ?? Null,
                    'test_level_id' => $request->level,
                    'has_year' => $request->has_year,
                    'year' => $request->year,
                    'has_instruction' => $request->has_instruction,
                    'has_option_e' => $request->has_option_e,
                    'option_e' => ($request->has_option_e == 'yes') ? $request->option_e : null,
                    'has_solution' => $request->has_solution,
                    'question_type' => $request->question_type,
                    'language' => $request->language,
                    'instruction' => $request->instruction,
                    'solution' => $request->solution,
                    'question' => $request->question,
                    'passage_question_type' => $request->passage_question_type,
                    'status' => $request->status,
                );
                $data['answer'] = Null;
                $data['option_a'] = Null;
                $data['option_b'] = Null;
                $data['option_c'] = Null;
                $data['option_d'] = Null;
                $data['answer_format'] = Null;
                if ($request->type == "rejected") {
                    $data['marked_for_approval'] = 'yes';
                    $data['is_approved'] = 'yes';
                    $data['approval_date'] = now();
                    $data['payment_status'] = 'paid';
                }
                if ($request->question_type == 'multiple_choice') {
                    $data['answer'] = strtoupper($request->single_answer);
                    $data['option_a'] = $request->single_option_a;
                    $data['option_b'] = $request->single_option_b;
                    $data['option_c'] = $request->single_option_c;
                    $data['option_d'] = $request->single_option_d;
                } elseif ($request->question_type == 'multiple_answer') {
                    $data['answer'] = strtoupper($request->multiple_answer);
                    $data['option_a'] = $request->multiple_option_a;
                    $data['option_b'] = $request->multiple_option_b;
                    $data['option_c'] = $request->multiple_option_c;
                    $data['option_d'] = $request->multiple_option_d;
                } elseif ($request->question_type == 'digit_numeric') {
                    $data['answer'] = $request->digit_numeric_answer;
                } elseif ($request->question_type == 'passage') {
                    $data['answer_format'] = $request->answer_format;
                } elseif ($request->question_type == 'reasoning_subjective') {
                    $data['answer_format'] = $request->answer_format;
                    if ($request->hasFile('answer_format_solution')) {
                        $data['answer'] = $request->answer_format_solution->store('answerformatsolution');
                    } else {
                        $data['answer'] = $question->answer;
                    }
                } elseif ($request->question_type == 'true_false') {
                    $data['answer'] = strtoupper($request->true_false_answer);
                } elseif ($request->question_type == 'fill_in_the_blank') {
                    $data['answer'] = strtoupper($request->fill_in_the_blank_answer);
                } elseif ($request->question_type == 'practical_assignment') {
                    $data['answer_format'] = $request->answer_format;
                    if ($request->hasFile('answer_format_solution')) {
                        $data['answer'] = $request->answer_format_solution->store('answerformatsolution');
                    } else {
                        $data['answer'] = $question->answer;
                    }
                }
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('questions');
                } else {
                    $data['image'] = $question->image;
                }
                if ($request->type == "rejected") {

                    $question = Question::create($data);

                    $question->update([
                        'parent_question_id' => $question->id,
                        'version_number' => 1,
                        'is_current_version' => 1,
                    ]);

                } else {


                    // old version inactive
                    $newData = $question->toArray();

                    unset(
                        $newData['id'],
                        $newData['created_at'],
                        $newData['updated_at']
                    );

                    $newData = array_merge($newData, $data);

                    $newData['parent_question_id'] = $question->parent_question_id;
                    $newData['version_number'] = $question->version_number + 1;
                    $newData['is_current_version'] = 1;

                    $newQuestion = Question::create($newData);

                    $question->update([
                        'is_current_version' => 0,
                    ]);

                    // create new version
                    $question = $newQuestion;
                }
                if ($request->question_type == 'passage') {
                    if ($request->passage_question_type == 'true_false') {
                        $questions = json_decode($request->true_false_passage_question);
                        $answers = json_decode($request->true_false_passage_answer);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $question->id,
                                'question' => $questions[$i],
                                'answer' => strtoupper($answers[$i]),
                            ]);
                        }
                    }
                    if ($request->passage_question_type == 'reasoning_subjective') {
                        $questions = json_decode($request->reasoning_subjective_passage_question);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $question->id,
                                'question' => $questions[$i],
                            ]);
                        }
                    }
                    if ($request->passage_question_type == 'multiple_choice') {
                        $questions = json_decode($request->multiple_choice_passage_question);
                        $answers = json_decode($request->multiple_choice_passage_answer);
                        $option_a = json_decode($request->multiple_choice_passage_option_a);
                        $option_b = json_decode($request->multiple_choice_passage_option_b);
                        $option_c = json_decode($request->multiple_choice_passage_option_c);
                        $option_d = json_decode($request->multiple_choice_passage_option_d);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $question->id,
                                'question' => $questions[$i],
                                'answer' => strtoupper($answers[$i]),
                                'option_a' => $option_a[$i],
                                'option_b' => $option_b[$i],
                                'option_c' => $option_c[$i],
                                'option_d' => $option_d[$i],
                            ]);
                        }
                    }
                }
                if ($request->type == "rejected") {
                    RejectedQuestion::findOrFail($id)->delete();
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'id' => $question->id,
                    'msgText' => 'Question Updated Successfully',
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

    public function bulkDeleteQuestions(Request $request)
    {
        DB::beginTransaction();
        try {
            $question_ids = array_values(array_filter(explode(',', $request->question_ids)));

            $parentIds = Question::whereIn('id', $question_ids)
                ->pluck('parent_question_id');

            $allQuestionIds = Question::whereIn('parent_question_id', $parentIds)
                ->pluck('id');

            $test_ids = TestDetail::whereIn('question_id', $allQuestionIds)
                ->pluck('test_id')
                ->toArray();

            $test_package_ids = TestPackageDetail::whereIn('test_id', $test_ids)->pluck('test_package_id')->toArray();

            $test_series_ids = TestSeriesDetail::whereIn('test_id', $test_ids)->pluck('test_series_id')->toArray();

            TestDetail::whereIn('question_id', $allQuestionIds)->delete();

            QuestionDetail::whereIn('question_id', $allQuestionIds)->delete();

            Question::whereIn('id', $allQuestionIds)->delete();

            TestPackage::whereIn('id', $test_package_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            TestSeries::whereIn('id', $test_series_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Test::whereIn('id', $test_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'msgText' => count($question_ids) . ' Question(s) Deleted',
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchtestandsubjectbycourse(Request $request)
    {
        if ($request->filled('id')) {
            try {
                $subject = Subject::where("course_id", $request->id)->where('disabled', 'no')->get();
                $test = Test::where('course_id', $request->id)->where('is_current_version', 1)
                    ->where('disabled', 'no')->get();
                return response()->json([
                    'msgCode' => '200',
                    'subject' => view('admin.ajax.subjectoptions')->with('subjects', $subject)->render(),
                    'test' => view('admin.ajax.testoptions')->with('tests', $test)->render(),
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

    public function fetchtopicbysubject(Request $request)
    {
        if ($request->filled('id')) {
            try {
                $topic = Topic::where('subject_id', $request->id)->where('disabled', 'no')->get();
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
                'msgText' => 'No Subject Selected',
            ]);
        }
    }

    public function managetestpaper()
    {
        $tests = Test::where('is_current_version', 1)
            ->has('questions', '>', '0')
            ->with('questions')
            ->get();
        return view('admin.question.manage-test-paper')->with([
            'tests' => $tests
        ]);
    }

    public function viewtestpaper($id)
    {
        try {
            $test = Test::where('id', $id)
                ->where('is_current_version', 1)
                ->firstOrFail();
            return view('admin.question.view-test-paper')->with([
                'test' => $test
            ]);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-testpaper'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function deletetestpaper($id)
    {
        try {
            $test = Test::findOrFail($id);
            Test::where('id', $id)->delete();
            return redirect(route('admin.manage-testpaper'))->with('success', 'Delete Successfull');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
            return redirect(route('admin.manage-testpaper'))->with('error', 'Data Not found by id#' . $id);
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-testpaper'))->with('error', 'Error Encountered ' . $ex->getMessage());
        }
    }

    public function uploadQuestion(Request $request)
    {
        $universities = University::all();
        $competitive_commissions = CompetitiveCommission::all();
        $boards = Board::all();
        $filter_type = $request->type;
        if ($filter_type == 'academics') {
            $test_levels = TestLevel::where('exam_type', 'board_wise')->get();
        } elseif ($filter_type == 'university') {
            $test_levels = TestLevel::where('exam_type', 'course_wise')->get();
        } elseif ($filter_type == 'competitive') {
            $test_levels = TestLevel::where('exam_type', 'category_wise')->get();
        } else {
            return redirect(route('admin.manage-question.index', 'type=academics'));
        }
        return view('admin.question.upload-question')->with([
            'universities' => $universities,
            'boards' => $boards,
            'test_levels' => $test_levels,
            'competitive_commissions' => $competitive_commissions,
            'filter_type' => $filter_type,
        ]);
    }

    public function importQuestion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'question_created_for' => 'required',
            'competitive_commission' => 'required_if:exam_type,category_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'competitive_topic' => 'required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_with:board',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'subject' => 'required_if:exam_type,course_wise,board_wise',
            'topic' => 'nullable',
            'level' => 'required',
            'has_year' => 'required',
            'year' => 'nullable|required_if:has_year,yes|digits:4',
            'language' => 'required',
            'question_type' => 'required',
            'passage_question_type' => 'required_if:question_type,passage',
            'level' => 'required',
            'status' => 'required',
            'file' => 'required|mimes:docx,xlsx',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        DB::beginTransaction();
        try {
            if ($request->exam_type == 'board_wise') {
                $exam_type = 'academics';
            }
            if ($request->exam_type == 'course_wise') {
                $exam_type = 'university';
            }
            if ($request->exam_type == 'category_wise') {
                $exam_type = 'competitive';
            }
            $questionData = [
                'question_created_for' => $request->question_created_for,
                'exam_type' => $request->exam_type,
                'competitive_commission_id' => $request->competitive_commission ?? Null,
                'exam_category_id' => $request->exam_category ?? Null,
                'competitive_topic_id' => $request->competitive_topic ?? Null,
                'board_id' => $request->board ?? Null,
                'grade_id' => $request->grade ?? Null,
                'university_id' => $request->university ?? Null,
                'course_id' => $request->course ?? Null,
                'semester_id' => $request->semester ?? Null,
                'subject_id' => $request->subject ?? Null,
                'topic_id' => $request->topic ?? Null,
                'has_year' => $request->has_year,
                'year' => $request->year,
                'question_type' => $request->question_type,
                'test_level_id' => $request->level,
                'status' => $request->status,
                'language' => $request->language,
                'passage_question_type' => $request->passage_question_type,
                'teacher_id' => Null,
                'marked_for_approval' => 'yes',
                'is_approved' => 'yes',
                'approval_date' => now(),
                'payment_status' => 'paid',
            ];
            if ($request->file->getClientOriginalExtension() == 'docx') {
                $filename = $request->file;
                $time = microtime();
                $phpWord = \PhpOffice\PhpWord\IOFactory::load($filename);
                $htmlWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');
                $htmlWriter->save(storage_path($time . '.html'));
                $dom = new Dom;
                $dom->load(storage_path($time . '.html'));
                $tables = $dom->find('table');
                $successCount = 0;
                $pendingCount = 0;
                $rejectedCount = 0;
                $successdata = [];
                $pendingdata = [];
                $rejecteddata = [];
                $option_a = Null;
                $option_b = Null;
                $option_c = Null;
                $option_d = Null;
                $option_e = Null;
                $image = Null;
                $solution = Null;
                $answer = Null;
                $instruction = Null;
                $has_option_e = "no";
                $has_solution = "no";
                $has_instruction = "no";
                if ($request->question_type == 'multiple_choice') {
                    for ($i = 1; $i < count($tables); $i++) {

                        try {
                            $option_a = Null;
                            $option_b = Null;
                            $option_c = Null;
                            $option_d = Null;
                            $option_e = Null;
                            $image = Null;
                            $solution = Null;
                            $answer = Null;
                            $instruction = Null;
                            $has_option_e = "no";
                            $has_solution = "no";
                            $has_instruction = "no";
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            if ($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_a = Null;
                            } else {
                                $option_a = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_b = Null;
                            } else {
                                $option_b = $tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_c = Null;
                            } else {
                                $option_c = $tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_d = Null;
                            } else {
                                $option_d = $tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 5)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_e = Null;
                                $has_option_e = 'no';
                            } else {
                                $option_e = $tables[$i]->find('tr', 5)->find('td', 1)->find('p')->innerHtml;
                                $has_option_e = 'yes';
                            }
                            if ($tables[$i]->find('tr', 7)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer = Null;
                            } else {
                                $answer = $tables[$i]->find('tr', 7)->find('td', 1)->find('p')->find('span')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 8)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $solution = Null;
                                $has_solution = 'no';
                            } else {
                                $solution = $tables[$i]->find('tr', 8)->find('td', 1)->innerHtml;
                                $has_solution = 'yes';
                            }
                            if ($tables[$i]->find('tr', 9)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $instruction = Null;
                                $has_instruction = 'no';
                            } else {
                                $instruction = $tables[$i]->find('tr', 9)->find('td', 1)->innerHtml;
                                $has_instruction = 'yes';
                            }
                            if ($tables[$i]->find('tr', 6)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $image = Null;
                            } else {

                                $image_64 = $tables[$i]->find('tr', 6)->find('td', 1)->find('p')->find('img')->src;
                                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];
                                $image = 'question/' . Str::random(40) . '.' . $extension;
                                Storage::put($image, file_get_contents($image_64));
                            }


                            $questionData['image'] = $image;
                            $questionData['question'] = $question;
                            $questionData['option_a'] = $option_a;
                            $questionData['option_b'] = $option_b;
                            $questionData['option_c'] = $option_c;
                            $questionData['option_d'] = $option_d;
                            $questionData['option_e'] = $option_e;
                            $questionData['has_option_e'] = $has_option_e;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;
                            $questionData['exam_type'] = $request->exam_type;
                            $questionData['question_type'] = $request->question_type;
                            $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                            if ($request->year) {
                                $que = $que->where('year', $request->year);
                            }
                            $que = $que->first();
                            if ($que) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Already Exists Question.";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } else if (is_null($answer) || $answer == "" || $answer == NULL) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Answer Not Found";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } else {

                                $insert = Question::create($questionData);

                                $insert->update([
                                    'parent_question_id' => $insert->id,
                                    'version_number' => 1,
                                    'is_current_version' => 1,
                                ]);

                                if ($insert) {
                                    $successCount = $successCount + 1;
                                    $successdata[] = $questionData;
                                }

                            }
                        } catch (\Exception $ex) {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            $rejectedCount = $rejectedCount + 1;
                            // $questionData = [];

                            $questionData['question_created_for'] = $request->question_created_for;
                            $questionData['image'] = $image;
                            $questionData['option_a'] = $option_a;
                            $questionData['option_b'] = $option_b;
                            $questionData['option_c'] = $option_c;
                            $questionData['option_d'] = $option_d;
                            $questionData['option_e'] = $option_e;
                            $questionData['has_option_e'] = $has_option_e;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;

                            $questionData['question'] = $question;
                            $questionData['reason'] = 'Question Format Issue';
                            RejectedQuestion::create($questionData);
                            $rejecteddata[] = $questionData;
                        }

                    }
                } elseif ($request->question_type == 'multiple_answer') {


                    for ($i = 1; $i < count($tables); $i++) {
                        try {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            if ($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_a = Null;
                            } else {
                                $option_a = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_b = Null;
                            } else {
                                $option_b = $tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_c = Null;
                            } else {
                                $option_c = $tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_d = Null;
                            } else {
                                $option_d = $tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 5)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $option_e = Null;
                                $has_option_e = 'no';
                            } else {
                                $option_e = $tables[$i]->find('tr', 5)->find('td', 1)->find('p')->innerHtml;
                                $has_option_e = 'yes';
                            }

                            if ($tables[$i]->find('tr', 6)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $image = Null;
                            } else {
                                $image_64 = $tables[$i]->find('tr', 6)->find('td', 1)->find('p')->find('img')->src;
                                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];
                                $image = 'question/' . Str::random(40) . '.' . $extension;
                                Storage::put($image, file_get_contents($image_64));
                            }
                            $answer = Null;
                            if ($tables[$i]->find('tr', 7)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer = Null;
                            } else {
                                $answer = $tables[$i]->find('tr', 7)->find('td', 1)->find('p')->find('span')->innerHtml;
                            }

                            if ($tables[$i]->find('tr', 8)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $solution = Null;
                                $has_solution = 'no';
                            } else {
                                $solution = $tables[$i]->find('tr', 8)->find('td', 1)->innerHtml;
                                $has_solution = 'yes';
                            }



                            if ($tables[$i]->find('tr', 9)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $instruction = Null;
                                $has_instruction = 'no';
                            } else {
                                $instruction = $tables[$i]->find('tr', 9)->find('td', 1)->innerHtml;
                                $has_instruction = 'yes';
                            }

                            $questionData['image'] = $image;
                            $questionData['question'] = $question;
                            $questionData['option_a'] = $option_a;
                            $questionData['option_b'] = $option_b;
                            $questionData['option_c'] = $option_c;
                            $questionData['option_d'] = $option_d;
                            $questionData['option_e'] = $option_e;
                            $questionData['has_option_e'] = $has_option_e;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;
                            $questionData['exam_type'] = $request->exam_type;
                            $questionData['question_type'] = $request->question_type;
                            $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                            if ($request->year) {
                                $que = $que->where('year', $request->year);
                            }
                            $que = $que->first();
                            if ($que) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Already Exists Question.";
                                $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                                RejectedQuestion::create($questionData);
                                $rejecteddata[] = $questionData;

                            } else {
                                $successCount = $successCount + 1;
                                $successdata[] = $questionData;
                                $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                                $question = Question::create($questionData);

                                $question->update([
                                    'parent_question_id' => $question->id,
                                    'version_number' => 1,
                                    'is_current_version' => 1,
                                ]);
                            }
                        } catch (\Exception $ex) {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            $rejectedCount = $rejectedCount + 1;
                            // $questionData = [];
                            $questionData['question_created_for'] = $request->question_created_for;
                            $questionData['image'] = $image;
                            $questionData['option_a'] = $option_a;
                            $questionData['option_b'] = $option_b;
                            $questionData['option_c'] = $option_c;
                            $questionData['option_d'] = $option_d;
                            $questionData['option_e'] = $option_e;
                            $questionData['has_option_e'] = $has_option_e;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;

                            $questionData['question'] = $question;
                            $questionData['reason'] = 'Question Format Issue';
                            $rejecteddata[] = $questionData;
                            $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                            RejectedQuestion::create($questionData);
                        }

                    }
                } elseif ($request->question_type == 'digit_numeric') {
                    for ($i = 1; $i < count($tables); $i++) {
                        try {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            if ($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $image = Null;
                            } else {
                                $image_64 = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->find('img')->src;
                                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];
                                $image = 'question/' . Str::random(40) . '.' . $extension;
                                Storage::put($image, file_get_contents($image_64));
                            }
                            if ($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer = Null;
                            } else {
                                $answer = $tables[$i]->find('tr', 2)->find('td', 1)->find('p')->find('span')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $solution = Null;
                                $has_solution = 'no';
                            } else {
                                $solution = $tables[$i]->find('tr', 3)->find('td', 1)->innerHtml;
                                $has_solution = 'yes';
                            }
                            if ($tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $instruction = Null;
                                $has_instruction = 'no';
                            } else {
                                $instruction = $tables[$i]->find('tr', 4)->find('td', 1)->innerHtml;
                                $has_instruction = 'yes';
                            }
                            $questionData['question'] = $question;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer'] = $answer;
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;
                            $questionData['exam_type'] = $request->exam_type;
                            $questionData['question_type'] = $request->question_type;
                            $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                            if ($request->year) {
                                $que = $que->where('year', $request->year);
                            }
                            $que = $que->first();
                            if ($que) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Already Exists Question.";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } else {
                                $successCount = $successCount + 1;
                                $successdata[] = $questionData;
                                $question = Question::create($questionData);

                                $question->update([
                                    'parent_question_id' => $question->id,
                                    'version_number' => 1,
                                    'is_current_version' => 1,
                                ]);
                            }
                        } catch (\Exception $ex) {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            $rejectedCount = $rejectedCount + 1;
                            $questionData = [];
                            $questionData['question'] = $question;
                            $questionData['reason'] = 'Question Format Issue';
                            $rejecteddata[] = $questionData;
                            RejectedQuestion::create($questionData);
                        }

                    }
                } elseif ($request->question_type == 'passage') {
                    try {
                        $question = $tables[1]->find('tr', 0)->find('td', 1)->innerHtml;
                        if ($tables[1]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                            $solution = Null;
                            $has_solution = 'no';
                        } else {
                            $solution = $tables[1]->find('tr', 1)->find('td', 1)->innerHtml;
                            $has_solution = 'yes';
                        }
                        if ($tables[1]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                            $instruction = Null;
                            $has_instruction = 'no';
                        } else {
                            $instruction = $tables[1]->find('tr', 2)->find('td', 1)->innerHtml;
                            $has_instruction = 'yes';
                        }
                        if ($request->passage_question_type == 'reasoning_subjective') {
                            $answer_format = Null;
                            if ($tables[1]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer_format = Null;
                                $questionData['answer_format'] = $answer_format;
                            } else {
                                $answer_count = count($tables[1]->find('tr', 3)->find('td', 1)->find('p')->find('span'));
                                for ($k = 0; $k < $answer_count; $k++) {
                                    $answer_format .= $tables[1]->find('tr', 3)->find('td', 1)->find('p')->find('span', $k)->innerHtml;
                                }
                                $questionData['answer_format'] = $answer_format;
                            }
                        }
                        $questionData['question'] = $question;
                        $questionData['solution'] = $solution;
                        $questionData['has_solution'] = $has_solution;
                        $questionData['instruction'] = $instruction;
                        $questionData['has_instruction'] = $has_instruction;
                        $questionData['exam_type'] = $request->exam_type;
                        $questionData['question_type'] = $request->question_type;
                        $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                        if ($request->year) {
                            $que = $que->where('year', $request->year);
                        }
                        $que = $que->first();
                        if ($que) {
                            $rejectedCount = $rejectedCount + 1;
                            $questionData['reason'] = "Already Exists Question.";
                            $rejecteddata[] = $questionData;
                            RejectedQuestion::create($questionData);
                        } else {
                            $successCount = $successCount + 1;
                            $successdata[] = $questionData;
                            $ques = Question::create($questionData);
                            $ques->update([
                                'parent_question_id' => $ques->id,
                                'version_number' => 1,
                                'is_current_version' => 1,
                            ]);
                        }
                        // $ques = Question::create($questionData);
                        if ($ques) {
                            if ($request->passage_question_type == 'reasoning_subjective') {
                                for ($i = 2; $i < count($tables); $i++) {
                                    $passage_question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                                    $question_detail = ([
                                        'question_id' => $ques->id,
                                        'question' => $passage_question,
                                    ]);
                                    QuestionDetail::create($question_detail);
                                }
                            } elseif ($request->passage_question_type == 'true_false') {
                                for ($i = 2; $i < count($tables); $i++) {
                                    $passage_question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                                    $passage_answer = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->find('span')->innerHtml;
                                    $question_detail = ([
                                        'question_id' => $ques->id,
                                        'question' => $passage_question,
                                        'answer' => strtoupper(Str::of($passage_answer)->trim()),
                                    ]);
                                    QuestionDetail::create($question_detail);
                                }
                            } elseif ($request->passage_question_type == 'multiple_choice') {
                                for ($i = 2; $i < count($tables); $i++) {
                                    $passage_question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                                    $option_a = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml;
                                    $option_b = $tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml;
                                    $option_c = $tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml;
                                    $option_d = $tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml;
                                    //*** Web mingo 1feb2025**//
                                    //$passage_answer = $tables[$i]->find('tr',5)->find('td',1)->find('p')->find('span')->innerHtml;
                                    if ($tables[$i]->find('tr', 6) != '') {
                                        if ($tables[$i]->find('tr', 5)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                            $option_e = Null;
                                            $has_option_e = 'no';
                                        } else {
                                            $option_e = $tables[$i]->find('tr', 5)->find('td', 1)->find('p')->innerHtml;
                                            $has_option_e = 'yes';
                                        }

                                        $passage_answer = $tables[$i]->find('tr', 6)->find('td', 1)->find('p')->find('span')->innerHtml;

                                    } else {
                                        $option_e = Null;
                                        $has_option_e = 'no';
                                        $passage_answer = $tables[$i]->find('tr', 5)->find('td', 1)->find('p')->find('span')->innerHtml;
                                    }
                                    $question_detail = ([
                                        'question_id' => $ques->id,
                                        'question' => $passage_question,
                                        'answer' => strtoupper(Str::of($passage_answer)->trim()),
                                        'option_a' => $option_a,
                                        'option_b' => $option_b,
                                        'option_c' => $option_c,
                                        'option_d' => $option_d,
                                        'option_e' => $option_e,
                                        'has_option_e' => $has_option_e,
                                    ]);
                                    QuestionDetail::create($question_detail);
                                }
                            }
                        }
                    } catch (\Exception $ex) {
                        $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                        $rejectedCount = $rejectedCount + 1;
                        $questionData = [];
                        $questionData['question'] = $question;
                        $questionData['reason'] = 'Question Format Issue';
                        $rejecteddata[] = $questionData;
                        RejectedQuestion::create($questionData);
                    }
                } elseif ($request->question_type == 'reasoning_subjective') {
                    for ($i = 1; $i < count($tables); $i++) {
                        try {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            if ($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $image = Null;
                            } else {
                                $image_64 = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->find('img')->src;
                                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];
                                $image = 'question/' . Str::random(40) . '.' . $extension;
                                Storage::put($image, file_get_contents($image_64));
                            }
                            $answer_format = Null;
                            if ($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer_format = Null;
                            } else {
                                $answer_count = count($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->find('span'));
                                for ($k = 0; $k < $answer_count; $k++) {
                                    $answer_format .= $tables[$i]->find('tr', 2)->find('td', 1)->find('p')->find('span', $k)->innerHtml;
                                }
                            }
                            if ($tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $solution = Null;
                                $has_solution = 'no';
                            } else {
                                $solution = $tables[$i]->find('tr', 3)->find('td', 1)->innerHtml;
                                $has_solution = 'yes';
                            }
                            if ($tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $instruction = Null;
                                $has_instruction = 'no';
                            } else {
                                $instruction = $tables[$i]->find('tr', 4)->find('td', 1)->innerHtml;
                                $has_instruction = 'yes';
                            }
                            $questionData['question'] = $question;
                            $questionData['solution'] = $solution;
                            $questionData['answer_format'] = $answer_format;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;
                            $questionData['exam_type'] = $request->exam_type;
                            $questionData['question_type'] = $request->question_type;
                            $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                            if ($request->year) {
                                $que = $que->where('year', $request->year);
                            }
                            $que = $que->first();
                            if (!$answer_format) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Format not Defined";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } elseif ($que) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Already Exists Question.";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } else {
                                $successCount = $successCount + 1;

                                $insert = Question::create($questionData);

                                $insert->update([
                                    'parent_question_id' => $insert->id,
                                    'version_number' => 1,
                                    'is_current_version' => 1,
                                ]);
                                $questionData['question_id'] = $insert;
                                $successdata[] = $questionData;
                            }

                        } catch (\Exception $ex) {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            $rejectedCount = $rejectedCount + 1;
                            $questionData = [];
                            $questionData['question'] = $question;
                            $questionData['reason'] = 'Question Format Issue';
                            $rejecteddata[] = $questionData;
                            RejectedQuestion::create($questionData);
                        }
                    }
                } elseif ($request->question_type == 'true_false') {
                    for ($i = 1; $i < count($tables); $i++) {
                        try {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            if ($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $image = Null;
                            } else {
                                $image_64 = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->find('img')->src;
                                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];
                                $image = 'question/' . Str::random(40) . '.' . $extension;
                                Storage::put($image, file_get_contents($image_64));
                            }
                            if ($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer = Null;
                            } else {
                                $answer = $tables[$i]->find('tr', 2)->find('td', 1)->find('p')->find('span')->innerHtml;
                            }
                            if ($tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $solution = Null;
                                $has_solution = 'no';
                            } else {
                                $solution = $tables[$i]->find('tr', 3)->find('td', 1)->innerHtml;
                                $has_solution = 'yes';
                            }
                            if ($tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $instruction = Null;
                                $has_instruction = 'no';
                            } else {
                                $instruction = $tables[$i]->find('tr', 4)->find('td', 1)->innerHtml;
                                $has_instruction = 'yes';
                            }
                            $questionData['question'] = $question;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;
                            $questionData['exam_type'] = $request->exam_type;
                            $questionData['question_type'] = $request->question_type;

                            $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                            if ($request->year) {
                                $que = $que->where('year', $request->year);
                            }
                            $que = $que->first();
                            if ($que) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Already Exists Question.";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } else {
                                $successCount = $successCount + 1;
                                $successdata[] = $questionData;
                                $question = Question::create($questionData);

                                $question->update([
                                    'parent_question_id' => $question->id,
                                    'version_number' => 1,
                                    'is_current_version' => 1,
                                ]);
                            }
                        } catch (\Exception $ex) {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            $rejectedCount = $rejectedCount + 1;
                            $questionData = [];
                            $questionData['question'] = $question;
                            $questionData['reason'] = 'Question Format Issue';
                            $rejecteddata[] = $questionData;
                            RejectedQuestion::create($questionData);
                        }

                    }
                } elseif ($request->question_type == 'fill_in_the_blank') {
                    for ($i = 1; $i < count($tables); $i++) {
                        try {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            if ($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $image = Null;
                            } else {
                                $image_64 = $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->find('img')->src;
                                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];
                                $image = 'question/' . Str::random(40) . '.' . $extension;
                                Storage::put($image, file_get_contents($image_64));
                            }
                            $answer = Null;
                            if ($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer = Null;
                            } else {
                                $answer_count = count($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->find('span'));
                                for ($k = 0; $k < $answer_count; $k++) {
                                    $answer .= $tables[$i]->find('tr', 2)->find('td', 1)->find('p')->find('span', $k)->innerHtml;
                                }
                            }
                            if ($tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $solution = Null;
                                $has_solution = 'no';
                            } else {
                                $solution = $tables[$i]->find('tr', 3)->find('td', 1)->innerHtml;
                                $has_solution = 'yes';
                            }
                            if ($tables[$i]->find('tr', 4)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $instruction = Null;
                                $has_instruction = 'no';
                            } else {
                                $instruction = $tables[$i]->find('tr', 4)->find('td', 1)->innerHtml;
                                $has_instruction = 'yes';
                            }
                            $questionData['question'] = $question;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer'] = strtoupper(Str::of($answer)->trim());
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;
                            $questionData['exam_type'] = $request->exam_type;
                            $questionData['question_type'] = $request->question_type;
                            $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                            if ($request->year) {
                                $que = $que->where('year', $request->year);
                            }
                            $que = $que->first();
                            if ($que) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Already Exists Question.";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } else {
                                $successCount = $successCount + 1;
                                $successdata[] = $questionData;
                                $question = Question::create($questionData);

                                $question->update([
                                    'parent_question_id' => $question->id,
                                    'version_number' => 1,
                                    'is_current_version' => 1,
                                ]);
                            }
                        } catch (\Exception $ex) {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            $rejectedCount = $rejectedCount + 1;
                            $questionData = [];
                            $questionData['question'] = $question;
                            $questionData['reason'] = 'Question Format Issue';
                            $rejecteddata[] = $questionData;
                            RejectedQuestion::create($questionData);
                        }

                    }
                } elseif ($request->question_type == 'practical_assignment') {
                    for ($i = 1; $i < count($tables); $i++) {
                        try {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            if ($tables[$i]->find('tr', 2)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $solution = Null;
                                $has_solution = 'no';
                            } else {
                                $solution = $tables[$i]->find('tr', 2)->find('td', 1)->innerHtml;
                                $has_solution = 'yes';
                            }
                            $answer_format = Null;
                            if ($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $answer_format = Null;
                            } else {
                                $answer_count = count($tables[$i]->find('tr', 1)->find('td', 1)->find('p')->find('span'));
                                for ($k = 0; $k < $answer_count; $k++) {
                                    $answer_format .= $tables[$i]->find('tr', 1)->find('td', 1)->find('p')->find('span', $k)->innerHtml;
                                }
                            }
                            if ($tables[$i]->find('tr', 3)->find('td', 1)->find('p')->innerHtml == '&nbsp;') {
                                $instruction = Null;
                                $has_instruction = 'no';
                            } else {
                                $instruction = $tables[$i]->find('tr', 3)->find('td', 1)->innerHtml;
                                $has_instruction = 'yes';
                            }
                            $questionData['question'] = $question;
                            $questionData['solution'] = $solution;
                            $questionData['has_solution'] = $has_solution;
                            $questionData['answer_format'] = $answer_format;
                            $questionData['instruction'] = $instruction;
                            $questionData['has_instruction'] = $has_instruction;
                            $questionData['exam_type'] = $request->exam_type;
                            $que = Question::where('is_current_version', 1)->where('question', $question)->where('exam_type', $request->exam_type)->where('competitive_commission_id', $request->competitive_commission)->where('exam_category_id', $request->exam_category)->where('competitive_topic_id', $request->competitive_topic)->where('has_year', $request->has_year);
                            if ($request->year) {
                                $que = $que->where('year', $request->year);
                            }
                            $que = $que->first();
                            if ($que) {
                                $rejectedCount = $rejectedCount + 1;
                                $questionData['reason'] = "Already Exists Question.";
                                $rejecteddata[] = $questionData;
                                RejectedQuestion::create($questionData);
                            } else {
                                $successCount = $successCount + 1;
                                $successdata[] = $questionData;
                                $question = Question::create($questionData);

                                $question->update([
                                    'parent_question_id' => $question->id,
                                    'version_number' => 1,
                                    'is_current_version' => 1,
                                ]);
                            }
                        } catch (\Exception $ex) {
                            $question = $tables[$i]->find('tr', 0)->find('td', 1)->innerHtml;
                            $rejectedCount = $rejectedCount + 1;
                            $questionData = [];
                            $questionData['question'] = $question;
                            $questionData['reason'] = 'Question Format Issue';
                            $rejecteddata[] = $questionData;
                            RejectedQuestion::create($questionData);
                        }
                    }
                } else {
                    DB::rollback();
                    return response()->json([
                        'success' => false,
                        'msgText' => 'Invalid Question Type Encountered',
                    ]);
                    // return redirect(route('admin.upload-question','type='.$exam_type))->with('error','Invalid Question Type Encountered');
                }
                DB::commit();
                session(['success_data' => $successdata]);
                session(['pending_data' => $pendingdata]);
                session(['rejected_data' => $rejecteddata]);
                return response()->json([
                    'success' => true,
                    'successCount' => $successCount,
                    'rejectedCount' => $rejectedCount,
                    'pendingCount' => count($tables) - $successCount - $rejectedCount - 1,
                    'msgText' => 'Upload Successfull',
                ]);
                // return redirect(route('admin.upload-question','type='.$exam_type))->with('success','Upload Successfull');
            } else {
                $import = new QuestionsImport($questionData);
                $import->import($request->file);
                $file = $request->file('file');
                // if(count($import->failures())>0) {
                //     foreach ($import->failures() as $failure) {
                //         $error[] = array(
                //             'row'=>$failure->row(), // Row that went wrong
                //             'attribute'=>$failure->attribute(), // Either heading key (if using heading row concern) or column index
                //             'error'=>$failure->errors(), // Actual error messages from Laravel validator
                //             'value'=>$failure->values(), // The values of the row that has failed.
                //         );
                //     }
                //     DB::rollback();
                //     return redirect(route('admin.upload-question','type='.$exam_type))->with('error','Error Encountered : Empty rows Not Allowed');
                // }
                session(['success_data' => $import->getSuccessData()]);
                session(['pending_data' => $import->getPendingData()]);
                session(['rejected_data' => $import->getRejectedData()]);
                $successCount = $import->getSuccessCount();
                $rejectedCount = $import->getRejectedCount();
                $pendingCount = $import->getsaveRowCount() - $successCount - $rejectedCount;
                DB::commit();
                return response()->json([
                    'success' => true,
                    'successCount' => $successCount,
                    'rejectedCount' => $rejectedCount,
                    'pendingCount' => $pendingCount,
                    'msgText' => 'Question Updated Successfully',
                ]);
                // return redirect(route('admin.upload-question','type='.$exam_type))->with('success','Upload Successfull');
            }
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'msgCode' => '400',
                'msgText' => $ex->getMessage(),
            ]);
            // return redirect(route('admin.upload-question','type='.$exam_type))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function fetchquestiontopicsbysubject(Request $request, $id)
    {
        try {
            $subject = Subject::findOrFail($id);
            if ($request->exam_type == 'course_wise') {
                $course = Course::findOrFail($request->course);
                $semester = Semester::findOrFail($request->semester);
                $topics = Topic::where('course_id', $course->id)->where('semester_id', $semester->id)->where('subject_id', $subject->id)->where('disabled', 'no')->get();
            } else {
                $board = Board::findOrFail($request->board);
                $grade = Grade::findOrFail($request->grade);
                $topics = Topic::where('board_id', $board->id)->where('grade_id', $grade->id)->where('subject_id', $subject->id)->where('disabled', 'no')->get();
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
    }

    public function fetchtopicbysubjectbyexamtype(Request $request, $id)
    {
        try {
            $subject = Subject::findOrFail($id);
            if ($request->exam_type == 'course_wise') {
                $course = Course::findOrFail($request->course);
                $topics = Topic::where('course_id', $course->id)->where('subject_id', $subject->id)->where('disabled', 'no')->get();
            } else {
                $board = Board::findOrFail($request->board);
                $grade = Grade::findOrFail($request->grade);
                $topics = Topic::where('board_id', $board->id)->where('grade_id', $grade->id)->where('subject_id', $subject->id)->where('disabled', 'no')->get();
            }
            return response()->json([
                "success" => True,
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
    }
    public function fetchsubjectbyexamcategory($id)
    {
        try {

            $topics = CompetitiveTopic::where('exam_category_id', $id)->whereNull('parent_id')->where('status', 'active')->where('disabled', 'no')->get();
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.options')->with([
                    'datas' => $topics,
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
            $question = Question::findOrFail($id);
            $test_ids = TestDetail::where('question_id', $question->id)->pluck('test_id')->toArray();
            $test_package_ids = TestPackageDetail::whereIn('test_id', $test_ids)->pluck('test_package_id')->toArray();
            TestPackage::whereIn('id', $test_package_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            $test_series_ids = TestSeriesDetail::whereIn('test_id', $test_ids)->pluck('test_series_id')->toArray();
            TestSeries::whereIn('id', $test_series_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            Test::whereIn('id', $test_ids)->update([
                'status' => 'block',
                'disabled' => 'yes',
            ]);
            TestDetail::where('question_id', $question->id)->delete();
            QuestionDetail::where('question_id', $question->id)->delete();
            $question->delete();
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




    public function fetchSubjectByCourseAndSemester($course_id, $semester_id)
    {
        try {
            $course = Course::findOrFail($course_id);
            $semester = Semester::findOrFail($semester_id);
            $subjects = Subject::where('course_id', $course->id)->where('semester_id', $semester->id)->where('disabled', 'no')->get();
            return response()->json([
                "success" => True,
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
    }

    public function managePendingQuestion(Request $request, $id = "")
    {
        try {
            $teachers = Teacher::all();
            $universities = University::all();
            $boards = Board::all();
            $exam_categories = ExamCategory::whereNull('parent_id')->get();
            if ($request->ajax()) {
                $exam_type = $request->exam_type;
                $exam_category = Null;
                $board = Null;
                $grade = Null;
                $university = Null;
                $course = Null;
                $semester = Null;
                $subject = Null;
                $topic = Null;
                $question_type = $request->question_type;
                $language = $request->language;
                $from_date = $request->from_date;
                $to_date = $request->to_date;
                $teacher = $request->teacher;
                if ($exam_type == 'course_wise') {
                    $university = $request->university;
                    $course = $request->course;
                    $semester = $request->semester;
                    $subject = $request->subject;
                    $topic = $request->topic;
                } elseif ($exam_type == 'category_wise') {
                    $exam_category = $request->exam_category;
                } elseif ($exam_type == 'board_wise') {
                    $board = $request->board;
                    $grade = $request->grade;
                    $subject = $request->subject;
                    $topic = $request->topic;
                }
                $questions = Question::latest()->whereNotNull('teacher_id')->where('marked_for_approval', 'yes')->where('is_approved', 'no')
                    ->when($exam_type, function ($query_1, $exam_type) {
                        return $query_1->where('exam_type', $exam_type);
                    })->when($university, function ($query_2, $university_id) {
                        return $query_2->where('university_id', $university_id);
                    })->when($course, function ($query_3, $course_id) {
                        return $query_3->where('course_id', $course_id);
                    })->when($semester, function ($query_4, $semester_id) {
                        return $query_4->where('semester_id', $semester_id);
                    })->when($subject, function ($query_5, $subject_id) {
                        return $query_5->where('subject_id', $subject_id);
                    })->when($topic, function ($query_6, $topic_id) {
                        return $query_6->where('topic_id', $topic_id);
                    })->when($question_type, function ($query_7, $question_type) {
                        return $query_7->where('question_type', $question_type);
                    })->when($language, function ($query_8, $language) {
                        return $query_8->where('language', $language);
                    })->when($exam_category, function ($query_9, $exam_category_id) {
                        return $query_9->where('exam_category_id', $exam_category_id);
                    })->when($board, function ($query_10, $board_id) {
                        return $query_10->where('board_id', $board_id);
                    })->when($grade, function ($query_11, $grade_id) {
                        return $query_11->where('grade_id', $grade_id);
                    })->when($from_date, function ($query_12, $start_date) {
                        return $query_12->whereDate('created_at', '>=', $start_date);
                    })->when($to_date, function ($query_13, $end_date) {
                        return $query_13->whereDate('created_at', '<=', $end_date);
                    })->when($teacher, function ($query_14, $teacher_id) {
                        return $query_14->where('teacher_id', $teacher_id);
                    })->paginate(10);
                return view('admin.question.ajax.manage-pending-question')->with([
                    'questions' => $questions,
                ]);
            } else {
                $questions = Question::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->where('marked_for_approval', 'yes')->where('is_approved', 'no')->paginate(10);
                return view('admin.question.manage-pending-question')->with([
                    'teachers' => $teachers,
                    'universities' => $universities,
                    'boards' => $boards,
                    'exam_categories' => $exam_categories,
                    'questions' => $questions,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }


    public function approvePendingQuestion(Request $request)
    {
        try {
            $questionIds = explode(',', $request->questionIds);
            $questions = Question::whereIn('id', $questionIds)->where('marked_for_approval', 'yes')->where('is_approved', 'no')->get();
            Question::whereIn('id', $questionIds)->where('marked_for_approval', 'yes')->where('is_approved', 'no')->update([
                'is_approved' => 'yes',
                'approval_date' => now(),
            ]);
            return response()->json([
                "success" => true,
                "msgText" => $questions->count() . ' Question approved'
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function manageTeacherQuestionPayment(Request $request)
    {

        try {
            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            $ongoing_teachers = Teacher::whereHas('questions', function (Builder $query) use ($currentWeek) {
                $query->where('is_approved', 'yes')->where('payment_status', 'pending')->whereBetween('created_at', [$currentWeek['weekStartDate'], $currentWeek['weekEndDate']]);
            })->get();
            foreach ($ongoing_teachers as $ongoing_teacher) {
                $questions = Question::latest()->where('teacher_id', $ongoing_teacher->id)->where('payment_status', 'pending')->whereBetween('created_at', [$currentWeek['weekStartDate'], $currentWeek['weekEndDate']])->get();
                $ongoing_teacher->total_questions = $questions->count();
                $ongoing_teacher->payable_amount = $questions->SUM('payable_amount');
                $ongoing_teacher->weekStart = $now->startOfWeek()->format('d M');
                $ongoing_teacher->weekEnd = $now->endOfWeek()->format('d M');
                $ongoing_teacher->latest_date = $questions->first()->created_at ?? '-';
            }
            $pending_teachers = Teacher::whereHas('questions', function (Builder $query) use ($weekStartDate) {
                $query->where('is_approved', 'yes')->where('payment_status', 'pending')->where('created_at', '<', $weekStartDate);
            })->get();
            foreach ($pending_teachers as $pending_teacher) {
                $questions = Question::latest()->where('teacher_id', $pending_teacher->id)->where('created_at', '<', $weekStartDate)->where('payment_status', 'pending')->get();
                $pending_teacher->total_questions = $questions->count();
                $pending_teacher->payable_amount = $questions->SUM('payable_amount');
                $pending_teacher->latest_date = $questions->first()->created_at ?? '-';
                $pending_teacher->payOut_from = (isset($questions->last()->created_at)) ? Carbon::parse($questions->last()->created_at)->format('d M Y') : '-';
                $pending_teacher->payOut_to = (isset($questions->first()->created_at)) ? Carbon::parse($questions->first()->created_at)->format('d M Y') : '-';
            }
            $released_payments = TeacherQuestionPayment::latest()->get();
            return view('admin.question.manage-teacher-question-payment')->with([
                'ongoing_teachers' => $ongoing_teachers,
                'pending_teachers' => $pending_teachers,
                'released_payments' => $released_payments
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function fetchQuestionPaymentList($teacher_id, $payment_type)
    {
        try {
            $teacher = Teacher::findOrFail($teacher_id);

            $now = Carbon::now();
            $weekStartDate = Carbon::now()->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = Carbon::now()->endOfWeek()->format('Y-m-d H:i');

            if ($payment_type == 'ongoing') {
                $questions = Question::latest()
                    ->where('teacher_id', $teacher->id)
                    ->where('payment_status', 'pending')
                    ->whereBetween('created_at', [$weekStartDate, $weekEndDate])
                    ->get();
            } elseif ($payment_type == 'pending') {
                $questions = Question::latest()
                    ->where('teacher_id', $teacher->id)
                    ->where('created_at', '<', $weekStartDate)
                    ->where('payment_status', 'pending')
                    ->get();
            } else {
                $questions = Question::latest()
                    ->where('teacher_id', $teacher->id)
                    ->where('payment_status', 'paid')
                    ->get();
            }

            return response()->json([
                "success" => true,
                "html" => view('admin.question.ajax.teacher-question-list')->with([
                    'teacher' => $teacher,
                    'questions' => $questions,
                ])->render(),
            ]);

        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchReleasedQuestionPaymentList($id)
    {
        try {
            $payment = TeacherQuestionPayment::findOrFail($id);

            // ✅ Convert CSV to array
            $question_ids = explode(',', $payment->question_ids);

            // ✅ Fetch questions
            $questions = Question::whereIn('id', $question_ids)->get();

            return response()->json([
                "success" => true,
                "html" => view('admin.question.ajax.teacher-question-list')->with([
                    'questions' => $questions,
                    'teacher' => $payment->teacher
                ])->render(),
            ]);

        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchReleasePaymentQuestion($teacher_id, $payment_type)
    {
        try {
            $teacher = Teacher::findOrFail($teacher_id);
            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            if ($payment_type == 'ongoing') {
                $questions = Question::latest()->where('teacher_id', $teacher->id)->where('payment_status', 'pending')->whereBetween('created_at', [$currentWeek['weekStartDate'], $currentWeek['weekEndDate']])->get();
            } elseif ($payment_type == 'pending') {
                $questions = Question::latest()->where('teacher_id', $teacher->id)->where('created_at', '<', $weekStartDate)->where('payment_status', 'pending')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('admin.question.ajax.release-payment')->with([
                    'teacher' => $teacher,
                    'payment_type' => $payment_type,
                    'questions' => $questions,
                    'question_ids' => implode(',', $questions->pluck('id')->toArray())
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function submitReleasePaymentQuestion(Request $request, $teacher_id, $payment_type)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'payment_mode' => 'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $teacher = Teacher::findOrFail($teacher_id);
                $now = Carbon::now();
                $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
                $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
                $currentWeek = array(
                    'weekStartDate' => $weekStartDate,
                    'weekEndDate' => $weekEndDate
                );
                $question_ids = $request->question_ids;
                while (true) {
                    $transaction_number = 'TRN-' . random_int(100000, 999999);
                    if (!TeacherQuestionPayment::where('transaction_number', $transaction_number)->exists()) {
                        break;
                    }
                }
                if ($payment_type == 'ongoing') {
                    $questions = Question::latest()->whereIn('id', explode(',', $question_ids))->where('teacher_id', $teacher->id)->where('payment_status', 'pending')->whereBetween('created_at', [$currentWeek['weekStartDate'], $currentWeek['weekEndDate']])->get();
                    $payment_for_week_start = (isset($questions->last()->created_at)) ? Carbon::parse($questions->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($questions->first()->created_at)) ? Carbon::parse($questions->first()->created_at)->format('d M Y') : '-';
                    Question::whereIn('id', explode(',', $question_ids))->where('teacher_id', $teacher->id)->where('payment_status', 'pending')->whereBetween('created_at', [$currentWeek['weekStartDate'], $currentWeek['weekEndDate']])->update([
                        'payment_status' => 'paid',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);
                    TeacherQuestionPayment::create([
                        'teacher_id' => $teacher->id,
                        'total_billed_questions' => $questions->count(),
                        'total_billed_amount' => $questions->SUM('payable_amount'),
                        'question_ids' => $question_ids,
                        'payment_mode' => $request->payment_mode,
                        'transaction_number' => $transaction_number,
                        'payment_release_date' => now(),
                        'payment_for_week_start' => $payment_for_week_start,
                        'payment_for_week_end' => $payment_for_week_end,
                        'teacher_payment_status' => 'released',
                    ]);
                } elseif ($payment_type == 'pending') {
                    $questions = Question::latest()->whereIn('id', explode(',', $question_ids))->where('teacher_id', $teacher->id)->where('created_at', '<', $weekStartDate)->where('payment_status', 'pending')->get();
                    $payment_for_week_start = (isset($questions->last()->created_at)) ? Carbon::parse($questions->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($questions->first()->created_at)) ? Carbon::parse($questions->first()->created_at)->format('d M Y') : '-';
                    Question::whereIn('id', explode(',', $question_ids))->where('teacher_id', $teacher->id)->where('created_at', '<', $weekStartDate)->where('payment_status', 'pending')->update([
                        'payment_status' => 'paid',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);
                    TeacherQuestionPayment::create([
                        'teacher_id' => $teacher->id,
                        'total_billed_questions' => $questions->count(),
                        'total_billed_amount' => $questions->SUM('payable_amount'),
                        'question_ids' => $question_ids,
                        'payment_mode' => $request->payment_mode,
                        'transaction_number' => $transaction_number,
                        'payment_release_date' => now(),
                        'payment_for_week_start' => $payment_for_week_start,
                        'payment_for_week_end' => $payment_for_week_end,
                        'teacher_payment_status' => 'released',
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
                    'code' => 400,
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

    public function questionPaymentInvoice($teacher_question_payment_id)
    {
        try {
            $released_payment = TeacherQuestionPayment::where('id', $teacher_question_payment_id)->firstOrFail();
            $teacher = Teacher::findOrFail($released_payment->teacher_id);
            $admin = User::findOrFail(2);
            return view('admin.question.question-payment-invoice')->with([
                'teacher' => $teacher,
                'released_payment' => $released_payment,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function fetchCompetitiveTopicByExamCategory($exam_category_id)
    {
        try {
            $exam_category = ExamCategory::findOrFail($exam_category_id);
            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);
            $competitive_topics = CompetitiveTopic::whereIn("exam_category_id", $allchildcategories)->whereNull('parent_id')->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.competitive-topic-by-exam-category-list')->with([
                    'exam_category' => $exam_category,
                    'competitive_topics' => $competitive_topics,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    public function fetchCompetitiveTopicByExamCategorys($exam_category_id)
    {
        try {
            $exam_category = ExamCategory::findOrFail($exam_category_id);
            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);
            $subjectwise = CompetitiveTopic::whereIn("exam_category_id", $allchildcategories)->whereNull('parent_id')->get(['id', 'name']);
            $chapterwise = CompetitiveTopic::whereIn("exam_category_id", $allchildcategories)->whereHas('parent', function ($query) {
                $query->whereNull('parent_id');
            })->get(['id', 'name']);
            $topicwise = CompetitiveTopic::whereIn("exam_category_id", $allchildcategories)->whereHas('parent', function ($query) {
                $query->whereNotNull('parent_id');
            })->get(['id', 'name']);
            $currentaffairs = CompetitiveTopic::whereIn("exam_category_id", [240])->whereNull('parent_id')->get(['id', 'name']);

            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.options')->with([
                    'datas' => $subjectwise,
                ])->render(),

                "html2" => view('admin.ajax.options')->with([
                    'datas' => $chapterwise,
                ])->render(),
                "html3" => view('admin.ajax.options')->with([
                    'datas' => $topicwise,
                ])->render(),
                "html4" => view('admin.ajax.options')->with([
                    'datas' => $currentaffairs,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function uploadedquestion($type)
    {
        $data = [];
        if ($type == "success") {
            $data = session('success_data');
        }
        if ($type == "pending") {
            $data = session('pending_data');
        }
        if ($type == "rejected") {
            $data = session('rejected_data');
        }
        if ($type == "rejecteds") {
            $data = RejectedQuestion::latest()->paginate(10);
        }
        // print_r($data);
        // die();
        return view('admin.question.uploaded-question')->with([
            'datas' => $data,
            'type' => $type,
        ]);
    }
    public function uploadSolutionquestion(Request $request, $id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'file' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $question = Question::findOrFail($id);
                $question->update([
                    'answer' => $request->file->store('answerformatsolution'),
                ]);
                return response()->json([
                    "success" => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    "success" => false,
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
    public function manageDeleteQuestion(Request $request)
    {
        try {
            if ($request->ajax()) {
                $filter_type = $request->filter_type;
                $exam_type = $request->exam_type;
                if ($exam_type == 'course_wise') {
                    $exam_category = Null;
                    $board = Null;
                    $grade = Null;
                    $course = $request->course;
                    $subject = $request->subject;
                    $topic = $request->topic;
                } elseif ($exam_type == 'category_wise') {
                    $exam_category = $request->exam_category;
                    $board = Null;
                    $grade = Null;
                    $course = Null;
                    $subject = Null;
                    $topic = Null;
                } elseif ($exam_type == 'board_wise') {
                    $exam_category = Null;
                    $board = $request->board;
                    $grade = $request->grade;
                    $course = Null;
                    $subject = $request->subject;
                    $topic = $request->topic;
                } else {
                    $exam_category = Null;
                    $board = Null;
                    $grade = Null;
                    $course = Null;
                    $subject = Null;
                    $topic = Null;
                }
                $question_type = $request->question_type;
                $language = $request->language;
                $from_date = $request->from_date;
                $to_date = $request->to_date;
                $enteries = $request->enteries;

                $questions = Question::latest()->where('marked_for_approval', 'yes')->onlyTrashed()->where('is_approved', 'yes')->when($exam_type, function ($query0, $exam_type) {
                    return $query0->where('exam_type', $exam_type);
                })->when($course, function ($query1, $course_id) {
                    return $query1->where('course_id', $course_id);
                })->when($subject, function ($query2, $subject_id) {
                    return $query2->where('subject_id', $subject_id);
                })->when($topic, function ($query3, $topic_id) {
                    return $query3->where('topic_id', $topic_id);
                })->when($question_type, function ($query4, $question_type) {
                    return $query4->where('question_type', $question_type);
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
                })->paginate($request->entries);
                return view('admin.question.ajax.manage-questions-delete')->with([
                    'questions' => $questions,
                    'filter_type' => $filter_type,
                ]);
            } else {
                $courses = Course::all();
                $boards = Board::all();
                $exam_categories = ExamCategory::whereNull('parent_id')->get();
                if ($request->type == 'academics') {
                    $questions = Question::latest()->where('marked_for_approval', 'yes')->where('is_approved', 'yes')->where('exam_type', 'board_wise')->onlyTrashed()->paginate(10);
                    $filter_type = $request->type;
                } elseif ($request->type == 'university') {
                    $questions = Question::latest()->where('marked_for_approval', 'yes')->where('is_approved', 'yes')->where('exam_type', 'course_wise')->onlyTrashed()->paginate(10);
                    $filter_type = $request->type;
                } elseif ($request->type == 'competitive') {
                    $questions = Question::latest()->where('marked_for_approval', 'yes')->where('is_approved', 'yes')->where('exam_type', 'category_wise')->onlyTrashed()->paginate(10);
                    $filter_type = $request->type;
                } else {
                    return redirect(route('admin.manage-question.index', 'type=academics'));
                }
                return view('admin.question.manage-questions-delete')->with([
                    'courses' => $courses,
                    'boards' => $boards,
                    'exam_categories' => $exam_categories,
                    'questions' => $questions,
                    'filter_type' => $filter_type,
                ]);
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function manageremoveQuestion($id)
    {
        DB::beginTransaction();
        try {
            $question = Question::withTrashed()->where('id', $id)->first();
            QuestionDetail::where('question_id', $question->id)->forceDelete();
            $question->forceDelete();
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

    public function bulkDeleteQuestionspermanent(Request $request)
    {
        DB::beginTransaction();
        try {
            $question_ids = array_values(array_filter(explode(',', $request->question_ids)));
            QuestionDetail::whereIn('question_id', $question_ids)->forceDelete();
            Question::whereIn('id', $question_ids)->forceDelete();
            DB::commit();
            return response()->json([
                'success' => true,
                'msgText' => count($question_ids) . ' Question(s) Deleted',
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function bulkDeleteRejectedQuestions(Request $request)
    {
        DB::beginTransaction();
        try {
            $question_ids = array_values(array_filter(explode(',', $request->question_ids)));
            RejectedQuestion::whereIn('id', $question_ids)->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'msgText' => count($question_ids) . ' Question(s) Deleted',
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    public function deleterejectedquestion($id)
    {
        DB::beginTransaction();
        try {
            $question = RejectedQuestion::findOrFail($id);
            $question->delete();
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
}
