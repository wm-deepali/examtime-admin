<?php

namespace App\Http\Controllers\teacher;

use App\GradeSystem;
use App\Http\Controllers\Controller;
use App\PercentageSystem;
use App\StudentTest;
use App\StudentTestDetail;
use App\StudentTestResult;
use App\Teacher;
use App\TeacherTestPayment;
use App\User;
use App\Student;
use App\StudentTestDetailQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Webklex\PDFMerger\Facades\PDFMergerFacade as PDFMerger;
use Illuminate\Support\Facades\File;
class TestController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     
    public function index(Request $request)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            if($request->ajax()) {
                if($request->exam_type == 'board_wise') {
                    $board_wise_student_tests = StudentTest::with(['test' => function ($query) {
                                                $query->withTrashed();
                                                }])->has('student')->latest()->where('exam_type','board_wise')->where('test_status','submitted')->where('teacher_id',$teacher->id)->paginate(10);
                    return view('teacher.test.ajax.test-board-wise')->with([
                        'board_wise_student_tests' => $board_wise_student_tests,
                    ]);
                }
                if($request->exam_type == 'course_wise') {
                    $course_wise_student_tests = StudentTest::with(['test' => function ($query) {
                                                    $query->withTrashed();
                                                }])->has('student')->latest()->where('exam_type','course_wise')->where('test_status','submitted')->where('teacher_id',$teacher->id)->paginate(10);
                        return view('teacher.test.ajax.test-course-wise')->with([
                        'course_wise_student_tests' => $course_wise_student_tests,
                    ]);
                }
                if($request->exam_type == 'category_wise') {
                    $category_wise_student_tests = StudentTest::with(['test' => function ($query) {
                                                    $query->withTrashed();
                                                    }])->has('student')->latest()->where('exam_type','category_wise')->where('test_status','submitted')->where('teacher_id',$teacher->id)->paginate(10);
                    return view('teacher.test.ajax.test-category-wise')->with([
                        'category_wise_student_tests' => $category_wise_student_tests,
                    ]);    
                }
            } else {
                $board_wise_student_tests = StudentTest::with(['test' => function ($query) {
                                                $query->withTrashed();
                                            }])->has('student')->latest()->where('exam_type','board_wise')->where('test_status','submitted')->where('teacher_id',$teacher->id)->paginate(10);
                $course_wise_student_tests = StudentTest::with(['test' => function ($query) {
                                                $query->withTrashed();
                                            }])->has('student')->latest()->where('exam_type','course_wise')->where('test_status','submitted')->where('teacher_id',$teacher->id)->paginate(10);
                $category_wise_student_tests = StudentTest::with(['test' => function ($query) {
                                                    $query->withTrashed();
                                                }])->has('student')->latest()->where('exam_type','category_wise')->where('test_status','submitted')->where('teacher_id',$teacher->id)->paginate(10);
                return view('teacher.test.index')->with([
                    'board_wise_student_tests' => $board_wise_student_tests,
                    'course_wise_student_tests' => $course_wise_student_tests,
                    'category_wise_student_tests' => $category_wise_student_tests,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            
            $student_test = StudentTest::with(['test' => function ($query) {
                $query->withTrashed();
            }])->where('id',$id)->where('teacher_id',$teacher->id)->firstOrFail();
            
            $student = Student::findOrFail($student_test->student_id);
            
            return view('teacher.test.show')->with([
                'teacher' => $teacher,
                'student_test' => $student_test,
                'student' =>$student
            ]);
        } catch (\Exception $ex) {

        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function testSummary()
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            return view('teacher.test.summary')->with([
                'teacher' => $teacher,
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
                "html" => view('teacher.ajax.assign-marks')->with([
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
                
                if($student_test_detail->marks !="")
                {
                    $edited_at = date('Y-m-d H:i:s');
                }
                else
                {
                    $edited_at = NULL;
                }
                if($max_marks == $request->marks) {
                    $answer_status = 'correct';
                } elseif($request->marks == 0) {
                    $answer_status = 'incorrect';
                } else {
                    $answer_status = 'partially_correct';
                }
                
                if($student_test_detail->marks_assigned_by != "" && $student_test_detail->marks_assigned_by == "Admin")
                {
                    $amarks = $student_test_detail->marks;
                    $assignnee = 'Admin';
                }
                else
                {
                    $amarks = $request->marks;
                    $assignnee = Auth::guard('teacher')->user()->first_name. " " .Auth::guard('teacher')->user()->last_name;
                }
                $student_test_detail->update([
                    'marks' => $amarks,
                    'remark' => $student_test_detail->remark =="" ?  $request->remark : $student_test_detail->remark,
                    'marks_assigned_by' => $assignnee,
                    'edited_at' =>  $edited_at,
                    'answer_status' => $answer_status,
                ]);
                
                if ($request->hasFile('fileupload')) {

                    $pdfFile = $request->file('fileupload');
                    $path = $pdfFile->store('solution', 'public');
                
                    // Default fields to update
                    $updateData = ['teacher_uploaded' => $path];
                
                    // If either field is empty, also update final_uploaded_file
                    if (empty($student_test_detail->final_uploaded_file) || empty($student_test_detail->admin_uploaded)) {
                        $updateData['final_uploaded_file'] = $path;
                    }
                
                    $student_test_detail->update($updateData);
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
            $total_correct_marks_reasoning = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','reasoningsubjective')->get()->SUM('marks');
            $total_correct_marks_passage = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','passage')->get()->SUM('marks');
            $total_marks_obtained = $student_test_details->SUM('marks');
            $data = array(
                'total_marks_obtained_passage' => $total_correct_marks_passage,
                'total_marks_obtained_reasoning' => $total_correct_marks_reasoning,
            );
            $percentage_obtained = 0;
            if ($student_test->has_negative_marks=='yes') {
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
                'result_status' => 'under_review',
                'result_check_status' => 'Checked and Marks Alloted By Teacher',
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

    public function manageTestPayment()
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
            $ongoing_teachers = Teacher::where('id',$teacher->id)->whereHas('student_tests',function(Builder $query) use($currentWeek){
                $query->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']]);
            })->get();
            foreach($ongoing_teachers as $ongoing_teacher) {
                $student_tests = StudentTest::latest()->where('teacher_id',$ongoing_teacher->id)->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
                $ongoing_teacher->total_tests = $student_tests->count();
                $ongoing_teacher->payable_amount = $student_tests->SUM('payable_amount');
                $ongoing_teacher->weekStart = $now->startOfWeek()->format('d M');
                $ongoing_teacher->weekEnd = $now->endOfWeek()->format('d M');
                $ongoing_teacher->latest_date = $student_tests->first()->created_at ?? '-';
            }
            $pending_teachers = Teacher::where('id',$teacher->id)->whereHas('student_tests',function(Builder $query) use($weekStartDate){
                $query->where('payment_status','pending')->where('created_at','<',$weekStartDate);
            })->get();
            foreach($pending_teachers as $pending_teacher) {
                $student_tests = StudentTest::latest()->where('teacher_id',$pending_teacher->id)->where('created_at','<',$weekStartDate)->where('payment_status','pending')->get();
                $pending_teacher->total_tests = $student_tests->count();
                $pending_teacher->payable_amount = $student_tests->SUM('payable_amount');
                $pending_teacher->latest_date = $student_tests->first()->created_at ?? '-';
                $pending_teacher->payOut_from = (isset($student_tests->last()->created_at)) ? Carbon::parse($student_tests->last()->created_at)->format('d M Y') : '-';
                $pending_teacher->payOut_to = (isset($student_tests->first()->created_at)) ? Carbon::parse($student_tests->first()->created_at)->format('d M Y') : '-';
            }
            $released_payments = TeacherTestPayment::where('teacher_id',$teacher->id)->latest()->get();
            return view('teacher.test.manage-test-payment')->with([
                'ongoing_teachers' => $ongoing_teachers,
                'pending_teachers' => $pending_teachers,
                'released_payments' => $released_payments
            ]);
        } catch(\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function testPaymentInvoice($teacher_test_payment_id)
    {
        try {
            $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $released_payment = TeacherTestPayment::where('teacher_id',$teacher->id)->where('id',$teacher_test_payment_id)->firstOrFail();
            $admin = User::findOrFail(2);
            return view('teacher.test.test-payment-invoice')->with([
                'teacher' => $teacher,
                'released_payment' => $released_payment,
                'admin' => $admin,
            ]);
        } catch(\Exception $ex) {
            dd($ex->getMessage());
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
                    'teacher_test_solution_url' => $path,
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
                
                
                if($request->result_status == 'under_review')
                {
                    $student_test->update([
                        'result_status' => 'under_review',
                    ]);
                    $this->updatestudentresult($request->test_id);
                }
                
                
                if ($request->hasFile('file')) 
                {
                    $pdfFile = $request->file('file');
                    $path = $pdfFile->store('testsolution', 'public');
                     $student_test->update([
                        'test_solution_url' => $path,
                        'teacher_test_solution_url' => $path,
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
            $total_correct_marks_reasoning = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','reasoningsubjective')->get()->SUM('marks');
            $total_correct_marks_passage = StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','passage')->get()->SUM('marks');
            $total_marks_obtained = $student_test_details->SUM('marks');
            $data = array(
                'total_marks_obtained_passage' => $total_correct_marks_passage,
                'total_marks_obtained_reasoning' => $total_correct_marks_reasoning,
            );
            $percentage_obtained = 0;
            if ($student_test->has_negative_marks=='yes') {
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
                'result_status' => 'under_review',
                'result_check_status' => 'Checked and Marks Alloted By Teacher',
            ]);
            $student_test_result->update([
                'result_info' => $result_info,
            ]);
            $generated_results = StudentTestResult::whereHas('student_test',function (Builder $query) use($student_test) {
                $query->where('test_id',$student_test->test_id)->where('result_status','under_review');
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
                
                
                if($student_test_detail_question->marks_assigned_by != "" && $student_test_detail_question->marks_assigned_by == "Admin")
                {
                    $amarks = $student_test_detail_question->marks;
                    $assignnee = 'Admin';
                }
                else
                {
                    $amarks = $request->marks;
                    $assignnee = Auth::guard('teacher')->user()->first_name. " " .Auth::guard('teacher')->user()->last_name;
                }
                
                $student_test_detail_question->update([
                    'marks' => $amarks,
                    'remarks' => $student_test_detail_question->remarks == "" ?  $request->remark : $student_test_detail_question->remarks,
                    'marks_assigned_by' => $assignnee,
                ]);
                
                
                if ($request->hasFile('fileupload')) {

                    $pdfFile = $request->file('fileupload');
                    $path = $pdfFile->store('solution', 'public');
                
                    // Default fields to update
                    $updateData = ['teacher_uploaded' => $path];
                
                    // If either field is empty, also update final_uploaded_file
                    if (empty($student_test_detail_question->final_uploaded_file) || empty($student_test_detail_question->admin_uploaded)) {
                        $updateData['final_uploaded_file'] = $path;
                    }
                
                    $student_test_detail_question->update($updateData);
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
                    'marks_assigned_by' => $assignnee,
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




            