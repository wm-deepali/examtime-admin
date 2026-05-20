<?php
namespace App\Http\Controllers\Api\V1;
use Validator;
use App\{
    GstSetting,
    GeneralSetting,
    PermissionSetting,
    Student,
    StudentTeacherOnCallLiveStreaming,
    StudentTeacherOnCallPackage,
    StudentWalletHistory,
    Teacher,
    TeacherOnCallReview,
    User
};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use App\Events\TeacherLiveClassStatusUpdate;
use App\Events\VideoCallEnded;
use App\Events\MakeAgoraCall;

class TeacherOnCallController extends Controller
{
    // when student connect call 
    public function ConnectCall(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'teacher' => 'required',
            'exam_category_id' => 'required',
            'exam_subcategory_id' => 'required',
            'student_query' => 'nullable|string',
          'image' => 'nullable|file|mimes:jpg,jpeg,png,svg,pdf,doc,docx|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {

            $student = Student::findOrFail(Auth::user()->id);

            // ✅ Check teacher availability
            $teacher = Teacher::where('id', $request->teacher)
                ->where('teacher_on_call_status', 'online')
                ->where('call_status', 'available')
                ->first();

            if (!$teacher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Teacher not available',
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | ✅ MINIMUM WALLET BALANCE CHECK
            |--------------------------------------------------------------------------
            */

            // minimum recharge setting
            $minimumWalletRecharge = (int) (GeneralSetting::value('minimum_wallet_recharge') ?? 0);

            // 10 minute minimum call cost
            $tenMinuteCost = $teacher->remuneration_amount_for_counseling_student * 10;

            // minimum balance required to start call
            $minimumRequiredBalance = max($tenMinuteCost, $minimumWalletRecharge);

            if ($student->wallet_amount < $minimumRequiredBalance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient wallet balance. Minimum required ₹' . $minimumRequiredBalance,
                    'minimum_required' => $minimumRequiredBalance
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | ✅ Upload query image (optional)
            |--------------------------------------------------------------------------
            */
            $imagePath = null;

            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('teacher_on_call_queries');
            }

            /*
            |--------------------------------------------------------------------------
            | ✅ Generate call session id
            |--------------------------------------------------------------------------
            */
            $live_stream_order_number = Str::uuid();

            /*
            |--------------------------------------------------------------------------
            | ✅ Create live call session
            |--------------------------------------------------------------------------
            */
            $liveSession = StudentTeacherOnCallLiveStreaming::create([
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'live_stream_order_number' => $live_stream_order_number,

                'exam_category_id' => $request->exam_category_id,
                'exam_subcategory_id' => $request->exam_subcategory_id,
                'student_query' => $request->student_query,
                'query_image' => $imagePath,

                'start_time' => null,
                'end_time' => null,
                'call_status' => 'not_answered',

                'teacher_remuneration_type' => $teacher->remuneration_type_for_counseling,
                'teacher_remuneration_amount' => $teacher->remuneration_amount_for_counseling_student,
                'teacher_remuneration_amount_payable' => 0,
                'teacher_payment_status' => 'pending',
            ]);

            /*
            |--------------------------------------------------------------------------
            | ✅ Mark teacher busy
            |--------------------------------------------------------------------------
            */
            $teacher->update([
                'call_status' => 'busy',
            ]);

            /*
            |--------------------------------------------------------------------------
            | ✅ Create review placeholder
            |--------------------------------------------------------------------------
            */
            TeacherOnCallReview::create([
                'student_teacher_on_call_live_streaming_id' => $liveSession->id,
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
            ]);

            /*
            |--------------------------------------------------------------------------
            | ✅ Broadcast events (real-time call start)
            |--------------------------------------------------------------------------
            */
            broadcast(new TeacherLiveClassStatusUpdate($teacher));
            broadcast(new MakeAgoraCall($liveSession))->toOthers();

            // return response()->json([
            //     'success' => true,
            //     'live_stream_order_number' => $live_stream_order_number,
            //     'minimum_balance_used' => $minimumRequiredBalance
            // ]);

return response()->json([
    'success' => true,
    'status' => 'waiting',
    'message' => 'Waiting for teacher to accept the call',
    'session_id' => $liveSession->id,
    'minimum_balance_used' => $minimumRequiredBalance
]);

        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function startVideoCall($live_stream_order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id', $student->id)->where('live_stream_order_number', $live_stream_order_number)->first();
            if (!$student_teacher_on_call_live_streaming) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid id',
                ], 404);
            }
            if ($student_teacher_on_call_live_streaming->call_status != "answered") {
                return response()->json([
                    'success' => false,
                    'call_status' => $student_teacher_on_call_live_streaming->call_status,
                    'message' => 'Teacher ' . $student_teacher_on_call_live_streaming->call_status,
                ], 422);
            }

            $teacher = Teacher::where('id', $student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status', 'online')->first();
            if (!$teacher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Not available teacher',
                ], 422);
            }
            // Send Event to teacher
//           if (is_null($student_teacher_on_call_live_streaming->start_time)) {
//     $student_teacher_on_call_live_streaming->update([
//         'start_time' => now(),
//     ]);
// }

            // broadcast(new MakeAgoraCall($student_teacher_on_call_live_streaming))->toOthers();
            $type = 1;
            $method = PermissionSetting::where('id', 1)->first();
            if ($method->agora == "yes") {
                $types = "agora";
            } else {
                $types = "zoom";
            }
            $data = [];
            $data['room_uuid'] = $student_teacher_on_call_live_streaming->room_uuid;
            $data['id'] = $student_teacher_on_call_live_streaming->id;
            $data['teacher_uid'] = $student_teacher_on_call_live_streaming->teacher_uid;
            $data['teacher_screen_share_uid'] = $student_teacher_on_call_live_streaming->teacher_screen_share_uid;
            if ($types == "zoom" && $student_teacher_on_call_live_streaming->call_status == 'answered') {
                if ($student_teacher_on_call_live_streaming->room_uuid != "") {
                    try {
                        $meeting = $this->getmeeting($student_teacher_on_call_live_streaming->room_uuid);
                        $data['meeting_id'] = $meeting['id'];
                        $data['token'] = $this->generatetoken();
                        $data['signature'] = $this->generateSignature($meeting['id'], $type);
                        $data['password'] = $meeting['password'];
                    } catch (\Exception $ex) {

                    }

                }



            }

            return response()->json([
                'success' => true,
                'type' => $types,
                'data' => $data,
                'call_status' => $student_teacher_on_call_live_streaming->call_status,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function deductWalletPerMinute($live_stream_order_number)
    {
        DB::beginTransaction();

        try {

            /*
            |----------------------------------
            | Lock call row (prevents double deduction)
            |----------------------------------
            */
            $call = StudentTeacherOnCallLiveStreaming::where(
                'live_stream_order_number',
                $live_stream_order_number
            )->lockForUpdate()->firstOrFail();

            if ($call->call_status !== 'answered') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Call not active'
                ]);
            }

            if ($call->billing_paused) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'billing_paused' => true,
                    'deducted_minutes' => $call->deducted_minutes,
                    'wallet_balance' => number_format(
                        Student::find($call->student_id)->wallet_amount,
                        2,
                        '.',
                        ''
                    )
                ]);
            }

            /*
            |----------------------------------
            | Verify student ownership
            |----------------------------------
            */
            if ($call->student_id != Auth::id()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ]);
            }
            $student = Student::findOrFail($call->student_id);
            $teacher = Teacher::findOrFail($call->teacher_id);

            /*
            |----------------------------------
            | Calculate minutes used
            |----------------------------------
            */
            if (!$call->start_time) {
                DB::commit();
                return response()->json(['success' => true]);
            }

            $seconds = max(
                0,
                now()->diffInSeconds($call->start_time) - $call->total_paused_seconds
            );
            $minutesUsed = floor($seconds / 60);
            $newMinutes = $minutesUsed - $call->deducted_minutes;

            /*
            |----------------------------------
            | Per minute rate
            |----------------------------------
            */
            $rate = $teacher->remuneration_amount_for_counseling_student;

            /*
            |----------------------------------
            | GST Calculation
            |----------------------------------
            */
            $gstSetting = GstSetting::where('is_gst_apply', 'yes')->first();
            $admin = User::find(2);

            $gstPercentage = 0;

            if ($gstSetting) {
                if ($student->state_id == $admin->state_id) {
                    $gstPercentage = ($gstSetting->cgst ?? 0) + ($gstSetting->sgst ?? 0);
                } else {
                    $gstPercentage = $gstSetting->igst ?? 0;
                }
            }

            // cost per minute including GST
            $costPerMinuteWithGST = $rate + ($rate * $gstPercentage / 100);

            /*
            |----------------------------------
            | If minute not completed yet
            |----------------------------------
            */
            if ($newMinutes <= 0) {

                DB::commit();

                return response()->json([
                    'success' => true,
                    'deducted_minutes' => $call->deducted_minutes,
                    'wallet_balance' => number_format($student->wallet_amount, 2, '.', ''),
                    'cost_per_minute_with_gst' => number_format($costPerMinuteWithGST, 2, '.', ''),
                    'amount_deducted' => "0.00",
                    'gst_percentage' => $gstPercentage
                ]);
            }

            /*
            |----------------------------------
            | Amount to deduct
            |----------------------------------
            */
            $amountToDeduct = round($newMinutes * $costPerMinuteWithGST, 2);

            /*
            |----------------------------------
            | Insufficient wallet → end call
            |----------------------------------
            */
            if ($student->wallet_amount < $amountToDeduct) {

                broadcast(new VideoCallEnded($call));

                DB::commit();

                return response()->json([
                    'success' => false,
                    'message' => 'Wallet empty. Call ended.'
                ]);
            }

            /*
            |----------------------------------
            | Deduct wallet
            |----------------------------------
            */
            $before = $student->wallet_amount;
            $after = $before - $amountToDeduct;

            $student->update([
                'wallet_amount' => $after
            ]);

            /*
            |----------------------------------
            | Wallet history
            |----------------------------------
            */
            StudentWalletHistory::create([
                'student_id' => $student->id,
                'amount' => $amountToDeduct,
                'wallet_amount_before_transaction' => $before,
                'wallet_amount_after_transaction' => $after,
                'transaction_type' => 'debit',
                'transaction_number' => $call->live_stream_order_number,
                'remark' => 'Teacher on-call session charge (incl GST)',
                'transaction_status' => 'success',
                'transaction_approved' => 'yes',
            ]);

            /*
            |----------------------------------
            | Update deducted minutes
            |----------------------------------
            */
            $call->increment('deducted_minutes', $newMinutes);

            DB::commit();

            return response()->json([
                'success' => true,
                'deducted_minutes' => $call->deducted_minutes,
                'wallet_balance' => number_format($student->wallet_amount, 2, '.', ''),
                'cost_per_minute_with_gst' => number_format($costPerMinuteWithGST, 2, '.', ''),
                'amount_deducted' => number_format($amountToDeduct, 2, '.', ''),
                'gst_percentage' => $gstPercentage
            ]);

        } catch (\Exception $e) {

            DB::rollback();

            return response()->json([
                'success' => false,
                'msgText' => $e->getMessage()
            ]);
        }
    }

    public function pauseBilling($live_stream_order_number)
    {
        DB::beginTransaction();

        try {

            $call = StudentTeacherOnCallLiveStreaming::where(
                'live_stream_order_number',
                $live_stream_order_number
            )->lockForUpdate()->firstOrFail();

            if ($call->student_id != Auth::id()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            if ($call->billing_paused) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Already paused'
                ]);
            }

            $call->update([
                'billing_paused' => true,
                'billing_paused_at' => now()
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Billing paused successfully'
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function resumeBilling($live_stream_order_number)
    {
        DB::beginTransaction();

        try {

            $call = StudentTeacherOnCallLiveStreaming::where(
                'live_stream_order_number',
                $live_stream_order_number
            )->lockForUpdate()->firstOrFail();

            if ($call->student_id != Auth::id()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            if (!$call->billing_paused) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Billing already running'
                ]);
            }

            /*
            |----------------------------------
            | Calculate paused duration
            |----------------------------------
            */

            // ✅ SAFETY CHECK
            if (!$call->billing_paused_at) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Nothing to resume'
                ]);
            }

            $pausedSeconds = max(
                0,
                now()->diffInSeconds($call->billing_paused_at)
            );

            $call->update([
                'billing_paused' => false,
                'billing_paused_at' => null,
                'total_paused_seconds' => $call->total_paused_seconds + $pausedSeconds
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Billing resumed',
                'paused_seconds_added' => $pausedSeconds
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }


    public function endVideoCall($live_stream_order_number)
    {
        DB::beginTransaction();

        try {

            $student = Student::findOrFail(Auth::user()->id);


            $call = StudentTeacherOnCallLiveStreaming::where('student_id', $student->id)
                ->where('live_stream_order_number', $live_stream_order_number)
                ->lockForUpdate()
                ->firstOrFail();

            $teacher = Teacher::findOrFail($call->teacher_id);

            if ($call->call_status === 'completed') {
                DB::commit();
                return response()->json(['success' => true]);
            }

if (!$call->start_time) {
    DB::rollBack();
    return response()->json([
        'success' => false,
        'message' => 'Call never started'
    ]);
}

$endTime = now();
$startTime = Carbon::parse($call->start_time);

// ✅ If call ended while paused, include last paused duration
if ($call->billing_paused && $call->billing_paused_at) {
    $call->total_paused_seconds += now()->diffInSeconds($call->billing_paused_at);

    // ⭐ add this
    $call->billing_paused = false;
    $call->billing_paused_at = null;
}

// ✅ EXCLUDE paused time
$totalSeconds = max(
    0,
    $endTime->diffInSeconds($startTime) - $call->total_paused_seconds
);

$minutes = intdiv($totalSeconds, 60);
$seconds = $totalSeconds % 60;

$totalMinutes = ($seconds > 30) ? $minutes + 1 : max(1, $minutes);

            /*
            |--------------------------------------------------------------------------
            | FINAL BILLABLE MINUTES
            |--------------------------------------------------------------------------
            */
            $billableMinutes = max($totalMinutes, $call->deducted_minutes);

            /*
            |--------------------------------------------------------------------------
            | DEDUCT ANY PENDING MINUTES
            |--------------------------------------------------------------------------
            */
            $pendingMinutes = $billableMinutes - $call->deducted_minutes;

            if ($pendingMinutes > 0) {

                $rate = $teacher->remuneration_amount_for_counseling_student;

                $gstSetting = GstSetting::where('is_gst_apply', 'yes')->first();
                $admin = User::find(2);

                $gstPercent = 0;

                if ($gstSetting) {
                    if ($student->state_id == $admin->state_id) {
                        $gstPercent = ($gstSetting->cgst ?? 0) + ($gstSetting->sgst ?? 0);
                    } else {
                        $gstPercent = $gstSetting->igst ?? 0;
                    }
                }

                $costPerMinuteWithGST = $rate + ($rate * $gstPercent / 100);
                $amountToDeduct = round($pendingMinutes * $costPerMinuteWithGST, 2);

                if ($amountToDeduct > 0 && $student->wallet_amount > 0) {

                    $before = $student->wallet_amount;
                    $deductAmount = min($amountToDeduct, $before);

                    $student->decrement('wallet_amount', $deductAmount);

                    StudentWalletHistory::create([
                        'student_id' => $student->id,
                        'amount' => $deductAmount,
                        'wallet_amount_before_transaction' => $before,
                        'wallet_amount_after_transaction' => $before - $deductAmount,
                        'transaction_type' => 'debit',
                        'transaction_number' => $call->live_stream_order_number,
                        'remark' => 'Final minute deduction',
                        'transaction_status' => 'success',
                        'transaction_approved' => 'yes',
                    ]);
                }

                $call->increment('deducted_minutes', $pendingMinutes);
            }

            /*
            |--------------------------------------------------------------------------
            | BILLING CALCULATIONS
            |--------------------------------------------------------------------------
            */
            $rate = $teacher->remuneration_amount_for_counseling_student;
            $subtotal = $billableMinutes * $rate;

            $gstSetting = GstSetting::where('is_gst_apply', 'yes')->first();
            $admin = User::find(2);

            $cgst_percentage = 0;
            $sgst_percentage = 0;
            $igst_percentage = 0;
            $total_gst_percentage = 0;
            $gst_type = null;

            if ($gstSetting) {

                if ($student->state_id == $admin->state_id) {

                    $cgst_percentage = $gstSetting->cgst ?? 0;
                    $sgst_percentage = $gstSetting->sgst ?? 0;

                    $cgstAmount = $subtotal * ($cgst_percentage / 100);
                    $sgstAmount = $subtotal * ($sgst_percentage / 100);

                    $igstAmount = 0;
                    $gst_type = 'CGST + SGST';

                    $total_gst_percentage = $cgst_percentage + $sgst_percentage;

                } else {

                    $igst_percentage = $gstSetting->igst ?? 0;

                    $igstAmount = $subtotal * ($igst_percentage / 100);
                    $cgstAmount = 0;
                    $sgstAmount = 0;

                    $gst_type = 'IGST';
                    $total_gst_percentage = $igst_percentage;
                }
            }

            $totalGST = $cgstAmount + $sgstAmount + $igstAmount;
            $finalAmount = round($subtotal + $totalGST, 2);

            /*
            |--------------------------------------------------------------------------
            | TEACHER PAYABLE
            |--------------------------------------------------------------------------
            */
            if ($call->teacher_remuneration_type === 'per_minute') {
                $teacherPayable = $billableMinutes * $call->teacher_remuneration_amount;
            } else {
                $teacherPayable = ($billableMinutes / 60) * $call->teacher_remuneration_amount;
            }

            /*
            |--------------------------------------------------------------------------
            | UPDATE CALL
            |--------------------------------------------------------------------------
            */
            $call->update([
                'end_time' => $endTime,
                'total_in_seconds' => $totalSeconds,
                'total_in_minutes' => $billableMinutes,
                'teacher_remuneration_amount_payable' => round($teacherPayable, 2),
                'call_status' => 'completed',
            ]);

            /*
            |--------------------------------------------------------------------------
            | PREVENT DUPLICATE ORDER
            |--------------------------------------------------------------------------
            */
            if (!$call->student_teacher_on_call_package_id) {

                $order = StudentTeacherOnCallPackage::create([
                    'student_id' => $student->id,
                    'teacher_id' => $teacher->id,
                    'order_number' => 'TCP-' . time() . rand(100, 999),

                    'cost_per_minute' => $rate,
                    'total_minutes' => $billableMinutes,
                    'total_minutes_used' => $billableMinutes,
                    'total_minutes_remaining' => 0,
                    'discount' => 0,

                    'cost' => $subtotal,
                    'cost_after_discount' => $subtotal,
                    'order_cost_after_coupon_discount' => $subtotal,

                    'gst_type' => $gst_type,
                    'igst_percentage' => $igst_percentage,
                    'cgst_percentage' => $cgst_percentage,
                    'sgst_percentage' => $sgst_percentage,
                    'total_gst_percentage' => $total_gst_percentage,

                    'igst_amount' => round($igstAmount, 2),
                    'cgst_amount' => round($cgstAmount, 2),
                    'sgst_amount' => round($sgstAmount, 2),
                    'total_gst_amount' => round($totalGST, 2),

                    'order_cost_after_gst' => $finalAmount,

                    'student_query' => $call->student_query,
                    'image' => $call->query_image,
                    'payment_method' => 'wallet',
                    'order_status' => 'active',
                    'payment_status' => 'paid',
                    'payment_approved' => 'yes',
                    'order_activation_date' => now(),
                    'order_payment_date' => now(),
                    'exam_category_id' => $call->exam_category_id,
                    'exam_subcategory_id' => $call->exam_subcategory_id,
                    'name' => $student->name,

                    'transaction_number' => $call->live_stream_order_number,
                    'transaction_detail' => 'Wallet deduction for teacher call',
                    'pay_transaction_number' => Str::uuid(),
                ]);

                $call->update([
                    'student_teacher_on_call_package_id' => $order->id
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | TEACHER AVAILABLE
            |--------------------------------------------------------------------------
            */
            $teacher->update(['call_status' => 'available']);

            broadcast(new TeacherLiveClassStatusUpdate($teacher));
            broadcast(new VideoCallEnded($call));

            DB::commit();

            return response()->json([
                'success' => true,
                'minutes_billed' => $billableMinutes,
                'final_amount' => $finalAmount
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