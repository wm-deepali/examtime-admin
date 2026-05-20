<?php

namespace App\Http\Controllers\Admin;

use Storage;
use App\InterviewTeacherPayment;
use App\TeacherInterviewPayment;
use App\Teacher;
use App\InterviewPackage;
use App\CompetitiveTopic;
use App\InterviewReview;
use App\InterviewScheduleDetailTeacher;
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

        // Ã°Å¸Å¸Â¢ ONGOING
        $ongoing_teachers = Teacher::whereHas('interviewPayments', function ($q) use ($weekStart, $weekEnd) {
            $q->where('status', 'pending')
              ->whereBetween('created_at', [$weekStart, $weekEnd]);
        })->get();

        foreach ($ongoing_teachers as $t) {

            $payments = InterviewTeacherPayment::where('teacher_id', $t->id)
                ->where('status', 'pending')
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->get();

            $t->total_interviews = $payments->count();
            $t->payable_amount = $payments->sum('amount');
            $t->latest_date = optional($payments->first())->created_at ?? '-';
            $t->weekStart = $weekStart->format('d M');
            $t->weekEnd = $weekEnd->format('d M');
        }

        // Ã°Å¸Å¸Â¡ PENDING
        $pending_teachers = Teacher::whereHas('interviewPayments', function ($q) use ($weekStart) {
            $q->where('status', 'pending')
              ->where('created_at', '<', $weekStart);
        })->get();

        foreach ($pending_teachers as $t) {

            $payments = InterviewTeacherPayment::where('teacher_id', $t->id)
                ->where('status', 'pending')
                ->where('created_at', '<', $weekStart)
                ->get();

            $t->total_interviews = $payments->count();
            $t->payable_amount = $payments->sum('amount');
            $t->latest_date = optional($payments->first())->created_at ?? '-';

            $t->payOut_from = optional($payments->last())->created_at
                ? Carbon::parse($payments->last()->created_at)->format('d M Y') : '-';

            $t->payOut_to = optional($payments->first())->created_at
                ? Carbon::parse($payments->first()->created_at)->format('d M Y') : '-';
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

        if ($payment_type == 'ongoing') {

            $payments = InterviewTeacherPayment::where('teacher_id', $teacher->id)
                ->where('status', 'pending')
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->get();

        } elseif ($payment_type == 'pending') {

            $payments = InterviewTeacherPayment::where('teacher_id', $teacher->id)
                ->where('status', 'pending')
                ->where('created_at', '<', $weekStart)
                ->get();

        } else {

            $payments = InterviewTeacherPayment::where('teacher_id', $teacher->id)
                ->where('status', 'paid')
                ->get();
        }

        return response()->json([
            "success" => true,
            "html" => view('admin.interview.ajax.teacher-interview-list')->with([
                'teacher' => $teacher,
                'payments' => $payments,
            ])->render(),
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}

public function fetchReleasedInterviewPaymentList($id)
{
    try {

        $payment = \App\TeacherInterviewPayment::findOrFail($id);

        if (empty($payment->interview_ids)) {
            return response()->json([
                "success" => false,
                "msgText" => "No interview data found for this payment"
            ]);
        }

        // Clean IDs
        $ids = array_map('trim', explode(',', $payment->interview_ids));
        $ids = array_filter($ids);

        // ✅ Fetch REAL payments with relation
        $payments = \App\InterviewTeacherPayment::with('interview')
            ->whereIn('interview_id', $ids)
            ->where('teacher_id', $payment->teacher_id)
            ->get();

        return response()->json([
            "success" => true,
            "html" => view('admin.interview.ajax.teacher-interview-list')->with([
                'teacher' => $payment->teacher,
                'payments' => $payments
            ])->render(),
        ]);

    } catch (\Exception $ex) {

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

        $weekStart = \Carbon\Carbon::now()->startOfWeek();
        $weekEnd   = \Carbon\Carbon::now()->endOfWeek();

        if ($payment_type == 'ongoing') {

            $payments = \App\InterviewTeacherPayment::where('teacher_id', $teacher->id)
                ->where('status', 'pending')
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->get();

        } else {

            $payments = \App\InterviewTeacherPayment::where('teacher_id', $teacher->id)
                ->where('status', 'pending')
                ->where('created_at', '<', $weekStart)
                ->get();
        }

        return response()->json([
            "success" => true,
            "html" => view('admin.interview.ajax.release-payment')->with([
                'teacher' => $teacher,
                'payment_type' => $payment_type,
                'payments' => $payments,
                'payment_ids' => implode(',', $payments->pluck('id')->toArray())
            ])->render(),
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}

public function submitReleasePaymentInterview(Request $request, $teacher_id, $payment_type)
{
    DB::beginTransaction();

    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $ids = explode(',', $request->payment_ids);

        // Generate unique transaction ID
        do {
            $txn = 'TRN-' . random_int(100000, 999999);
        } while (\App\TeacherInterviewPayment::where('transaction_number', $txn)->exists());

        // Get pending payments
        $payments = \App\InterviewTeacherPayment::whereIn('id', $ids)
            ->where('teacher_id', $teacher->id)
            ->where('status', 'pending')
            ->get();

        if ($payments->isEmpty()) {
            throw new \Exception('No valid pending payments found');
        }

        // âœ… Mark payments as PAID
        \App\InterviewTeacherPayment::whereIn('id', $payments->pluck('id'))
            ->update([
                'status' => 'paid',
                'payment_mode' => $request->payment_mode,
                'payment_release_date' => now()
            ]);

  $payment_for_week_start = (isset($payments->last()->created_at)) ? Carbon::parse($payments->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($payments->first()->created_at)) ? Carbon::parse($payments->first()->created_at)->format('d M Y') : '-';

        // âœ… Create payment summary
        \App\TeacherInterviewPayment::create([
            'teacher_id' => $teacher->id,
            'total_interviews' => $payments->count(),
            'total_billed_amount' => $payments->sum('amount'),
            'payment_mode' => $request->payment_mode,
            'transaction_number' => $txn,
            'payment_release_date' => now(),
            'teacher_payment_status' => 'released',
            'interview_ids' => implode(',', $payments->pluck('interview_id')->toArray()), // ðŸ”¥ IMPORTANT
            'payment_for_week_start' => $payment_for_week_start,
            'payment_for_week_end' => $payment_for_week_end,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Payment released successfully'
        ]);

    } catch (\Exception $ex) {

        DB::rollback();

        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage()
        ]);
    }
}

}
