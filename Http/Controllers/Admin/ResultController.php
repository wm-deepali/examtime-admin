<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\GradeSystem;
use App\PercentageSystem;
use App\Student;
use App\StudentTest;
use App\StudentTestDetail;
use App\StudentTestDetailQuestion;
use App\StudentTestResult;
use App\Teacher;
use App\University;
use App\Grade;
use App\Semester;
use App\TestLevel;
use App\Board;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Webklex\PDFMerger\Facades\PDFMergerFacade as PDFMerger;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;


class ResultController extends Controller
{ 
    public function index(Request $request)
    {
        $student_tests = StudentTest::select(
        'student_tests.*',
        DB::raw("
            (
                SUM(
                    CASE 
                        WHEN std.answer_status IN ('correct', 'partially_correct') 
                        THEN std.marks 
                        ELSE 0 
                    END
                )
                -
                SUM(
                    CASE 
                        WHEN std.answer_status = 'incorrect' 
                        THEN 
                            CASE
                                WHEN student_tests.negative_marks_per_question_mcq > 0 
                                    THEN student_tests.negative_marks_per_question_mcq
                                WHEN student_tests.negative_marks_per_question_mca > 0 
                                    THEN student_tests.negative_marks_per_question_mca
                                WHEN student_tests.negative_marks_per_question_digit_numeric > 0 
                                    THEN student_tests.negative_marks_per_question_digit_numeric
                                WHEN student_tests.negative_marks_per_question_passage > 0 
                                    THEN student_tests.negative_marks_per_question_passage
                                WHEN student_tests.negative_marks_per_question_reasoning > 0 
                                    THEN student_tests.negative_marks_per_question_reasoning
                                WHEN student_tests.negative_marks_per_question_true_false > 0 
                                    THEN student_tests.negative_marks_per_question_true_false
                                WHEN student_tests.negative_marks_per_question_fill_in_the_blank > 0 
                                    THEN student_tests.negative_marks_per_question_fill_in_the_blank
                                ELSE 0
                            END
                        ELSE 0
                    END
                )
            ) AS obtained_marks
        ")
    )
    ->leftJoin('student_test_details as std', 'std.student_test_id', '=', 'student_tests.id')
    ->groupBy('student_tests.id')->has('student')->latest()->where('result_status','generated')->paginate(10);
        if($request->ajax()) {
            return view('admin.student.ajax.manage-results')->with([
                'student_tests' => $student_tests,
            ]);
        } else {
            return view('admin.student.manage-result')->with([
                'student_tests' => $student_tests,
            ]);
        }
    }
   
    public function create()
    {
        return view('admin.student.add-result');
    }

    public function show($id)
    {
        try {
            $student_test = StudentTest::with(['test' => function ($query) {
    $query->withTrashed();
}])->findOrFail($id);

            $student = Student::findOrFail($student_test->student_id);
            return view('admin.student.view-result')->with([
                'student_test' => $student_test,
                'student' => $student,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function allTests(Request $request)
    {
        $universities = Cache::remember('universities', 3600, function () {
            return University::select('id', 'name')->get();
        });
    
        $boards = Cache::remember('boards', 3600, function () {
            return Board::select('id', 'name')->get();
        });
    
        $competitive_commissions = Cache::remember('competitive_commissions', 3600, function () {
            return CompetitiveCommission::select('id', 'name')->get();
        });
    
        $filter_type = $request->type;
    
        $examConfig = [
            'academics'   => 'board_wise',
            'university'  => 'course_wise',
            'competitive' => 'category_wise'
        ];
    
        if (!isset($examConfig[$request->type])) {
            return redirect(route('admin.all-tests', 'type=competitive'));
        }

        $exam_type = $examConfig[$request->type];
    
        $query = StudentTest::select(
        'student_tests.*',
        DB::raw("
            (
                SUM(
                    CASE 
                        WHEN std.answer_status IN ('correct', 'partially_correct') 
                        THEN std.marks 
                        ELSE 0 
                    END
                )
                -
                SUM(
                    CASE 
                        WHEN std.answer_status = 'incorrect' 
                        THEN 
                            CASE
                                WHEN student_tests.negative_marks_per_question_mcq > 0 
                                    THEN student_tests.negative_marks_per_question_mcq
                                WHEN student_tests.negative_marks_per_question_mca > 0 
                                    THEN student_tests.negative_marks_per_question_mca
                                WHEN student_tests.negative_marks_per_question_digit_numeric > 0 
                                    THEN student_tests.negative_marks_per_question_digit_numeric
                                WHEN student_tests.negative_marks_per_question_passage > 0 
                                    THEN student_tests.negative_marks_per_question_passage
                                WHEN student_tests.negative_marks_per_question_reasoning > 0 
                                    THEN student_tests.negative_marks_per_question_reasoning
                                WHEN student_tests.negative_marks_per_question_true_false > 0 
                                    THEN student_tests.negative_marks_per_question_true_false
                                WHEN student_tests.negative_marks_per_question_fill_in_the_blank > 0 
                                    THEN student_tests.negative_marks_per_question_fill_in_the_blank
                                ELSE 0
                            END
                        ELSE 0
                    END
                )
            ) AS obtained_marks
        ")
    )
    ->leftJoin('student_test_details as std', 'std.student_test_id', '=', 'student_tests.id')
    ->groupBy('student_tests.id')->where('student_tests.exam_type', $exam_type)
            ->where('student_tests.test_status', 'submitted')
            //->where('student_tests.number_of_questions_reasoning', '>', 0)
            ->where('result_status','!=' ,'generated')
            ->whereHas('student');
        
        $query->with('student:id,name,registration_number,email,contact');

        $test_levels = Cache::remember("test_levels_{$exam_type}", 3600, function () use ($exam_type) {
            return TestLevel::where('exam_type', $exam_type)->get();
        });
    
        // Apply filters helper
        $this->applyFilters($request, $query);
    
        // Determine active tab or default 'all'
        $active_tab = $request->active_tab ?? 'all';
    
        // Paginate only active tab to improve performance
        switch ($active_tab) {
            case 'pending':
                $tests = (clone $query)->where('result_status', 'pending')->latest()->paginate(10, ['*'], 'pending_page');
                break;
            case 'assigned':
                $tests = (clone $query)->where('result_status', '!=', 'under_review')->whereNotNull('teacher_id')->latest()->paginate(10, ['*'], 'assigned_page');
                break;
            case 'review':
                $tests = (clone $query)->where('result_status', 'under_review')->latest()->paginate(10, ['*'], 'review_page');
                break;
            case 'published':
                $tests = (clone $query)
                    ->where('result_status', 'generated')
                    ->whereNotNull('result_generated_date')
                    ->latest()->paginate(10, ['*'], 'published_page');
                break;
            case 'all':
            default:
                $tests = $query->latest()->paginate(10, ['*'], 'page');
                break;
        }

        if ($request->ajax()) {
            $views = [
                'academics'   => 'admin.student.ajax.all-test-board-wise',
                'university'  => 'admin.student.ajax.all-test-course-wise',
                'competitive' => 'admin.student.ajax.all-test-category-wise',
            ];
    
            return view($views[$request->type], compact(
                'tests', 'active_tab', 'filter_type', 'test_levels', 'universities', 'boards', 'competitive_commissions'
            ));
        }
    
        return view('admin.student.all-tests', compact(
            'tests', 'active_tab', 'filter_type', 'test_levels', 'universities', 'boards', 'competitive_commissions'
        ));
    }

    private function applyFilters($request, &$query)
    {
        $filters = [
            'course_id'        => $request->course,
            'subject_id'       => $request->subject,
            'competitive_topic_ids' => $request->topic,
            'testmode'         => $request->test_mode,
            'test_level_id'    => $request->test_level,
            'test_language'    => $request->language,
            'exam_category_id' => $request->exam_category,
            'board_id'         => $request->board,
            'grade_id'         => $request->grade,
            'paper_type'       => $request->year_type,
            'previous_year'    => $request->year_type == "previous_year" ? $request->year : null,
            'university_id'    => $request->university,
            'semester_id'      => $request->semester,
            'test_type'        => $request->test_type,
        ];
    
        foreach ($filters as $column => $value) {
            if (!empty($value) && $value !== "undefined") {
                $query->where($column, $value);
            }
        }
    
        if ($request->search) {
            $query->where('test_code', 'like', "%{$request->search}%");
        }
    
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
    }









    public function viewTest($id)
    {
        try {
            $student_test = StudentTest::findOrFail($id);
            $student = Student::findOrFail($student_test->student_id);
            // dd($student_test->student_test_details->toArray());
            return view('admin.student.view-student-test')->with([
                'student_test' => $student_test,
                'student' => $student,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function assignMarksToStudentTestDetail($id)
    {
        try {
            $student_test_detail = StudentTestDetail::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.student.ajax.assign-marks')->with([
                    'student_test_detail' => $student_test_detail,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    public function submitMarksToStudentTestDetail(Request $request,$id)
    { 
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'marks' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $student_test_detail = StudentTestDetail::findOrFail($id);
                $student_test = StudentTest::findOrFail($student_test_detail->student_test_id);
                $max_marks = $student_test_detail->max_marks ?? get_question_max_marks($student_test_detail->questiontype, $student_test);
                
                if($request->marks > $max_marks) {
                    return response()->json([
                        'success'=>false,
                        'code' => 422,
                        'errors'=>[
                            'marks' => [
                                'Cannot allot more marks than Max marks'
                            ]
                        ],
                    ]);
                }

                if($max_marks == $request->marks) {
                    $answer_status = 'correct';
                } elseif($request->marks == 0) {
                    $answer_status = 'incorrect';
                } else {
                    $answer_status = 'partially_correct';
                }

                // // if($request->marks > 0) {
                //     $answer_status = 'correct';
                // } else {
                //     $answer_status = 'incorrect';
                // }
                if($student_test_detail->marks !="")
                {
                    $edited_at = date('Y-m-d H:i:s');
                }
                else
                {
                    $edited_at = NULL;
                }
                
                
                $student_test_detail->update([
                    'marks' => $request->marks,
                    'remark' => $request->remark,
                    'marks_assigned_by' => 'Admin',
                    'edited_at' =>  $edited_at,
                    'answer_status' => $answer_status,
                ]);
                
                if ($request->hasFile('fileupload')) 
                {
                    $pdfFile = $request->file('fileupload');
                    $path = $pdfFile->store('solution', 'public');
                    $student_test_detail->update([
                        'admin_uploaded' => $path,
                        'final_uploaded_file' => $path,
                    ]);
                }
                return response()->json([
                    "success" => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    "success" => false,
                    'msgText' =>$ex->getMessage(),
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

    public function generateStudentResult($id)
    {
        DB::beginTransaction();
        try {
            $student_test = StudentTest::findOrFail($id);
            $student_test_details = StudentTestDetail::where('student_test_id',$student_test->id)->get();
            $student_test_result = StudentTestResult::where('student_test_id',$student_test->id)->firstOrFail();
            $total_incorrect_marks = $student_test_result->total_marks_deducted;
            $total_correct_marks_reasoning = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','reasoning_subjective')->get()->SUM('marks');
            $total_correct_marks_passage = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','passage')->get()->SUM('marks');
            $total_marks_obtained = $student_test_details->SUM('marks');
            $data = array(
                'total_marks_obtained_passage' => $total_correct_marks_passage,
                'total_marks_obtained_reasoning' => $total_correct_marks_reasoning,
            );
            $percentage_obtained = 0;
            if($student_test->has_negative_marks=='yes') {
                $percentage_obtained = round((($total_marks_obtained - $total_incorrect_marks)/$student_test->total_marks)*100,2);
                $data['total_final_marks'] = $total_marks_obtained - $total_incorrect_marks ;
                $data['percentage_obtained'] = $percentage_obtained;
                
            } else {
                $percentage_obtained = round(($total_marks_obtained/$student_test->total_marks)*100,2);
                $data['total_final_marks'] = $total_marks_obtained;
                $data['percentage_obtained'] = $percentage_obtained;
            }
            StudentTestResult::where('student_test_id',$student_test->id)->update($data);
            $result_info = Null;
            if($student_test->test_result_system == 'grade') {
                $grade_system = GradeSystem::where('from_percentage','<=',$percentage_obtained)->where('to_percentage','>=',$percentage_obtained)->where('status','active')->first();
                $result_info = $grade_system->grade ?? '-';
            } elseif($student_test->test_result_system == 'percentage') {
                $percentage_system = PercentageSystem::where('from_percentage','<=',$percentage_obtained)->where('to_percentage','>=',$percentage_obtained)->where('status','active')->first();
                $result_info = $percentage_system->division ?? '-';
            }
            if($percentage_obtained < 0) {
                $result_info = 'Failed';
            }
            $student_test->update([
                'result_status' => 'generated',
                'result_check_status' => 'Checked and Marks Alloted By Admin',
                'result_generated_date' => now(),
            ]);
            $student_test_result->update([
                'result_info' => $result_info,
            ]);
            $generated_results = StudentTestResult::whereHas('student_test',function (Builder $query) use($student_test) {
                $query->where('test_id',$student_test->test_id)->where('result_status','generated');
            })->orderBy('percentage_obtained', 'desc')->get();
            $i = 1;
            foreach($generated_results as $generated_result) {
                $generated_result->update([
                    'position' => $i,
                ]);
                $i++;
            }
            DB::commit();
            return response()->json([
                "success" => true,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage().$ex->getLine(),
            ]);
        }
    }

    public function studentTestAssignTeacher($id)
    {
        try {
            $student_test = StudentTest::findOrFail($id);
            if($student_test->exam_type == 'board_wise') {
                $teachers = Teacher::where('test_paper_check','yes')->whereHas('teacher_exam_type_details',function(Builder $query) use($student_test){
                    $query->where('board_id',$student_test->board_id)->where('grade_id',$student_test->grade_id)->where('subject_id',$student_test->subject_id);
                })->get();
            }
            if($student_test->exam_type == 'course_wise') {
                $teachers = Teacher::where('test_paper_check','yes')->whereHas('teacher_exam_type_details',function(Builder $query) use($student_test){
                    $query->where('university_id',$student_test->university_id)->where('course_id',$student_test->course_id)->where('semester_id',$student_test->semester_id)->where('subject_id',$student_test->subject_id);
                })->get();
            }
            if($student_test->exam_type == 'category_wise') {
                
                $teachers = Teacher::where('test_paper_check','yes')->whereHas('teacher_exam_type_details',function(Builder $query) use($student_test){
                    $query->where('exam_category_id',$student_test->exam_category_id)->orWhere('parent_exam_category_id',$student_test->exam_category_id);
                })->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('admin.student.ajax.assign-teacher')->with([
                    'student_test' => $student_test,
                    'teachers' => $teachers,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function submitStudentTestAssign(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'teacher' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $student_test = StudentTest::findOrFail($id);
                $teacher = Teacher::findOrFail($request->teacher);
                $student_test->update([
                    'teacher_id' => $teacher->id,
                    'payable_amount' => $teacher->remuneration_amount_for_test,
                ]);
                return response()->json([
                    "success" => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    "success" => false,
                    'msgText' =>$ex->getMessage(),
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

    public function fetchStudentDetail($id)
    {
        try {
            $student = Student::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.student.ajax.student-detail')->with([
                    'student' => $student,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchTeacherDetail($id)
    {
        try {
            $teacher = Teacher::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.student.ajax.teacher-detail')->with([
                    'teacher' => $teacher,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    public function downloadpdf($id){
        try {
            $student_test = StudentTest::findOrFail($id);
            $student_test_details = StudentTestDetail::where('student_test_id',$id)->get();
           
            $student = Student::findOrFail($student_test->student_id);
            $folderPath = public_path('solution'); // Replace 'your-folder' with the actual folder path
            // Get a list of all files in the folder
            $files = File::files($folderPath);
        
            // Loop through the files and delete each one
                foreach ($files as $file) {
                    File::delete($file);
                }
                $oMerger = PDFMerger::init();
                // $oMerger->addPDF(base_path().'/public/ecmc.pdf', 'all');
                // $oMerger->addPDF(base_path().'/public/Qualitymngmc.pdf', 'all');
                
                
            foreach($student_test_details as $student_test_detail){
                // print_r($student_test_detail->document_answer_given);
                if($student_test_detail->document_answer_given){
                        $oMerger->addPDF(base_path()."/public/storage/".$student_test_detail->document_answer_given, 'all');
                        // /$oMerger->addPDF(base_path().'/public/blank.pdf', 'all');
                    }
                    
                    // $pdf->addPDF("app/public/invoices/invoices20231020180815.pdf");
                
                
            }
                $oMerger->merge();
                $outputPath = public_path('solution/solution.pdf');

                // Save the merged PDF to the specified path
                $oMerger->save($outputPath);
            
                // Provide a download link for the saved PDF
                return response()->download($outputPath);
        } catch (\Exception $ex) {

        }
    }
    
    public function uploadSolution(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'file' => 'required|mimes:pdf',
        ]);
        if($validator->passes()) {
            try {
                $pdfFile = $request->file('file');
                $path = $pdfFile->store('testsolution', 'public');
                $student_test = StudentTest::findOrFail($id);
                $student_test->update([
                    'test_solution_url' => $path,
                    'admin_test_solution_url' => $path,
                ]);
                return response()->json([
                    "success" => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    "success" => false,
                    'msgText' =>$ex->getMessage(),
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
    
    
    
    public function updateTestStatus(Request $request)
    {
        $requestData = $request->all();
        //dd($requestData);
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
           // 'file' => 'nullable|mimes:pdf',
            'result_status'=>'required',
            'test_id'=>'required'
        ]);
        if($validator->passes()) {
            try {
                
                $student_test = StudentTest::findOrFail($request->test_id);
                
                
                if($request->result_status == 'published')
                {
                    $student_test->update([
                        'result_status' => 'generated',
                        'result_generated_date' => date('Y-m-d H:i:s'),
                        'result_check_status' => 'Admin Generated',
                    ]);
                    
                    $this->updatestudentresult($request->test_id);
                }
                else
                {
                     $student_test->update([
                        'result_status' => $request->result_status,
                    ]);
                }
                
                if ($request->hasFile('file')) 
                {
                    $pdfFile = $request->file('file');
                    $path = $pdfFile->store('testsolution', 'public');
                     $student_test->update([
                        'test_solution_url' => $path,
                        'admin_test_solution_url' => $path,
                    ]);
                }
               
                return response()->json([
                    "success" => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    "success" => false,
                    'msgText' =>$ex->getMessage(),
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
    
    public function updatestudentresult($id)
    {
        DB::beginTransaction();
        
            $student_test = StudentTest::findOrFail($id);
            $student_test_details = StudentTestDetail::where('student_test_id',$student_test->id)->get();
            $student_test_result = StudentTestResult::where('student_test_id',$student_test->id)->firstOrFail();
            $total_incorrect_marks = $student_test_result->total_marks_deducted;
            $total_correct_marks_reasoning = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','reasoning_subjective')->get()->SUM('marks');
            $total_correct_marks_passage = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','passage')->get()->SUM('marks');
            $total_marks_obtained = $student_test_details->SUM('marks');
            $data = array(
                'total_marks_obtained_passage' => $total_correct_marks_passage,
                'total_marks_obtained_reasoning' => $total_correct_marks_reasoning,
            );
            $percentage_obtained = 0;
            if($student_test->has_negative_marks=='yes') {
                $percentage_obtained = round((($total_marks_obtained - $total_incorrect_marks)/$student_test->total_marks)*100,2);
                $data['total_final_marks'] = $total_marks_obtained - $total_incorrect_marks ;
                $data['percentage_obtained'] = $percentage_obtained;
                
            } else {
                $percentage_obtained = round(($total_marks_obtained/$student_test->total_marks)*100,2);
                $data['total_final_marks'] = $total_marks_obtained;
                $data['percentage_obtained'] = $percentage_obtained;
            }
            StudentTestResult::where('student_test_id',$student_test->id)->update($data);
            $result_info = Null;
            if($student_test->test_result_system == 'grade') {
                $grade_system = GradeSystem::where('from_percentage','<=',$percentage_obtained)->where('to_percentage','>=',$percentage_obtained)->where('status','active')->first();
                $result_info = $grade_system->grade ?? '-';
            } elseif($student_test->test_result_system == 'percentage') {
                $percentage_system = PercentageSystem::where('from_percentage','<=',$percentage_obtained)->where('to_percentage','>=',$percentage_obtained)->where('status','active')->first();
                $result_info = $percentage_system->division ?? '-';
            }
            if($percentage_obtained < 0) {
                $result_info = 'Failed';
            }
            $student_test->update([
                'result_status' => 'generated',
                'result_check_status' => 'Checked and Marks Alloted By Admin',
                'result_generated_date' => now(),
            ]);
            $student_test_result->update([
                'result_info' => $result_info,
            ]);
            $generated_results = StudentTestResult::whereHas('student_test',function (Builder $query) use($student_test) {
                $query->where('test_id',$student_test->test_id)->where('result_status','generated');
            })->orderBy('percentage_obtained', 'desc')->get();
            $i = 1;
            foreach($generated_results as $generated_result) {
                $generated_result->update([
                    'position' => $i,
                ]);
                $i++;
            }
            DB::commit();
    }
    
    
    
    public function assignMarksToStudentTestDetailQuestion($id)
    {
        try {
            $student_test_detail = StudentTestDetailQuestion::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.student.ajax.sub-question-assign-marks')->with([
                    'student_test_detail_question' => $student_test_detail,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    public function submitMarksToStudentTestDetailQuestion(Request $request,$id)
    { 
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'marks' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $student_test_detail_question = StudentTestDetailQuestion::findOrFail($id);
                $student_test_detail = StudentTestDetail::where('id', $student_test_detail_question->studenttestdetail_id)->first();
                $student_test = StudentTest::findOrFail($student_test_detail->student_test_id);
                $student_test_detailquestion_count = StudentTestDetailQuestion::where('studenttestdetail_id', $student_test_detail->id)->count();
                
                $max_marks = $student_test_detail->max_marks ?? get_passage_max_marks($student_test_detail->passagequestiontype, $student_test);
                
                $check_marks = $student_test_detailquestion_count > 0 ? $max_marks/$student_test_detailquestion_count : 0;
                
                if($request->marks > $check_marks) {
                    return response()->json([
                        'success'=>false,
                        'code' => 422,
                        'errors'=>[
                            'marks' => [
                                'Cannot allot more marks than Max marks'
                            ]
                        ],
                    ]);
                }
                
                $student_test_detailquestion_marks_sum = StudentTestDetailQuestion::where('studenttestdetail_id', $student_test_detail->id)->sum('marks');
                
                
                $student_test_detail_question->update([
                    'marks' => $request->marks,
                    'remarks' => $request->remark,
                    'marks_assigned_by' => 'Admin',
                ]);
                
                if ($request->hasFile('fileupload')) 
                {
                    $pdfFile = $request->file('fileupload');
                    $path = $pdfFile->store('solution', 'public');
                    $student_test_detail_question->update([
                        'admin_uploaded' => $path,
                        'final_uploaded_file' => $path,
                    ]);
                }
                
                
                $student_test_detailquestion_marks_sum = StudentTestDetailQuestion::where('studenttestdetail_id', $student_test_detail->id)->sum('marks');
                 
                if($student_test_detailquestion_marks_sum == $max_marks) {
                    $answer_status = 'correct';
                } elseif($student_test_detailquestion_marks_sum == 0) {
                    $answer_status = 'incorrect';
                } else {
                    $answer_status = 'partially_correct';
                }

                
                if($student_test_detail->marks !="")
                {
                    $edited_at = date('Y-m-d H:i:s');
                }
                else
                {
                    $edited_at = NULL;
                } 
                
                
                $student_test_detail->update([
                    'marks' => $student_test_detailquestion_marks_sum,
                    'marks_assigned_by' => 'Admin',
                    'edited_at' =>  $edited_at,
                    'answer_status' => $answer_status,
                ]);
                
                
                return response()->json([
                    "success" => true,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    "success" => false,
                    'msgText' =>$ex->getMessage(),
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
    
}