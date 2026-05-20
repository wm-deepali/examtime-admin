<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Board;
use App\Coupon;
use App\CouponDetail;
use App\ExamCategory;
use App\Student;
use App\Studentpackage;
use App\LiveClassMembershipStudent;
use App\InterviewMembershipStudent;
use App\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::latest()->get();
        return view('admin.coupon.manage-coupons')->with([
            'coupons' => $coupons
        ]);
    }

    public function create()
    {
        $universities = University::all();
        $boards = Board::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        return view('admin.coupon.add-coupon')->with([
            'universities' => $universities,
            'boards' => $boards,
            'exam_categories' => $exam_categories,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'coupon_for' => 'required',
            'coupon_code'=>'required|unique:coupons',
            'discount_type'=>'required',
            'discount'=>'required|numeric|gt:0',
            'max_discount'=>'required|numeric|gt:0',
            'status' => 'required',
            'remark' => 'required',
            'active_from' => 'required',
            'active_till' => 'required',
            'subtotal_range_begin' => 'required|gte:0',
            'subtotal_range_end' => 'required|gt:0',
            'limit_number_of_use' => 'required',
            'max_number_of_use' => 'required|gt:0',
            'max_number_of_use_per_user' => 'required|gt:0',
            'exam_type' => 'required_if:coupon_for,exam',
            'university' => 'required_if:exam_type,course_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
        ]);
        $validator->after(function($validator) use($request){
            if($request->discount_type=='percentage' && $request->discount > 100) {
                $validator->errors()->add('discount','Discount Percentage Cannot be greater than 100');
            }
        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $data=array(
                    'coupon_for' => $request->coupon_for,
                    'coupon_code' => $request->coupon_code,
                    'discount_type' => $request->discount_type,
                    'discount' => $request->discount,
                    'max_discount' => $request->max_discount,
                    'status' => $request->status,
                    'remark' => $request->remark,
                    'active_from' => $request->active_from,
                    'active_till' => $request->active_till,
                    'subtotal_range_begin' => $request->subtotal_range_begin,
                    'subtotal_range_end' => $request->subtotal_range_end,
                    'limit_number_of_use' => $request->limit_number_of_use,
                    'max_number_of_use' => $request->max_number_of_use,
                    'number_of_use_remaining' => $request->max_number_of_use,
                    'number_used' => 0,
                    'max_number_of_use_per_user' => $request->max_number_of_use_per_user,
                    'exam_type' => $request->exam_type,
                    'university_ids' => $request->university,
                    'exam_category_ids' => $request->exam_category,
                    'board_ids' => $request->board,
                );
                $coupon = Coupon::create($data);
                if($request->exam_type == 'course_wise') {
                    $university_ids = explode(',',$request->university);
                    foreach($university_ids as $university_id) {
                        CouponDetail::create([
                            'coupon_id' => $coupon->id,
                            'university_id' => $university_id,
                        ]);
                    }
                }
                if($request->exam_type == 'board_wise') {
                    $board_ids = explode(',',$request->board);
                    foreach($board_ids as $board_id) {
                        CouponDetail::create([
                            'coupon_id' => $coupon->id,
                            'board_id' => $board_id,
                        ]);
                    }
                }
                if($request->exam_type == 'category_wise') {
                    $exam_category_ids = explode(',',$request->exam_category);
                    foreach($exam_category_ids as $exam_category_id) {
                        CouponDetail::create([
                            'coupon_id' => $coupon->id,
                            'exam_category_id' => $exam_category_id,
                        ]);
                    }
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Created',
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
            DB::rollback();
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function show($id)
    {
        try {
            $coupon = Coupon::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.coupon.ajax.view-coupon')->with([
                    'coupon' => $coupon,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function edit($id)
    {
        try {
            $coupon = Coupon::findOrFail($id);
            $universities = University::all();
            $boards = Board::all();
            $exam_categories = ExamCategory::whereNull('parent_id')->get();
            return view('admin.coupon.edit-coupon')->with([
                'coupon' => $coupon,
                'universities' => $universities,
                'boards' => $boards,
                'exam_categories' => $exam_categories,
            ]);
        } catch(\Exception $ex) {
            
        }
    }

    public function update(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'coupon_for' => 'required',
            'coupon_code'=>['required',Rule::unique('coupons')->ignore($id)],
            'discount_type'=>'required',
            'discount'=>'required|numeric|gt:0',
            'max_discount'=>'required|numeric|gt:0',
            'remark' => 'required',
            'status' => 'required',
            'active_from' => 'required',
            'active_till' => 'required',
            'subtotal_range_begin' => 'required|gte:0',
            'subtotal_range_end' => 'required|gt:0',
            'limit_number_of_use' => 'required',
            'max_number_of_use' => 'required|gt:0',
            'max_number_of_use_per_user' => 'required|gt:0',
            'exam_type' => 'required_if:coupon_for,exam',
            'university' => 'required_if:exam_type,course_wise',
            'exam_category' => 'required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
        ]);
        $validator->after(function($validator) use($request){
            if($request->discount_type=='percentage' && $request->discount > 100) {
                $validator->errors()->add('discount','Discount Percentage Cannot be greater than 100');
            }
        });
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $coupon = Coupon::findOrFail($id);
                $data = array(
                    'coupon_for' => $request->coupon_for,
                    'coupon_code' => $request->coupon_code,
                    'discount_type' => $request->discount_type,
                    'discount' => $request->discount,
                    'max_discount' => $request->max_discount,
                    'remark' => $request->remark,
                    'status' => $request->status,
                    'active_from' => $request->active_from,
                    'active_till' => $request->active_till,
                    'subtotal_range_begin' => $request->subtotal_range_begin,
                    'subtotal_range_end' => $request->subtotal_range_end,
                    'limit_number_of_use' => $request->limit_number_of_use,
                    'max_number_of_use' => $request->max_number_of_use,
                    'number_of_use_remaining' => $request->max_number_of_use,
                    'number_used' => 0,
                    'max_number_of_use_per_user' => $request->max_number_of_use_per_user,
                    'exam_type' => $request->exam_type,
                    'university_ids' => $request->university,
                    'exam_category_ids' => $request->exam_category,
                    'board_ids' => $request->board,
                );
                $coupon->update($data);
                CouponDetail::where('coupon_id',$coupon->id)->delete();
                if($request->exam_type == 'course_wise') {
                    $university_ids = explode(',',$request->university);
                    foreach($university_ids as $university_id) {
                        CouponDetail::create([
                            'coupon_id' => $coupon->id,
                            'university_id' => $university_id,
                        ]);
                    }
                }
                if($request->exam_type == 'board_wise') {
                    $board_ids = explode(',',$request->board);
                    foreach($board_ids as $board_id) {
                        CouponDetail::create([
                            'coupon_id' => $coupon->id,
                            'board_id' => $board_id,
                        ]);
                    }
                }
                if($request->exam_type == 'category_wise') {
                    $exam_category_ids = explode(',',$request->exam_category);
                    foreach($exam_category_ids as $exam_category_id) {
                        CouponDetail::create([
                            'coupon_id' => $coupon->id,
                            'exam_category_id' => $exam_category_id,
                        ]);
                    }
                }
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Updated',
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
            DB::rollback();
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $coupon = Coupon::findOrFail($id);
            CouponDetail::where('coupon_id',$coupon->id)->delete();
            $coupon->delete();
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function changeStatus($id)
    {
        try {
            $coupon = Coupon::findOrFail($id);
            $data=array();
            if($coupon->status == 'active') {
                $data['status'] = 'block';
            } else {
                $data['status'] = 'active';
            }
            $coupon->update($data);
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function sendCouponUser($id)
    {
        try {
            $coupon = Coupon::findOrFail($id);
            return view('admin.coupon.send-coupon-user')->with([
                'coupon' => $coupon
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function verifyStudentContact(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact'=>'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $contacts = array_values(array_filter(explode(',',$request->contact)));
                $students = Student::whereIn('contact',$contacts)->get();
                return response()->json([
                    "success" => true,
                    "html" => view('admin.ajax.view-student-list')->with([
                        'students' => $students,
                    ])->render(),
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
            DB::rollback();
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function sendCouponStudent(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'contact'=>'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                $coupon = Coupon::findOrFail($id);
                $contacts = array_values(array_filter(explode(',',$request->contact)));
                $students = Student::whereIn('contact',$contacts)->get();
                foreach($students as $student){
                    $name = $student->name;
                    $couponcode = $coupon->coupon_code;
                    $message="Hello $name, \n Kindly use this Discount Coupon $couponcode to avail discount at Web Mingo, do not share this with anyone, it is for one-time use only. \n Thanks \n Admin";
                $dlt_id = '1307169700393425219';
                $request_parameter = array(
                    'authkey'   => '133780AZGqc6gKWfh63da1812P1',
                    'mobiles'   => $student->contact,
                    'message'   => urlencode($message),
                    'sender'    => 'WMINGO',
                    'route'     => '4',
                    'country'   => '91',
                    'unicode'   => '1',
                );
                $url = "https://sms.webmingo.in/api/sendhttp.php?";
                foreach($request_parameter as $key=>$val)
                {
                    $url.=$key.'='.$val.'&';
                }
                $url = $url.'DLT_TE_ID='.$dlt_id;
                $url =rtrim($url , "&");
                try {
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    //get response
                    $output = curl_exec($ch);
                    curl_close($ch);
                //     return response()->json([
                //     'success' => true,
                //     'message' => 'Otp Successfully Send on Your mobile number!',
                // ]);
                    // return true;
                } catch (\Exception $e) {
                    dd($e->getMessage());
                }
                }
                return response()->json([
                    "success" => true,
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
            DB::rollback();
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

   public function couponHistory($id)
{
    try {
        $coupon = Coupon::findOrFail($id);

        // ✅ Test Series / Packages
        $student_packages = Studentpackage::where('coupon_code', $coupon->coupon_code)->where('payment_status', 'paid')->get();

        // ✅ Live Classes
        $live_classes = LiveClassMembershipStudent::where('coupon_code', $coupon->coupon_code)->where('payment_status', 'paid')->get();

        // ✅ Interviews
        $interviews = InterviewMembershipStudent::where('coupon_code', $coupon->coupon_code)->where('payment_status', 'paid')->get();

        return view('admin.coupon.coupon-history')->with([
            'coupon' => $coupon,
            'student_packages' => $student_packages,
            'live_classes' => $live_classes,
            'interviews' => $interviews,
        ]);

    } catch(\Exception $ex) {
        return back()->with('error', $ex->getMessage());
    }
}
}
