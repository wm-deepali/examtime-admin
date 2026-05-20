<?php

namespace App\Http\Controllers\Admin;

use Storage;
use App\Board;
use App\Course;
use App\Teacher;
use App\University;
use App\ExamCategory;
use App\InterviewPackage;
use App\CompetitiveTopic;
use App\InterviewReview;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\CompetitiveCommission;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;
class TeacherInterviewController extends Controller
{

public function manageTeacherInterviewPayment(Request $request)
{
    try {

        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd   = Carbon::now()->endOfWeek();

        // 🟢 ONGOING
        $ongoing_teachers = Teacher::whereHas('interview_schedules_teacher_detail', function ($q) use ($weekStart, $weekEnd) {
            $q->where('teacher_payment_status','pending')
              ->where('status','completed')
              ->whereBetween('date', [$weekStart, $weekEnd]);
        })->get();

        foreach ($ongoing_teachers as $t) {

            $interviews = InterviewScheduleDetailTeacher::where('teacher_id',$t->id)
                ->where('teacher_payment_status','pending')
                ->where('status','completed')
                ->whereBetween('date', [$weekStart, $weekEnd])
                ->get();

            $t->total_interviews = $interviews->count();
            $t->payable_amount = $interviews->sum('teacher_remuneration_amount_payable');
            $t->latest_date = $interviews->first()->date ?? '-';
            $t->weekStart = $weekStart->format('d M');
            $t->weekEnd = $weekEnd->format('d M');
        }

        // 🟡 PENDING
        $pending_teachers = Teacher::whereHas('interview_schedules_teacher_detail', function ($q) use ($weekStart) {
            $q->where('teacher_payment_status','pending')
              ->where('status','completed')
              ->where('date','<',$weekStart);
        })->get();

        foreach ($pending_teachers as $t) {

            $interviews = InterviewScheduleDetailTeacher::where('teacher_id',$t->id)
                ->where('teacher_payment_status','pending')
                ->where('status','completed')
                ->where('date','<',$weekStart)
                ->get();

            $t->total_interviews = $interviews->count();
            $t->payable_amount = $interviews->sum('teacher_remuneration_amount_payable');
            $t->latest_date = $interviews->first()->date ?? '-';

            $t->payOut_from = optional($interviews->last())->date 
                ? Carbon::parse($interviews->last()->date)->format('d M Y') : '-';

            $t->payOut_to = optional($interviews->first())->date 
                ? Carbon::parse($interviews->first()->date)->format('d M Y') : '-';
        }

        $released_payments = TeacherInterviewPayment::latest()->get();

        return view('admin.interview.manage-teacher-interview-payment')->with([
            'ongoing_teachers' => $ongoing_teachers,
            'pending_teachers' => $pending_teachers,
            'released_payments' => $released_payments
        ]);

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

public function fetchInterviewPaymentList($teacher_id, $payment_type)
{
    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd   = Carbon::now()->endOfWeek();

        if($payment_type == 'ongoing') {

            $interviews = InterviewScheduleDetailTeacher::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('status','completed')
                ->whereBetween('date',[$weekStart,$weekEnd])
                ->get();

        } elseif($payment_type == 'pending') {

            $interviews = InterviewScheduleDetailTeacher::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('status','completed')
                ->where('date','<',$weekStart)
                ->get();

        } else {

            $interviews = InterviewScheduleDetailTeacher::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','paid')
                ->get();
        }

        return response()->json([
            "success" => true,
            "html" => view('admin.interview.ajax.teacher-interview-list')->with([
                'teacher' => $teacher,
                'interviews' => $interviews,
            ])->render(),
        ]);

    } catch(\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' =>$ex->getMessage(),
        ]);
    }
}

public function fetchReleasedInterviewPaymentList($id)
{
    try {

        $payment = TeacherInterviewPayment::findOrFail($id);

        $ids = explode(',', $payment->interview_ids);

        $interviews = InterviewScheduleDetailTeacher::whereIn('id',$ids)->get();

        return response()->json([
            "success" => true,
            "html" => view('admin.interview.ajax.teacher-interview-list')->with([
                'interviews' => $interviews,
                'teacher' => $payment->teacher
            ])->render(),
        ]);

    } catch(\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}

public function fetchReleasePaymentInterview($teacher_id, $payment_type)
{
    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd   = Carbon::now()->endOfWeek();

        if($payment_type == 'ongoing') {

            $interviews = InterviewScheduleDetailTeacher::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('status','completed')
                ->whereBetween('date',[$weekStart,$weekEnd])
                ->get();

        } else {

            $interviews = InterviewScheduleDetailTeacher::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('status','completed')
                ->where('date','<',$weekStart)
                ->get();
        }

        return response()->json([
            "success" => true,
            "html" => view('admin.interview.ajax.release-payment')->with([
                'teacher' => $teacher,
                'payment_type' => $payment_type,
                'interviews' => $interviews,
                'interview_ids' => implode(',', $interviews->pluck('id')->toArray())
            ])->render(),
        ]);

    } catch(\Exception $ex){
        return response()->json([
            "success" => false,
            'msgText' =>$ex->getMessage(),
        ]);
    }
}

public function submitReleasePaymentInterview(Request $request, $teacher_id, $payment_type)
{
    $validator = Validator::make($request->all(), [
        'payment_mode' => 'required',
    ]);

    if ($validator->passes()) {

        DB::beginTransaction();

        try {

            $teacher = Teacher::findOrFail($teacher_id);
            $ids = explode(',', $request->interview_ids);

            do {
                $txn = 'TRN-'.random_int(100000,999999);
            } while (TeacherInterviewPayment::where('transaction_number',$txn)->exists());

            $interviews = InterviewScheduleDetailTeacher::whereIn('id',$ids)
                ->where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->get();

            InterviewScheduleDetailTeacher::whereIn('id',$ids)
                ->update([
                    'teacher_payment_status' => 'paid',
                    'payment_mode' => $request->payment_mode,
                    'payment_release_date' => now()
                ]);

$payment_for_week_start = (isset($interviews->last()->created_at)) ? Carbon::parse($interviews->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($interviews->first()->created_at)) ? Carbon::parse($interviews->first()->created_at)->format('d M Y') : '-';
                    
            TeacherInterviewPayment::create([
                'teacher_id' => $teacher->id,
                'total_interviews' => $interviews->count(),
                'total_billed_amount' => $interviews->sum('teacher_remuneration_amount_payable'),
                'interview_ids' => $request->interview_ids,
                'payment_mode' => $request->payment_mode,
                'transaction_number' => $txn,
                'payment_release_date' => now(),
                 'payment_for_week_start' => $payment_for_week_start,
                        'payment_for_week_end' => $payment_for_week_end,
                'teacher_payment_status' => 'released',
            ]);

            DB::commit();

            return response()->json(['success'=>true]);

        } catch(\Exception $ex) {

            DB::rollback();

            return response()->json([
                'success'=>false,
                'msgText'=>$ex->getMessage()
            ]);
        }

    } else {
        return response()->json([
            'success'=>false,
            'errors'=>$validator->errors()
        ]);
    }
}
}
