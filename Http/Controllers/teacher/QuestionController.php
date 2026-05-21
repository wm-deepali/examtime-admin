<?php

namespace App\Http\Controllers\teacher;

use App\Board;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\Course;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\Question;
use App\QuestionDetail;
use App\Subject;
use App\Teacher;
use App\TeacherQuestionPayment;
use App\TestLevel;
use App\Topic;
use App\University;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('question_creation');
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

            if ($request->ajax()) {
                if ($request->question_type == 'approved') {
                    $approvedquestions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'yes')->whereNotNull('approval_date')->paginate(10);
                    return view('teacher.question.ajax.manage-question-approved')->with([
                        'teacher' => $teacher,
                        'questions' => $approvedquestions,
                    ]);
                }
                if ($request->question_type == 'rejected') {
                    $rejectedquestions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('marked_for_approval', 'yes')->where('is_approved', 'no')->whereNotNull('approval_date')->paginate(10);
                    return view('teacher.question.ajax.manage-question-rejected')->with([
                        'teacher' => $teacher,
                        'questions' => $rejectedquestions,
                    ]);
                }
                if ($request->question_type == 'pending') {
                    $questions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->where('marked_for_approval', 'yes')->paginate(10);
                    return view('teacher.question.ajax.manage-question')->with([
                        'teacher' => $teacher,
                        'questions' => $questions,
                    ]);
                }
                if ($request->question_type == 'draft') {
                    $draftquestions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->where('marked_for_approval', 'no')->paginate(10);
                    return view('teacher.question.ajax.manage-question-draft')->with([
                        'teacher' => $teacher,
                        'draftquestions' => $draftquestions,
                    ]);
                }

            } else {
                $approvedquestions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'yes')->whereNotNull('approval_date')->paginate(10);
                $rejectedquestions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->whereNotNull('approval_date')->paginate(10);
                $questions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->whereNull('approval_date')->paginate(10);
                $draftquestions = Question::latest()->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->where('marked_for_approval', 'no')->paginate(10);
                return view('teacher.question.manage-question')->with([
                    'teacher' => $teacher,
                    'questions' => $questions,
                    'approvedquestions' => $approvedquestions,
                    'rejectedquestions' => $rejectedquestions,
                    'draftquestions' => $draftquestions,
                ]);
            }
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->authorize('question_creation');
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $universities = University::all();
            $boards = Board::all();
            $competitive_commissions = CompetitiveCommission::all();
            $test_levels = TestLevel::where('exam_type', $teacher->exam_type)->get();
            if ($teacher->exam_type == 'board_wise') {
                $filter_type = 'academics';
            }
            if ($teacher->exam_type == 'course_wise') {
                $filter_type = 'university';
            }
            if ($teacher->exam_type == 'category_wise') {
                $filter_type = 'competitive';
            }
            return view('teacher.question.add-question')->with([
                'teacher' => $teacher,
                'universities' => $universities,
                'boards' => $boards,
                'test_levels' => $test_levels,
                'competitive_commissions' => $competitive_commissions,
                'filter_type' => $filter_type,
            ]);
        } catch (\Exception $ex) {

        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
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
            'answer_format' => 'required_if:question_type,practical_assignment|required_if:question_type,reasoningsubjective|required_if:passage_question_type,reasoning_subjective',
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
        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
                $data = array(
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
                    'teacher_id' => $teacher->id,
                    'is_approved' => 'no',
                    'approval_date' => Null,
                    'payment_status' => 'pending',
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
                } elseif ($request->question_type == 'true_false') {
                    $data['answer'] = strtoupper($request->true_false_answer);
                } elseif ($request->question_type == 'practical_assignment') {
                    $data['answer_format'] = $request->answer_format;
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
                    'msgText' => $ex->getMessage(),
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
        $this->authorize('question_creation');
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $question = Question::where('id', $id)->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->where('disabled', 'no')->firstOrFail();
            $filter_type = 'academics';
            if ($question->exam_type == 'course_wise') {
                $filter_type = 'university';
            }
            if ($question->exam_type == 'category_wise') {
                $filter_type = 'competitive';
            }
            return view('teacher.question.edit-question')->with([
                'teacher' => $teacher,
                'question' => $question,
                'filter_type' => $filter_type,
            ]);
        } catch (\Exception $ex) {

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
        $validator = Validator::make($request->all(), [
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
            'answer_format' => 'required_if:question_type,practical_assignment|required_if:question_type,reasoningsubjective|required_if:passage_question_type,reasoning_subjective',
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
        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
                $question = Question::where('id', $id)->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->where('disabled', 'no')->firstOrFail();
                $data = array(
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
                } elseif ($request->question_type == 'true_false') {
                    $data['answer'] = strtoupper($request->true_false_answer);
                } elseif ($request->question_type == 'practical_assignment') {
                    $data['answer_format'] = $request->answer_format;
                }
                if ($request->hasFile('image')) {
                    $data['image'] = $request->image->store('questions');
                    if (isset($question->image) && Storage::exists($question->image)) {
                        Storage::delete($question->image);
                    }
                }
  
               $question->update([
    'is_current_version' => 0
]);

$newData = $question->toArray();

unset(
    $newData['id'],
    $newData['created_at'],
    $newData['updated_at']
);

// overwrite only edited fields
$newData = array_merge($newData, $data);

// version fields
$newData['parent_question_id'] = $question->parent_question_id;
$newData['version_number'] = $question->version_number + 1;
$newData['is_current_version'] = 1;

// fields that should reset after teacher edit
$newData['teacher_id'] = $teacher->id;
$newData['is_approved'] = 'no';
$newData['approval_date'] = null;
$newData['payment_status'] = 'pending';

$newQuestion = Question::create($newData);
                if ($request->question_type == 'passage') {
                    if ($request->passage_question_type == 'true_false') {
                        $questions = json_decode($request->true_false_passage_question);
                        $answers = json_decode($request->true_false_passage_answer);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $newQuestion->id,
                                'question' => $questions[$i],
                                'answer' => strtoupper($answers[$i]),
                            ]);
                        }
                    }
                    if ($request->passage_question_type == 'reasoning_subjective') {
                        $questions = json_decode($request->reasoning_subjective_passage_question);
                        for ($i = 0; $i < count($questions); $i++) {
                            QuestionDetail::create([
                                'question_id' => $newQuestion->id,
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
                                'question_id' => $newQuestion->id,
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

            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

            $question = Question::where('id', $id)
                ->where('is_current_version', 1)
                ->where('teacher_id', $teacher->id)
                ->where('is_approved', 'no')
                ->where('disabled', 'no')
                ->firstOrFail();

            $question->update([
                'disabled' => 'yes'
            ]);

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


    public function markQuestionForApproval(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $question = Question::where('id', $id)->where('is_current_version', 1)->where('teacher_id', $teacher->id)->where('is_approved', 'no')->where('disabled', 'no')->firstOrFail();
            $question->update([
                'marked_for_approval' => 'yes',
                'payable_amount' => $teacher->remuneration_amount_for_question,
            ]);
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

    public function manageQuestionPayment()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

            $now = Carbon::now();

            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');

            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');

            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );

            $ongoing_teachers = Teacher::where('id', $teacher->id)
                ->whereHas('questions', function (Builder $query) use ($currentWeek) {

                    $query->where('is_current_version', 1)
                        ->where('is_approved', 'yes')
                        ->where('payment_status', 'pending')
                        ->whereBetween('created_at', [
                            $currentWeek['weekStartDate'],
                            $currentWeek['weekEndDate']
                        ]);
                })->get();

            foreach ($ongoing_teachers as $ongoing_teacher) {

                $questions = Question::latest()
                    ->where('is_current_version', 1)
                    ->where('teacher_id', $ongoing_teacher->id)
                    ->where('payment_status', 'pending')
                    ->whereBetween('created_at', [
                        $currentWeek['weekStartDate'],
                        $currentWeek['weekEndDate']
                    ])->get();

                $ongoing_teacher->total_questions = $questions->count();

                $ongoing_teacher->payable_amount = $questions->SUM('payable_amount');

                $ongoing_teacher->weekStart = $now->startOfWeek()->format('d M');

                $ongoing_teacher->weekEnd = $now->endOfWeek()->format('d M');

                $ongoing_teacher->latest_date = $questions->first()->created_at ?? '-';
            }

            $pending_teachers = Teacher::where('id', $teacher->id)
                ->whereHas('questions', function (Builder $query) use ($weekStartDate) {

                    $query->where('is_current_version', 1)
                        ->where('is_approved', 'yes')
                        ->where('payment_status', 'pending')
                        ->where('created_at', '<', $weekStartDate);

                })->get();

            foreach ($pending_teachers as $pending_teacher) {

                $questions = Question::latest()
                    ->where('is_current_version', 1)
                    ->where('teacher_id', $pending_teacher->id)
                    ->where('created_at', '<', $weekStartDate)
                    ->where('payment_status', 'pending')
                    ->get();

                $pending_teacher->total_questions = $questions->count();

                $pending_teacher->payable_amount = $questions->SUM('payable_amount');

                $pending_teacher->latest_date = $questions->first()->created_at ?? '-';

                $pending_teacher->payOut_from =
                    (isset($questions->last()->created_at))
                    ? Carbon::parse($questions->last()->created_at)->format('d M Y')
                    : '-';

                $pending_teacher->payOut_to =
                    (isset($questions->first()->created_at))
                    ? Carbon::parse($questions->first()->created_at)->format('d M Y')
                    : '-';
            }

            $released_payments = TeacherQuestionPayment::where('teacher_id', $teacher->id)
                ->latest()
                ->get();

            return view('teacher.question.manage-question-payment')->with([
                'ongoing_teachers' => $ongoing_teachers,
                'pending_teachers' => $pending_teachers,
                'released_payments' => $released_payments
            ]);

        } catch (\Exception $ex) {

            dd($ex->getMessage());
        }
    }


    public function questionPaymentInvoice($teacher_question_payment_id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $released_payment = TeacherQuestionPayment::where('teacher_id', $teacher->id)->where('id', $teacher_question_payment_id)->firstOrFail();
            $admin = User::findOrFail(2);
            return view('teacher.question.question-payment-invoice')->with([
                'teacher' => $teacher,
                'released_payment' => $released_payment,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function fetchExamCategoryByCommission($commission)
    {
        try {
            $competitive_commission = CompetitiveCommission::findOrFail($commission);
            $exam_categories = ExamCategory::whereNull('parent_id')->where('competitive_commission_id', $competitive_commission->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.exam-category-by-commission-list')->with([
                    'competitive_commission' => $competitive_commission,
                    'exam_categories' => $exam_categories,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchCompetitiveTopicByExamCategory($exam_category_id)
    {
        try {
            $exam_category = ExamCategory::findOrFail($exam_category_id);
            $competitive_topics = CompetitiveTopic::where('exam_category_id', $exam_category->id)->whereNull('parent_id')->get();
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
    public function managedeclaration()
    {
        $term = \App\ManageTermContent::where('id', 1)->first();
        $content = $term->content;
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
        $replacements = [
            'TEACHER_NAME' => $teacher->first_name . " " . $teacher->last_name,
            'TEACHER_ADDRESS' => $teacher->address,
            'DATE' => date('dS'),
            'MONTH' => date('M'),
            'YEAR' => date('Y'),
            'CITY' => $teacher->city ? $teacher->city->name : "NA",
            'STATE' => $teacher->state ? $teacher->state->name : "NA",
            'ZIPCODE' => $teacher->pincode,
        ];
        foreach ($replacements as $search => $replace) {
            $content = str_replace("{" . $search . "}", $replace, $content);
        }
        return view('teacher.manage-declaration', compact('teacher', 'content'));
    }
}