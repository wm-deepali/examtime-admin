<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use App\Teacher;
use App\Question;
use App\InterviewScheduleDetailTeacher;
use App\StudentTeacherOnCallLiveStreaming;
use App\LiveClassSchedule;
use App\InterviewTeacherPayment;
use App\TeacherPaymentManage;
use App\StudentTest;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayoutController extends Controller
{
   
   public function index(Request $request)
{
    // =========================
    // DATE FILTER
    // =========================
    if ($request->ajax()) {
        $month = $request->month;
        $year  = $request->year;

        $startdate = date('Y-m-01 00:00', strtotime("1 $month $year"));
        $enddate   = date('Y-m-t 23:59:59', strtotime("1 $month $year"));
    } else {
        $startdate = date('Y-m-01 00:00');
        $enddate   = date('Y-m-d H:i');
    }

    // =========================
    // COMMON FUNCTION (REUSABLE)
    // =========================
    $getTeacherData = function ($startdate, $enddate) {

        $teachers = Teacher::latest()->paginate(10);
        $teacherIds = $teachers->pluck('id');

        // QUESTIONS
        $questions = \App\Question::where('is_current_version',1)->selectRaw('teacher_id, SUM(payable_amount) as total')
            ->whereIn('teacher_id', $teacherIds)
            ->where('is_approved','yes')
            ->where('payment_status','pending')
            ->whereBetween('created_at', [$startdate, $enddate])
            ->groupBy('teacher_id')
            ->pluck('total', 'teacher_id');

        // TEST
        $tests = \App\StudentTest::selectRaw('teacher_id, SUM(payable_amount) as total')
            ->whereIn('teacher_id', $teacherIds)
            ->where('payment_status','pending')
            ->whereBetween('created_at', [$startdate, $enddate])
            ->groupBy('teacher_id')
            ->pluck('total', 'teacher_id');

        // ONCALL
        $oncalls = \App\StudentTeacherOnCallLiveStreaming::selectRaw('teacher_id, SUM(teacher_remuneration_amount_payable) as total')
            ->whereIn('teacher_id', $teacherIds)
            ->where('teacher_payment_status','pending')
            ->where('call_status','completed')
            ->whereBetween('created_at', [$startdate, $enddate])
            ->groupBy('teacher_id')
            ->pluck('total', 'teacher_id');

        // LIVE CLASS
        $lives = \App\LiveClassSchedule::selectRaw('teacher_id, SUM(teacher_remuneration_amount_payable) as total')
            ->whereIn('teacher_id', $teacherIds)
            ->where('teacher_payment_status','pending')
            ->where('call_status','completed')
            ->whereBetween('date', [$startdate, $enddate])
            ->groupBy('teacher_id')
            ->pluck('total', 'teacher_id');

        // INTERVIEW
        $interviews = InterviewTeacherPayment::selectRaw('teacher_id, SUM(amount) as total')
            ->whereIn('teacher_id', $teacherIds)
            ->where('status','pending')
            ->whereBetween('created_at', [$startdate, $enddate])
            ->groupBy('teacher_id')
            ->pluck('total', 'teacher_id');

        // MAP DATA (NO DB CALLS HERE 🔥)
       $collection = $teachers->getCollection()->transform(function ($teacher) use (
    $questions, $tests, $oncalls, $lives, $interviews
) {

    $question = $questions[$teacher->id] ?? 0;
    $test = $tests[$teacher->id] ?? 0;
    $oncall = $oncalls[$teacher->id] ?? 0;
    $live = $lives[$teacher->id] ?? 0;
    $interview = $interviews[$teacher->id] ?? 0;

    $teacher->question_amount_total = $question;
    $teacher->test_amount_total = $test;
    $teacher->oncall_amount_total = $oncall;
    $teacher->live_class_amount_total = $live;
    $teacher->interview_total_amount = $interview;

    $teacher->total_earning = $question + $test + $oncall + $live + $interview;

    return $teacher;
})
->filter(function ($teacher) {
    return $teacher->total_earning > 0; // 🔥 REMOVE ZERO EARNING
})
->values(); // reset index

$teachers->setCollection($collection);

        return $teachers;
    };

    // =========================
    // EARNING (CURRENT MONTH)
    // =========================
    $earningdatas = $getTeacherData($startdate, $enddate);

    // =========================
    // PENDING (PREVIOUS MONTH)
    // =========================
    $startOfPreviousMonth = \Carbon\Carbon::now()->subMonth()->startOfMonth();
    $endOfPreviousMonth   = \Carbon\Carbon::now()->subMonth()->endOfMonth();

    $pendingdatas = $getTeacherData($startOfPreviousMonth, $endOfPreviousMonth);

    // =========================
    // RELEASED
    // =========================
    $releasedatas = TeacherPaymentManage::where('status','released')->paginate(10);

    // =========================
    // AJAX RESPONSE
    // =========================
    if ($request->ajax()) {

        if ($request->type == "earning_detail") {
            return view('admin.payout.ajax.earning-detail', compact('earningdatas'));
        }

        if ($request->type == "pending_detail") {
            return view('admin.payout.ajax.pending-payments', compact('pendingdatas'));
        }

        if ($request->type == "release_detail") {
            return view('admin.payout.ajax.released-payments', compact('releasedatas'));
        }
    }

    // =========================
    // NORMAL RESPONSE
    // =========================
    return view('admin.payout.index', compact(
        'earningdatas',
        'pendingdatas',
        'releasedatas'
    ));
}

   public function fetchReleasePaymentall($teacher_id, $payment_type)
   {
    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $startOfPreviousMonth = Carbon::now()->subMonth()->startOfMonth();
        $endOfPreviousMonth   = Carbon::now()->subMonth()->endOfMonth();

        // =========================
        // QUESTION
        // =========================
        $questions = Question::where('is_current_version',1)->where('teacher_id', $teacher_id)
            ->where('payment_status', 'pending')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->sum('payable_amount');

        // =========================
        // TEST
        // =========================
        $test = StudentTest::where('teacher_id', $teacher_id)
            ->where('payment_status', 'pending')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->sum('payable_amount');

        // =========================
        // ONCALL
        // =========================
        $oncall = StudentTeacherOnCallLiveStreaming::where('teacher_id', $teacher_id)
            ->where('teacher_payment_status', 'pending')
            ->where('call_status', 'completed')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->sum('teacher_remuneration_amount_payable');

        // =========================
        // LIVE CLASS
        // =========================
        $liveclas = LiveClassSchedule::where('teacher_id', $teacher_id)
            ->where('teacher_payment_status', 'pending')
            ->where('call_status', 'completed')
            ->whereBetween('date', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->sum('teacher_remuneration_amount_payable');

        // =========================
        // INTERVIEW (FIXED)
        // =========================
        $interview = InterviewTeacherPayment::where('teacher_id', $teacher_id)
            ->where('status', 'pending')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->sum('amount');

        // =========================
        // TOTAL
        // =========================
        $totalamount = $questions + $test + $oncall + $liveclas + $interview;

        // =========================
        // GST / CHARGES
        // =========================
        $gstsetting = \App\GstSetting::first();

        $totalamounts = $totalamount
            - ($totalamount * $gstsetting->admin_charges / 100)
            - ($totalamount * $gstsetting->other_charges / 100);

        return response()->json([
            "success" => true,
            "html" => view('admin.payout.ajax.release-payment')->with([
                'teacher' => $teacher,
                'payment_type' => $payment_type,
                'totalamount' => round($totalamounts, 2),
            ])->render(),
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}
    
   public function submitReleasePaymentall(Request $request)
   {
    $requestData = $request->all();
    // ❌ remove dd

    $validator = Validator::make($requestData, [
        'teacher_id' => 'required',
        'payment_method' => 'required',
        'payment_date' => 'required',
        'transaction_id' => 'required',
        'remarks' => 'required',
        'upload_screenshot' => 'required|image|mimes:jpg,png,svg,jpeg',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'code' => 422,
            'errors' => $validator->errors(),
        ]);
    }

    // ================= FILE UPLOAD =================
    if ($request->hasFile('upload_screenshot')) {
        $requestData['upload_screenshot'] =
            $request->file('upload_screenshot')->store('upload_screenshot');
    }

    $teacherId = $request->teacher_id;

    $startOfPreviousMonth = Carbon::now()->subMonth()->startOfMonth();
    $endOfPreviousMonth   = Carbon::now()->subMonth()->endOfMonth();

    DB::beginTransaction();

    try {

        // ================= QUESTIONS =================
        $questions = Question::where('is_current_version',1)->where('teacher_id', $teacherId)
            ->where('payment_status', 'pending')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->pluck('id');

        Question::where('is_current_version',1)->whereIn('id', $questions)->update([
            'payment_status' => 'paid',
            'payment_mode' => $request->payment_method,
            'payment_release_date' => now(),
        ]);

        // ================= TEST =================
        $tests = StudentTest::where('teacher_id', $teacherId)
            ->where('payment_status', 'pending')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->pluck('id');

        StudentTest::whereIn('id', $tests)->update([
            'payment_status' => 'paid',
            'payment_mode' => $request->payment_method,
            'payment_release_date' => now(),
        ]);

        // ================= ONCALL =================
        $oncalls = StudentTeacherOnCallLiveStreaming::where('teacher_id', $teacherId)
            ->where('teacher_payment_status', 'pending')
            ->where('call_status', 'completed')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->pluck('id');

        StudentTeacherOnCallLiveStreaming::whereIn('id', $oncalls)->update([
            'teacher_payment_status' => 'released',
            'payment_mode' => $request->payment_method,
            'payment_release_date' => now(),
        ]);

        // ================= LIVE CLASS =================
        $livecalls = LiveClassSchedule::where('teacher_id', $teacherId)
            ->where('teacher_payment_status', 'pending')
            ->where('call_status', 'completed')
            ->whereBetween('date', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->pluck('id');

        LiveClassSchedule::whereIn('id', $livecalls)->update([
            'teacher_payment_status' => 'released', // ✅ FIXED
            'payment_mode' => $request->payment_method,
            'payment_release_date' => now(),
        ]);

        // ================= INTERVIEW (FIXED TABLE) =================
        $interview = InterviewTeacherPayment::where('teacher_id', $teacherId)
            ->where('status', 'pending')
            ->whereBetween('created_at', [$startOfPreviousMonth, $endOfPreviousMonth])
            ->pluck('id');

        InterviewTeacherPayment::whereIn('id', $interview)->update([
            'status' => 'paid',
        ]);

        // ================= SAVE LOG =================
        $extraData = [
            'teacher_id' => $teacherId,
            'question_id' => $questions->implode(","),
            'testpaper_id' => $tests->implode(","),
            'oncall_id' => $oncalls->implode(","),
            'liveclass_id' => $livecalls->implode(","),
            'interview_id' => $interview->implode(","),

            'payment_status' => "paid",
            'payment_for_start_date' => $startOfPreviousMonth->format('d M'),
            'payment_for_end_date' => $endOfPreviousMonth->format('t M'),
            'status' => "released",
        ];

        $finalData = array_merge($requestData, $extraData);

        TeacherPaymentManage::create($finalData);

        DB::commit();

        return response()->json([
            'status' => true,
            'message' => 'Payment Released Successfully',
        ]);

    } catch (\Exception $e) {

        DB::rollback();

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong',
            'error' => $e->getMessage(),
        ]);
    }
}
    
    public function fetchEarningSummary($teacher_id)
{
    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $start = Carbon::now()->startOfMonth();
        $end   = Carbon::now();

        // ================= QUESTIONS =================
        $questions = Question::where('is_current_version',1)->where('teacher_id', $teacher_id)
            ->where('payment_status','pending')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        // ================= TEST =================
        $tests = StudentTest::where('teacher_id', $teacher_id)
            ->where('payment_status','pending')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        // ================= ONCALL =================
        $oncalls = StudentTeacherOnCallLiveStreaming::where('teacher_id', $teacher_id)
            ->where('teacher_payment_status','pending')
            ->where('call_status','completed')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        // ================= LIVE =================
        $live = LiveClassSchedule::where('teacher_id', $teacher_id)
            ->where('teacher_payment_status','pending')
            ->where('call_status','completed')
            ->whereBetween('date', [$start, $end])
            ->get();

        // ================= INTERVIEW =================
        $interview = InterviewTeacherPayment::where('teacher_id', $teacher_id)
            ->where('status','pending')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return response()->json([
            "success" => true,
            "html" => view('admin.payout.ajax.earning-summary')->with([
                'teacher' => $teacher,
                'questions' => $questions,
                'tests' => $tests,
                'oncalls' => $oncalls,
                'live' => $live,
                'interview' => $interview,
            ])->render(),
        ]);

    } catch (\Exception $e) {

        return response()->json([
            "success" => false,
            "msgText" => $e->getMessage(),
        ]);
    }
}

public function fetchReleasedSummary($id)
{
    try {

        $payment = TeacherPaymentManage::findOrFail($id);

        // ================= IDS =================
        $questionIds = array_filter(explode(',', $payment->question_id));
        $testIds     = array_filter(explode(',', $payment->testpaper_id));
        $oncallIds   = array_filter(explode(',', $payment->oncall_id));
        $liveIds     = array_filter(explode(',', $payment->liveclass_id));
        $interviewIds= array_filter(explode(',', $payment->interview_id));

        // ================= FETCH DATA =================
        $questions = Question::whereIn('id', $questionIds)->get();
        $tests     = StudentTest::whereIn('id', $testIds)->get();
        $oncalls   = StudentTeacherOnCallLiveStreaming::whereIn('id', $oncallIds)->get();
        $live      = LiveClassSchedule::whereIn('id', $liveIds)->get();
        $interview = InterviewTeacherPayment::whereIn('id', $interviewIds)->get();

        return response()->json([
            "success" => true,
            "html" => view('admin.payout.ajax.released-summary')->with([
                'payment' => $payment,
                'teacher' => $payment->teacher,
                'questions' => $questions,
                'tests' => $tests,
                'oncalls' => $oncalls,
                'live' => $live,
                'interview' => $interview,
            ])->render(),
        ]);

    } catch (\Exception $e) {

        return response()->json([
            "success" => false,
            "msgText" => $e->getMessage(),
        ]);
    }
}

public function fetchPendingSummary($teacher_id)
{
    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $start = Carbon::now()->subMonth()->startOfMonth();
        $end   = Carbon::now()->subMonth()->endOfMonth();

        // ================= QUESTIONS =================
        $questions = Question::where('is_current_version',1)->where('teacher_id', $teacher_id)
            ->where('payment_status','pending')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        // ================= TEST =================
        $tests = StudentTest::where('teacher_id', $teacher_id)
            ->where('payment_status','pending')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        // ================= ONCALL =================
        $oncalls = StudentTeacherOnCallLiveStreaming::where('teacher_id', $teacher_id)
            ->where('teacher_payment_status','pending')
            ->where('call_status','completed')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        // ================= LIVE =================
        $live = LiveClassSchedule::where('teacher_id', $teacher_id)
            ->where('teacher_payment_status','pending')
            ->where('call_status','completed')
            ->whereBetween('date', [$start, $end])
            ->get();

        // ================= INTERVIEW =================
        $interview = InterviewTeacherPayment::where('teacher_id', $teacher_id)
            ->where('status','pending')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return response()->json([
            "success" => true,
            "html" => view('admin.payout.ajax.pending-summary')->with([ // ✅ reuse same UI
                'teacher' => $teacher,
                'questions' => $questions,
                'tests' => $tests,
                'oncalls' => $oncalls,
                'live' => $live,
                'interview' => $interview,
            ])->render(),
        ]);

    } catch (\Exception $e) {

        return response()->json([
            "success" => false,
            "msgText" => $e->getMessage(),
        ]);
    }
}

    public function manageTrasactionQuestion(Request $request,$id="")
    {
        try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = Question::where('is_current_version',1)->latest()
                ->whereNotNull('teacher_id')
                ->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })
                ->where('marked_for_approval', 'yes')
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('created_at', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('created_at', $year);
                })
                ->where('is_approved', 'yes')
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-question')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = Question::where('is_current_version',1)->latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('created_at', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('marked_for_approval','yes')->where('is_approved',"yes")->paginate(10);
                
                $teachers = Teacher::whereHas('questions')->get();
                return view('admin.transaction-summary.manage-transaction-question')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTrasactiontestpaper(Request $request,$id="")
    {
        try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = StudentTest::latest()
                ->whereNotNull('teacher_id')
                ->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('created_at', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('created_at', $year);
                })
                 ->where('result_status',"generated")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-testpaper')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = StudentTest::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('created_at', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('result_status',"generated")->paginate(10);
                
                $teachers = Teacher::whereHas('student_tests')->get();
                return view('admin.transaction-summary.manage-transaction-testpaper')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTrasactionOnCalls(Request $request,$id="")
    {
        try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = StudentTeacherOnCallLiveStreaming::latest()
                ->whereNotNull('teacher_id')
                ->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('created_at', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('created_at', $year);
                })
                 ->where('call_status',"completed")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-oncalls')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = StudentTeacherOnCallLiveStreaming::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('created_at', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('call_status',"completed")->paginate(10);
                
                $teachers = Teacher::whereHas('student_teacher_on_call_live_streamings')->get();
                return view('admin.transaction-summary.manage-transaction-oncalls')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTrasactionliveclass(Request $request,$id="")
    {
         try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = LiveClassSchedule::latest()
                ->whereNotNull('teacher_id')
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('date', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('date', $year);
                })
                 ->where('call_status',"completed")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-liveclass')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = LiveClassSchedule::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('date', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('call_status',"completed")->paginate(10);
                
                $teachers = Teacher::whereHas('student_teacher_live_class')->get();
                return view('admin.transaction-summary.manage-transaction-liveclass')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTrasactioninterview(Request $request,$id="")
    {
         try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = InterviewScheduleDetailTeacher::latest()
                ->whereNotNull('teacher_id')
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', 'like' ,'%'.$teacher.'%');
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('date', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('date', $year);
                })
                 ->where('call_status',"completed")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-interview')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = InterviewScheduleDetailTeacher::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id','like' ,'%'.decrypt($id)["id"].'%')->whereBetween('date', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('call_status',"completed")->paginate(10);
                
                $teachers = Teacher::all();
                return view('admin.transaction-summary.manage-transaction-interview')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
}
