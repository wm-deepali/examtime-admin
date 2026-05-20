<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Coupon;
use App\Course;
use App\ExamCategory;
use App\Grade;
use App\GstSetting;
use App\Http\Controllers\Controller;
use App\Student;
use App\StudentTeacherOnCallLiveStreaming;
use App\StudentTeacherOnCallLiveStreamingMessage;
use App\StudentTeacherOnCallLiveStreamingPayment;
use App\StudentTeacherOnCallPackage;
use App\StudentWalletHistory;
use App\Teacher;
use App\TeacherOnCallPackage;
use App\University;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TeacherOnCallController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $student_orders = StudentTeacherOnCallPackage::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.teacher-on-call.ajax.manage-teacher-on-call')->with([
                'student_orders' => $student_orders,
            ]);
        } else {
            return view('admin.teacher-on-call.manage-teacher-on-call')->with([
                'student_orders' => $student_orders,
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $teacher_on_call_packages = TeacherOnCallPackage::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $boards = Board::all();
        $universities = University::all();
        return view('admin.teacher-on-call.add-teacher-on-call-order')->with([
            'teacher_on_call_packages' => $teacher_on_call_packages,
            'exam_categories' => $exam_categories,
            'boards' => $boards,
            'universities' => $universities,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'student' => 'required',
            'package' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $teacher_on_call_package = TeacherOnCallPackage::findOrFail($request->package);
                $student = Student::findOrFail($request->student);
                $gst_setting = GstSetting::first();
                $admin = User::where('id',2)->firstOrFail();
                while(true) {
                    $order_number='TCP-'.random_int(1000000, 9999999);
                    if (!StudentTeacherOnCallPackage::where('order_number',$order_number)->exists()) {
                        break;
                    }
                }
                $data = array (
                    'student_id' => $student->id,
                    'teacher_on_call_package_id' => $teacher_on_call_package->id,
                    'order_number' => $order_number,
                    'package_code' => $teacher_on_call_package->package_code,
                    'language' => $teacher_on_call_package->language,
                    'exam_type' => $teacher_on_call_package->exam_type,
                    'exam_category_id' => $teacher_on_call_package->exam_category_id,
                    'board_id' => $teacher_on_call_package->board_id,
                    'grade_id' => $teacher_on_call_package->grade_id,
                    'university_id' => $teacher_on_call_package->university_id,
                    'course_id' => $teacher_on_call_package->course_id,
                    'semester_id' => $teacher_on_call_package->semester_id,
                    'name' => $teacher_on_call_package->name,
                    'total_minutes' => $teacher_on_call_package->total_minutes,
                    'total_minutes_used' => 0,
                    'total_minutes_remaining' => $teacher_on_call_package->total_minutes,
                    'description' => $teacher_on_call_package->description,
                    'has_live_chat' => $teacher_on_call_package->has_live_chat,
                    'has_live_streaming' => $teacher_on_call_package->has_live_streaming,
                    'gst_enabled' => $teacher_on_call_package->gst_enabled,
                    'cost_per_minute' => $teacher_on_call_package->cost_per_minute,
                    'cost' => $teacher_on_call_package->cost,
                    'discount' => $teacher_on_call_package->discount,
                    'cost_after_discount' => $teacher_on_call_package->cost_after_discount,
                    'coupon_code' => Null,
                    'coupon_discount' => 0,
                    'order_cost_after_coupon_discount' => $teacher_on_call_package->cost_after_discount,
                    'order_status' => 'pending',
                    'payment_status' => 'pending',
                );
                if($teacher_on_call_package->gst_enabled == 'yes') {
                    $order_cost_after_coupon_discount = $teacher_on_call_package->cost_after_discount;
                    if($student->state_id == $admin->state_id) {
                        $cgst_percentage = $gst_setting->cgst;
                        $sgst_percentage = $gst_setting->sgst;
                        $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                        $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                        $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                        $total_gst_amount = $sgst_amount + $cgst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] = 'CGST + SGST';
                        $data['igst_percentage'] = 0;
                        $data['cgst_percentage'] = $cgst_percentage;
                        $data['sgst_percentage'] = $sgst_percentage;
                        $data['total_gst_percentage'] = $total_gst_percentage;
                        $data['igst_amount'] = 0;
                        $data['cgst_amount'] = round($cgst_amount,2);
                        $data['sgst_amount'] = round($sgst_amount,2);
                        $data['total_gst_amount'] = $total_gst_amount;
                        $data['order_cost_after_gst'] = round($order_cost_after_gst,2);
                    } else {
                        $igst_percentage = $gst_setting->igst;
                        $total_gst_percentage = $igst_percentage;
                        $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                        $total_gst_amount = $igst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] = 'IGST';
                        $data['igst_percentage'] = $igst_percentage;
                        $data['cgst_percentage'] = 0;
                        $data['sgst_percentage'] = 0;
                        $data['total_gst_percentage'] = $total_gst_percentage;
                        $data['igst_amount'] = round($igst_amount,2);
                        $data['cgst_amount'] = 0;
                        $data['sgst_amount'] = 0;
                        $data['total_gst_amount'] = $total_gst_amount;
                        $data['order_cost_after_gst'] = round($order_cost_after_gst,2);
                    }
                } else {
                    $data['gst_type'] = Null;
                    $data['igst_percentage'] = 0;
                    $data['cgst_percentage'] = 0;
                    $data['sgst_percentage'] = 0;
                    $data['total_gst_percentage'] = 0;
                    $data['igst_amount'] = 0;
                    $data['cgst_amount'] = 0;
                    $data['sgst_amount'] = 0;
                    $data['total_gst_amount'] = 0;
                    $data['order_cost_after_gst'] = $teacher_on_call_package->cost_after_discount;
                }
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::create($data);
                return response()->json([
                    'success' => true,
                    'order_number' => $student_teacher_on_call_package->order_number,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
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

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            $student_order = StudentTeacherOnCallPackage::findOrFail($id);
            return view('admin.teacher-on-call.show-teacher-on-call')->with([
                'student_order' => $student_order,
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
        try {
            $student_order = StudentTeacherOnCallPackage::findOrFail($id);
            $student_order->delete();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 400,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function fetchPackage(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'exam_type' => 'required',
            'parent_exam_category_id' => 'nullable',
            'exam_category_id' => 'nullable',
            'board_id' => 'nullable',
            'grade_id' => 'nullable',
            'university_id' => 'nullable',
            'course_id' => 'nullable',
        ]);
        if($validator->passes()) {
            try {
                $exam_type = $request->exam_type;
                if($exam_type == 'category_wise') {
                    $parent_exam_category = ExamCategory::findOrFail($request->parent_exam_category_id);
                    $exam_category = ExamCategory::findOrFail($request->exam_category_id);
                    $selected_exam_type = 'Competitive Exam';
                    $selected_parent = $parent_exam_category->name;
                    $selected_child = $exam_category->name;
                    $teacher_on_call_packages = TeacherOnCallPackage::where('exam_type',$exam_type)->where('exam_category_id',$exam_category->id)->get();
                } elseif ($exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board_id);
                    $grade = Grade::findOrFail($request->grade_id);
                    $selected_exam_type = 'Academic &amp; Board';
                    $selected_parent = $board->name;
                    $selected_child = $grade->name;
                    $teacher_on_call_packages = TeacherOnCallPackage::where('exam_type',$exam_type)->where('board_id',$board->id)->where('grade_id',$grade->id)->get();
                } elseif ($exam_type == 'course_wise') {
                    $university = University::findOrFail($request->university_id);
                    $course = Course::findOrFail($request->course_id);
                    $selected_exam_type = 'University &amp; Course';
                    $selected_parent = $university->name;
                    $selected_child = $course->name;
                    $teacher_on_call_packages = TeacherOnCallPackage::where('exam_type',$exam_type)->where('university_id',$university->id)->where('course_id',$course->id)->get();
                }
                return response()->json([
                    "success" => true,
                    "exam_type" => $selected_exam_type,
                    "selected_parent" => $selected_parent,
                    "selected_child" => $selected_child,
                    "html" => view('admin.teacher-on-call.ajax.package-list')->with([
                        'teacher_on_call_packages' => $teacher_on_call_packages,
                    ])->render(),
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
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

    public function cart($order_number)
    {
        try {
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('order_status','pending')->where('payment_status','pending')->firstOrFail();
            return view('admin.teacher-on-call.teacher-on-call-cart')->with([
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function deleteCart($id)
    {
        try {
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($id);
            $student_teacher_on_call_package->delete();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 400,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function proceedCartPaymentSummary($order_number)
    {
        try {
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('order_status','pending')->where('payment_status','pending')->firstOrFail();
            return response()->json([
                'success' => true,
                'order_number' => $student_teacher_on_call_package->order_number,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 400,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function cartPaymentSummary($order_number)
    {
        try {
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('order_status','pending')->where('payment_status','pending')->firstOrFail();
            $student = Student::findOrFail($student_teacher_on_call_package->student_id);
            return view('admin.teacher-on-call.teacher-on-call-cart-payment-summary')->with([
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
                'student' => $student,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function applyCouponTeacherOnCallPackage(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'coupon_code' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($id);
                $coupon = Coupon::where('coupon_for','teacher_on_call')->where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();
                if($coupon) {
                    $student = Student::findOrFail($student_teacher_on_call_package->student_id);
                    $gst_setting = GstSetting::first();
                    $admin = User::where('id',2)->firstOrFail();
                    $subtotal = $student_teacher_on_call_package->cost_after_discount;
                    if($subtotal > $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                        if($coupon->discount_type == 'percentage') {
                            $coupon_discount = $subtotal*($coupon->discount)/100;
                            $cost_after_coupon_discount = $subtotal - ($subtotal*($coupon->discount)/100);
                        } else {
                            $coupon_discount = $coupon->discount;
                            $cost_after_coupon_discount = $subtotal - $coupon->discount;
                        }
                        if($student_teacher_on_call_package->gst_enabled == 'yes') {
                            $order_cost_after_coupon_discount = $cost_after_coupon_discount;
                            if($student->state_id == $admin->state_id) {
                                $cgst_percentage = $gst_setting->cgst;
                                $sgst_percentage = $gst_setting->sgst;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                                $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = 'CGST + SGST';
                                $igst_percentage = 0;
                                $cgst_percentage = $cgst_percentage;
                                $sgst_percentage = $sgst_percentage;
                                $total_gst_percentage = $total_gst_percentage;
                                $igst_amount = 0;
                                $cgst_amount = round($cgst_amount,2);
                                $sgst_amount = round($sgst_amount,2);
                                $total_gst_amount = $total_gst_amount;
                                $order_cost_after_gst = round($order_cost_after_gst,2);
                            } else {
                                $igst_percentage = $gst_setting->igst;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                                $total_gst_amount = $igst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = 'IGST';
                                $igst_percentage = $igst_percentage;
                                $cgst_percentage = 0;
                                $sgst_percentage = 0;
                                $total_gst_percentage = $total_gst_percentage;
                                $igst_amount = round($igst_amount,2);
                                $cgst_amount = 0;
                                $sgst_amount = 0;
                                $total_gst_amount = $total_gst_amount;
                                $order_cost_after_gst = round($order_cost_after_gst,2);
                            }
                        } else {
                            $gst_type = Null;
                            $igst_percentage = 0;
                            $cgst_percentage = 0;
                            $sgst_percentage = 0;
                            $total_gst_percentage = 0;
                            $igst_amount = 0;
                            $cgst_amount = 0;
                            $sgst_amount = 0;
                            $total_gst_amount = 0;
                            $order_cost_after_gst = $student_teacher_on_call_package->cost_after_discount;
                        }
                        return response()->json([
                            'success' => true,
                            'coupon_discount' => $coupon_discount,
                            'cost_after_coupon_discount' => $cost_after_coupon_discount,
                            'gst_type' => $gst_type,
                            'igst_percentage' => $igst_percentage,
                            'cgst_percentage' => $cgst_percentage,
                            'sgst_percentage' => $sgst_percentage,
                            'total_gst_percentage' => $total_gst_percentage,
                            'igst_amount' => $igst_amount,
                            'cgst_amount' => $cgst_amount,
                            'sgst_amount' => $sgst_amount,
                            'total_gst_amount' => round($total_gst_amount,2),
                            'order_cost_after_gst' => $order_cost_after_gst,
                        ]);
                    } else {
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'coupon_code' => [
                                    'Coupon Not Applicable on Amount',
                                ],
                            ],
                            'coupon_discount' => $student_teacher_on_call_package->coupon_discount,
                            'cost_after_coupon_discount' => $student_teacher_on_call_package->cost_after_coupon_discount,
                            'gst_type' => $student_teacher_on_call_package->gst_type,
                            'igst_percentage' => $student_teacher_on_call_package->igst_percentage,
                            'cgst_percentage' => $student_teacher_on_call_package->cgst_percentage,
                            'sgst_percentage' => $student_teacher_on_call_package->sgst_percentage,
                            'total_gst_percentage' => $student_teacher_on_call_package->total_gst_percentage,
                            'igst_amount' => $student_teacher_on_call_package->igst_amount,
                            'cgst_amount' => $student_teacher_on_call_package->cgst_amount,
                            'sgst_amount' => $student_teacher_on_call_package->sgst_amount,
                            'total_gst_amount' => $student_teacher_on_call_package->total_gst_amount,
                            'order_cost_after_gst' => $student_teacher_on_call_package->order_cost_after_gst,
                        ]);
                    }
                } else {
                    return response()->json([
                        'success'=>false,
                        'code' => 422,
                        'errors'=>[
                            'coupon_code' => [
                                'Enter Valid Coupon',
                            ],
                        ],
                        'coupon_discount' => $student_teacher_on_call_package->coupon_discount,
                        'cost_after_coupon_discount' => $student_teacher_on_call_package->cost_after_coupon_discount,
                        'gst_type' => $student_teacher_on_call_package->gst_type,
                        'igst_percentage' => $student_teacher_on_call_package->igst_percentage,
                        'cgst_percentage' => $student_teacher_on_call_package->cgst_percentage,
                        'sgst_percentage' => $student_teacher_on_call_package->sgst_percentage,
                        'total_gst_percentage' => $student_teacher_on_call_package->total_gst_percentage,
                        'igst_amount' => $student_teacher_on_call_package->igst_amount,
                        'cgst_amount' => $student_teacher_on_call_package->cgst_amount,
                        'sgst_amount' => $student_teacher_on_call_package->sgst_amount,
                        'total_gst_amount' => $student_teacher_on_call_package->total_gst_amount,
                        'order_cost_after_gst' => $student_teacher_on_call_package->order_cost_after_gst,
                    ]);
                }
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($id);
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
                'coupon_discount' => $student_teacher_on_call_package->coupon_discount,
                'cost_after_coupon_discount' => $student_teacher_on_call_package->cost_after_coupon_discount,
                'gst_type' => $student_teacher_on_call_package->gst_type,
                'igst_percentage' => $student_teacher_on_call_package->igst_percentage,
                'cgst_percentage' => $student_teacher_on_call_package->cgst_percentage,
                'sgst_percentage' => $student_teacher_on_call_package->sgst_percentage,
                'total_gst_percentage' => $student_teacher_on_call_package->total_gst_percentage,
                'igst_amount' => $student_teacher_on_call_package->igst_amount,
                'cgst_amount' => $student_teacher_on_call_package->cgst_amount,
                'sgst_amount' => $student_teacher_on_call_package->sgst_amount,
                'total_gst_amount' => $student_teacher_on_call_package->total_gst_amount,
                'order_cost_after_gst' => $student_teacher_on_call_package->order_cost_after_gst,
            ]);
        }
    }

    public function submitPayment(Request $request,$id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'payment_method' => 'required',
            'online_payment_mode' => 'required',
            'coupon_code' => 'nullable',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::findOrFail($id);
                $student = Student::findOrFail($student_teacher_on_call_package->student_id);

                $gst_setting = GstSetting::first();
                $admin = User::where('id',2)->firstOrFail();
                $coupon = Coupon::where('coupon_for','teacher_on_call')->where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();

                $payment_method = $request->payment_method;
                $transaction_number = Str::uuid();
                $order_cost_after_gst = $student_teacher_on_call_package->order_cost_after_gst;
                $data=array(
                    'payment_method' => $payment_method,
                    'coupon_code' => $coupon->coupon_code ?? Null,
                    'coupon_discount' => $student_teacher_on_call_package->coupon_discount,
                    'cost_after_coupon_discount' => $student_teacher_on_call_package->cost_after_coupon_discount,
                    'gst_type' => $student_teacher_on_call_package->gst_type,
                    'igst_percentage' => $student_teacher_on_call_package->igst_percentage,
                    'cgst_percentage' => $student_teacher_on_call_package->cgst_percentage,
                    'sgst_percentage' => $student_teacher_on_call_package->sgst_percentage,
                    'total_gst_percentage' => $student_teacher_on_call_package->total_gst_percentage,
                    'igst_amount' => $student_teacher_on_call_package->igst_amount,
                    'cgst_amount' => $student_teacher_on_call_package->cgst_amount,
                    'sgst_amount' => $student_teacher_on_call_package->sgst_amount,
                    'total_gst_amount' => $student_teacher_on_call_package->total_gst_amount,
                    'order_cost_after_gst' => $student_teacher_on_call_package->order_cost_after_gst,
                    'transaction_number' => $transaction_number,
                );
                if($coupon) {
                    $subtotal = $student_teacher_on_call_package->cost_after_discount;
                    if($subtotal > $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                        if($coupon->discount_type == 'percentage') {
                            $coupon_discount = $subtotal*($coupon->discount)/100;
                            $cost_after_coupon_discount = $subtotal - ($subtotal*($coupon->discount)/100);
                        } else {
                            $coupon_discount = $coupon->discount;
                            $cost_after_coupon_discount = $subtotal - $coupon->discount;
                        }
                        if($student_teacher_on_call_package->gst_enabled == 'yes') {
                            $order_cost_after_coupon_discount = $cost_after_coupon_discount;
                            if($student->state_id == $admin->state_id) {
                                $cgst_percentage = $gst_setting->cgst;
                                $sgst_percentage = $gst_setting->sgst;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                                $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = 'CGST + SGST';
                                $igst_percentage = 0;
                                $cgst_percentage = $cgst_percentage;
                                $sgst_percentage = $sgst_percentage;
                                $total_gst_percentage = $total_gst_percentage;
                                $igst_amount = 0;
                                $cgst_amount = round($cgst_amount,2);
                                $sgst_amount = round($sgst_amount,2);
                                $total_gst_amount = $total_gst_amount;
                                $order_cost_after_gst = round($order_cost_after_gst,2);
                            } else {
                                $igst_percentage = $gst_setting->igst;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                                $total_gst_amount = $igst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = 'IGST';
                                $igst_percentage = $igst_percentage;
                                $cgst_percentage = 0;
                                $sgst_percentage = 0;
                                $total_gst_percentage = $total_gst_percentage;
                                $igst_amount = round($igst_amount,2);
                                $cgst_amount = 0;
                                $sgst_amount = 0;
                                $total_gst_amount = $total_gst_amount;
                                $order_cost_after_gst = round($order_cost_after_gst,2);
                            }
                        } else {
                            $gst_type = Null;
                            $igst_percentage = 0;
                            $cgst_percentage = 0;
                            $sgst_percentage = 0;
                            $total_gst_percentage = 0;
                            $igst_amount = 0;
                            $cgst_amount = 0;
                            $sgst_amount = 0;
                            $total_gst_amount = 0;
                            $order_cost_after_gst = $student_teacher_on_call_package->cost_after_discount;
                        }

                        $data['coupon_discount'] = $coupon_discount;
                        $data['cost_after_coupon_discount'] = $cost_after_coupon_discount;
                        $data['gst_type'] = $gst_type;
                        $data['igst_percentage'] = $igst_percentage;
                        $data['cgst_percentage'] = $cgst_percentage;
                        $data['sgst_percentage'] = $sgst_percentage;
                        $data['total_gst_percentage'] = $total_gst_percentage;
                        $data['igst_amount'] = $igst_amount;
                        $data['cgst_amount'] = $cgst_amount;
                        $data['sgst_amount'] = $sgst_amount;
                        $data['total_gst_amount'] = $total_gst_amount;
                        $data['order_cost_after_gst'] = $order_cost_after_gst;
                    } else {
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'coupon_code' => [
                                    'Coupon Not Applicable on Amount',
                                ],
                            ],
                        ]);
                    }
                }
                
                if($payment_method == 'wallet') {
                    if($student->wallet_amount < $data['order_cost_after_gst']) {
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'payment_method' => [
                                    'Not Enough Balance in Wallet',
                                ],
                            ],
                        ]);
                    } else {
                        while(true) {
                            $wallet_transaction_number='ONL-'.random_int(100000, 999999);
                            if (!StudentWalletHistory::where('transaction_number',$wallet_transaction_number)->exists()) {
                                break;
                            }
                        }
                        $walletData = array(
                            'student_id' => $student->id,
                            'amount' => $data['order_cost_after_gst'],
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' => $student->wallet_amount - $data['order_cost_after_gst'],
                            'transaction_type' => 'debit',
                            'payment_method' => $request->payment_method,
                            'transaction_number' => $wallet_transaction_number,
                            'transaction_detail' => 'Online transaction detail here',
                            'remark' => 'Teacher On Call Purchase using Wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        );
                        StudentWalletHistory::create($walletData);
                        $student->update([
                            'wallet_amount' => $student->wallet_amount - $data['order_cost_after_gst'],
                        ]);
                        $data['payment_status'] = 'paid';
                        $data['order_status'] = 'active';
                        $data['payment_approved'] = 'yes';
                        $data['transaction_detail'] = 'Transaction Details Here';
                        $data['order_activation_date'] = now();
                        $data['order_payment_date'] = now();
                    }
                } else if ($payment_method == 'online') {
                    $data['online_payment_mode'] = $request->online_payment_mode;
                    $data['payment_status'] = 'paid';
                    $data['order_status'] = 'active';
                    $data['payment_approved'] = 'yes';
                    $data['transaction_detail'] = 'Transaction Details Here';
                    $data['order_activation_date'] = now();
                    $data['order_payment_date'] = now();
                }
                $student_teacher_on_call_package->update($data);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'order_number' => $student_teacher_on_call_package->order_number,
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

    public function paymentConfirmation($order_number)
    {
        try {
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->firstOrFail();
            $student = Student::findOrFail($student_teacher_on_call_package->student_id);
            return view('admin.teacher-on-call.teacher-on-call-payment-confirmation')->with([
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
                'student' => $student,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchStudentTeacherOnCallPackageDetail($id)
    {
        try {
            $student_order = StudentTeacherOnCallPackage::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.teacher-on-call.ajax.student-teacher-on-call-package-detail')->with([
                    'student_order' => $student_order,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 400,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function teacherOnCallHistory(Request $request)
    {
        try {
            $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->paginate(10);
            if($request->ajax()) {
                return view('admin.teacher-on-call.ajax.teacher-on-call-history')->with([
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ]);
            } else {
                return view('admin.teacher-on-call.teacher-on-call-history')->with([
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }

    public function teacherOnCallHistoryDetail($live_stream_id)
    {
        try {
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::findOrFail($live_stream_id);
            $student_teacher_on_call_live_streaming_messages= StudentTeacherOnCallLiveStreamingMessage::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            $student_teacher_on_call_live_streaming_message_files= StudentTeacherOnCallLiveStreamingMessage::whereNotNull('attachment')->where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            return view('admin.teacher-on-call.teacher-on-call-history-detail')->with([
                'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                'student_teacher_on_call_live_streaming_messages' => $student_teacher_on_call_live_streaming_messages,
                'student_teacher_on_call_live_streaming_message_files' => $student_teacher_on_call_live_streaming_message_files,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherOnCallBilling()
    {
        try {
            return view('admin.teacher-on-call.teacher-on-call-billing');
        } catch (\Exception $ex) {

        }
    }

    public function teacherOnCallPayment()
    {
        try {
            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            $ongoing_teachers = Teacher::whereHas('student_teacher_on_call_live_streamings',function(Builder $query) use($currentWeek){
                $query->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']]);
            })->get();
            foreach($ongoing_teachers as $ongoing_teacher) {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$ongoing_teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
                $ongoing_teacher->total_calls = $student_teacher_on_call_live_streamings->count();
                $ongoing_teacher->total_in_minutes = $student_teacher_on_call_live_streamings->SUM('total_in_minutes');
                $ongoing_teacher->teacher_remuneration_amount_payable = $student_teacher_on_call_live_streamings->SUM('teacher_remuneration_amount_payable');
                $ongoing_teacher->weekStart = $now->startOfWeek()->format('d M');
                $ongoing_teacher->weekEnd = $now->endOfWeek()->format('d M');
                $ongoing_teacher->latest_date = $student_teacher_on_call_live_streamings->first()->created_at ?? '-';
            }
            $pending_teachers = Teacher::whereHas('student_teacher_on_call_live_streamings',function(Builder $query) use($weekStartDate){
                $query->where('teacher_payment_status','pending')->where('created_at','<',$weekStartDate);
            })->get();
            foreach($pending_teachers as $pending_teacher) {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$pending_teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
                $pending_teacher->total_calls = $student_teacher_on_call_live_streamings->count();
                $pending_teacher->total_in_minutes = $student_teacher_on_call_live_streamings->SUM('total_in_minutes');
                $pending_teacher->teacher_remuneration_amount_payable = $student_teacher_on_call_live_streamings->SUM('teacher_remuneration_amount_payable');
                $pending_teacher->latest_date = $student_teacher_on_call_live_streamings->first()->created_at ?? '-';
                $pending_teacher->payOut_from = (isset($student_teacher_on_call_live_streamings->last()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->last()->created_at)->format('d M Y') : '-';
                $pending_teacher->payOut_to = (isset($student_teacher_on_call_live_streamings->first()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->first()->created_at)->format('d M Y') : '-';
            }
            $released_payments = StudentTeacherOnCallLiveStreamingPayment::all();
            return view('admin.teacher-on-call.teacher-on-call-payment')->with([
                'ongoing_teachers' => $ongoing_teachers,
                'pending_teachers' => $pending_teachers,
                'released_payments' => $released_payments
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function teacherOnCallInvoice($payment_id)
    {
        try {
            $live_stream_payment = StudentTeacherOnCallLiveStreamingPayment::findOrFail($payment_id);
            $teacher = Teacher::findOrFail($live_stream_payment->teacher_id);
            $admin = User::findOrFail(2);
            return view('admin.teacher-on-call.teacher-on-call-invoice')->with([
                'teacher' => $teacher,
                'live_stream_payment' => $live_stream_payment,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchCallPaymentList($teacher_id,$payment_type)
    {
        try{
            $teacher = Teacher::findOrFail($teacher_id);
            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            if($payment_type == 'ongoing') {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
            } elseif($payment_type == 'pending') {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
            } else {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('teacher_payment_status','released')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('admin.teacher-on-call.ajax.teacher-call-list')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchReleasedPaymentCallList($payment_id)
    {
        try{
            $live_stream_payment = StudentTeacherOnCallLiveStreamingPayment::findOrFail($payment_id);
            $teacher = Teacher::findOrFail($live_stream_payment->teacher_id);
            $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->whereIn('id',explode(',',$live_stream_payment->student_teacher_on_call_live_streaming_ids))->where('teacher_id',$teacher->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.teacher-on-call.ajax.teacher-call-list')->with([
                    'teacher' => $teacher,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchReleasePayment($teacher_id,$payment_type)
    {
        try{
            $teacher = Teacher::findOrFail($teacher_id);
            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            if($payment_type == 'ongoing') {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
            } elseif($payment_type == 'pending') {
                $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('admin.teacher-on-call.ajax.release-payment')->with([
                    'teacher' => $teacher,
                    'payment_type' => $payment_type,
                    'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
                    'student_teacher_on_call_live_streaming_ids' =>implode(',',$student_teacher_on_call_live_streamings->pluck('id')->toArray())
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function SubmitReleasePayment(Request $request,$teacher_id,$payment_type)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'payment_mode' => 'required',
        ]);
        if($validator->passes()) {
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
                $student_teacher_on_call_live_streaming_ids = $request->student_teacher_on_call_live_streaming_ids;
                while(true) {
                    $transaction_number='TRN-'.random_int(100000, 999999);
                    if (!StudentTeacherOnCallLiveStreamingPayment::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
                if($payment_type == 'ongoing') {
                    $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->whereIn('id',explode(',',$student_teacher_on_call_live_streaming_ids))->where('teacher_id',$teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();

                    $payment_for_week_start = (isset($student_teacher_on_call_live_streamings->last()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($student_teacher_on_call_live_streamings->first()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->first()->created_at)->format('d M Y') : '-';

                    StudentTeacherOnCallLiveStreaming::whereIn('id',explode(',',$student_teacher_on_call_live_streaming_ids))->where('teacher_id',$teacher->id)->where('teacher_payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->update([
                        'teacher_payment_status' => 'released',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);
                    StudentTeacherOnCallLiveStreamingPayment::create([
                        'teacher_id' => $teacher->id,
                        'total_billed_minutes' => $student_teacher_on_call_live_streamings->SUM('total_in_minutes'),
                        'total_billed_amount' => $student_teacher_on_call_live_streamings->SUM('teacher_renumeration_amount_payable'),
                        'student_teacher_on_call_live_streaming_ids' => $student_teacher_on_call_live_streaming_ids,
                        'total_calls' => $student_teacher_on_call_live_streamings->count(),
                        'payment_mode' => $request->payment_mode,
                        'transaction_number' => $transaction_number,
                        'payment_release_date' => now(),
                        'payment_for_week_start' => $payment_for_week_start,
                        'payment_for_week_end' => $payment_for_week_end,
                        'teacher_payment_status' => 'released',
                    ]);
                } elseif($payment_type == 'pending') {
                    $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->whereIn('id',explode(',',$student_teacher_on_call_live_streaming_ids))->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->get();
                    $payment_for_week_start = (isset($student_teacher_on_call_live_streamings->last()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($student_teacher_on_call_live_streamings->first()->created_at)) ? Carbon::parse($student_teacher_on_call_live_streamings->first()->created_at)->format('d M Y') : '-';

                    StudentTeacherOnCallLiveStreaming::whereIn('id',explode(',',$student_teacher_on_call_live_streaming_ids))->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('teacher_payment_status','pending')->update([
                        'teacher_payment_status' => 'released',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);
                    StudentTeacherOnCallLiveStreamingPayment::create([
                        'teacher_id' => $teacher->id,
                        'total_billed_minutes' => $student_teacher_on_call_live_streamings->SUM('total_in_minutes'),
                        'total_billed_amount' => $student_teacher_on_call_live_streamings->SUM('teacher_renumeration_amount_payable'),
                        'student_teacher_on_call_live_streaming_ids' => $student_teacher_on_call_live_streaming_ids,
                        'total_calls' => $student_teacher_on_call_live_streamings->count(),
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
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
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
    
    public function manageTeacherOnCallPayment(Request $request)
{
    try {

        $weekStartDate = Carbon::now()->startOfWeek();
        $weekEndDate   = Carbon::now()->endOfWeek();

        // ðŸŸ¢ ONGOING
        $ongoing_teachers = Teacher::whereHas('student_teacher_on_call_live_streamings', function ($q) use ($weekStartDate, $weekEndDate) {
            $q->where('teacher_payment_status','pending')
              ->where('call_status','completed')
              ->whereBetween('created_at', [$weekStartDate, $weekEndDate]);
        })->get();

        foreach ($ongoing_teachers as $t) {

            $calls = StudentTeacherOnCallLiveStreaming::where('teacher_id',$t->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->whereBetween('created_at', [$weekStartDate, $weekEndDate])
                ->get();

            $t->total_calls = $calls->count();
            $t->payable_amount = $calls->sum('teacher_remuneration_amount_payable');
            $t->latest_date = $calls->first()->created_at ?? '-';
            $t->weekStart = $weekStartDate->format('d M');
            $t->weekEnd = $weekEndDate->format('d M');
        }

        // ðŸŸ¡ PENDING
        $pending_teachers = Teacher::whereHas('student_teacher_on_call_live_streamings', function ($q) use ($weekStartDate) {
            $q->where('teacher_payment_status','pending')
              ->where('call_status','completed')
              ->where('created_at','<',$weekStartDate);
        })->get();

        foreach ($pending_teachers as $t) {

            $calls = StudentTeacherOnCallLiveStreaming::where('teacher_id',$t->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->where('created_at','<',$weekStartDate)
                ->get();

            $t->total_calls = $calls->count();
            $t->payable_amount = $calls->sum('teacher_remuneration_amount_payable');
            $t->latest_date = $calls->first()->created_at ?? '-';

            $t->payOut_from = optional($calls->last())->created_at 
                ? Carbon::parse($calls->last()->created_at)->format('d M Y') : '-';

            $t->payOut_to = optional($calls->first())->created_at 
                ? Carbon::parse($calls->first()->created_at)->format('d M Y') : '-';
        }

        $released_payments = StudentTeacherOnCallLiveStreamingPayment::latest()->get();

        return view('admin.teacher-on-call.manage-teacher-oncall-payment')->with([
            'ongoing_teachers' => $ongoing_teachers,
            'pending_teachers' => $pending_teachers,
            'released_payments' => $released_payments
        ]);

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

   public function fetchOnCallPaymentList($teacher_id, $payment_type)
{
    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd   = Carbon::now()->endOfWeek();

        if($payment_type == 'ongoing') {

            $calls = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->whereBetween('created_at',[$weekStart,$weekEnd])
                ->get();

        } elseif($payment_type == 'pending') {

            $calls = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->where('created_at','<',$weekStart)
                ->get();

        } else {

            $calls = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','paid')
                ->get();
        }

        return response()->json([
            "success" => true,
            "html" => view('admin.teacher-on-call.ajax.teacher-oncall-list')->with([
                'teacher' => $teacher,
                'calls' => $calls,
            ])->render(),
        ]);

    } catch(\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' =>$ex->getMessage(),
        ]);
    }
}

public function fetchReleasedOnCallPaymentList($id)
{
    try {

        $payment = \App\StudentTeacherOnCallLiveStreamingPayment::findOrFail($id);

        if (empty($payment->student_teacher_on_call_live_streaming_ids)) {
            return response()->json([
                "success" => false,
                "msgText" => "No call data found"
            ]);
        }

        // ✅ Clean IDs properly
        $ids = array_map('trim', explode(',', $payment->student_teacher_on_call_live_streaming_ids));
        $ids = array_filter($ids);

        // ✅ Fetch with relation (IMPORTANT)
        $calls = \App\StudentTeacherOnCallLiveStreaming::with('student')
            ->whereIn('id', $ids)
            ->get();

        return response()->json([
            "success" => true,
            "html" => view('admin.teacher-on-call.ajax.teacher-oncall-list')->with([
                'calls' => $calls,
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

public function fetchReleasePaymentOnCall($teacher_id, $payment_type)
{
    try {

        $teacher = Teacher::findOrFail($teacher_id);

        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd   = Carbon::now()->endOfWeek();

        if($payment_type == 'ongoing') {

            $calls = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->whereBetween('created_at',[$weekStart,$weekEnd])
                ->get();

        } else {

            $calls = StudentTeacherOnCallLiveStreaming::where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->where('created_at','<',$weekStart)
                ->get();
        }

        return response()->json([
            "success" => true,
            "html" => view('admin.teacher-on-call.ajax.release-payment')->with([
                'teacher' => $teacher,
                'payment_type' => $payment_type,
                'student_teacher_on_call_live_streamings' => $calls,
                'student_teacher_on_call_live_streaming_ids' => implode(',', $calls->pluck('id')->toArray())
            ])->render(),
        ]);

    } catch(\Exception $ex){
        return response()->json([
            "success" => false,
            'msgText' =>$ex->getMessage(),
        ]);
    }
}

public function submitReleasePaymentOnCall(Request $request, $teacher_id, $payment_type)
{
    $validator = Validator::make($request->all(), [
        'payment_mode' => 'required',
    ]);

    if ($validator->passes()) {

        DB::beginTransaction();

        try {

            $teacher = Teacher::findOrFail($teacher_id);

            $call_ids = $request->call_ids;

            do {
                $txn = 'TRN-'.random_int(100000,999999);
            } while (StudentTeacherOnCallLiveStreamingPayment::where('transaction_number',$txn)->exists());

            $calls = StudentTeacherOnCallLiveStreaming::whereIn('id', explode(',',$call_ids))
                ->where('teacher_id',$teacher->id)
                ->where('teacher_payment_status','pending')
                ->get();

            StudentTeacherOnCallLiveStreaming::whereIn('id', explode(',',$call_ids))
                ->update([
                    'teacher_payment_status' => 'paid',
                    'payment_mode' => $request->payment_mode,
                    'payment_release_date' => now()
                ]);
                
                $payment_for_week_start = (isset($calls->last()->created_at)) ? Carbon::parse($calls->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($calls->first()->created_at)) ? Carbon::parse($calls->first()->created_at)->format('d M Y') : '-';

            StudentTeacherOnCallLiveStreamingPayment::create([
        
                 'teacher_id' => $teacher->id,
                        'total_billed_minutes' => $calls->SUM('total_in_minutes'),
                        'total_billed_amount' => $calls->SUM('teacher_remuneration_amount_payable'),
                        'student_teacher_on_call_live_streaming_ids' => $call_ids,
                        'total_calls' => $calls->count(),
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