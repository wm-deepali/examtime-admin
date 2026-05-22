<?php
namespace App\Http\Controllers\Api\V1;
use Validator;
use App\{
    ApiKey,
    Coupon,
    ExamCategory,
    CompetitiveCommission,
    StudentTestAttempt,
    ExamFeature,
    EmailTemplate,
    GstSetting,
    PromotionalBanner,
    GeneralSetting, 
    InterviewPackage, 
    InterviewScheduleDetailTeacher,
    InterviewMembershipStudent,
    LiveClassPackage,
    LiveClassSchedule,
    LiveClassMembershipStudent,
    ManageQuiz,  
    MemberShipResourceModal, 
    MobileMessageTemplate,
    PermissionSetting,
    PreviousYearTestSeries,
    Question,
    QuestionDetail,
    ReferralMaster,
    Slider,
    Student,
    StudentCart,
    StudentCartUnauth,
    StudentLiveClassStreaming,
    StudentNote,
    Studentpackage,
    Studentpackagedetail,
    StudentPackageTest,
    StudentPackageTestQuestion,
    StudentPackageTestQuestionDetail,
    StudentTeacherOnCallLiveStreaming,
    StudentTeacherOnCallPackage,
    StudentTeacherOnCallPackageExtraMinute,
    StudentTest,
    StudentTestCode,
    StudentTestDetailQuestion,
    StudentTeacherOnCallLiveStreamingMessage,
    StudentTestDetail,
    StudentTestResult,
    StudentQuiz,
    StudentQuizQuestion,
    StudentWalletHistory, 
    Subject,
    Teacher,
    TeacherLiveCounsellingDetail,
    TeacherOnCallPackage,
    TeacherOnCallReview,
    LiveClassReview,
    InterviewReview,
    Test,
    TestDetail,
    Testpackage,
    TestSeries,
    TrainingResourceMemberShipUserModal,
    User,
    StudentTeacherOnCall,
    StudentOrder,
    VideoCallMethod,
    Wishlist,
    PercentageSystem,
    SiteGstSetting,
    News,
    Notification,
    CompetitiveTopic,
    LiveClassScheduleMain,
    StudentLiveClassBooking,
    StudentLiveClassScheduleBooking,
    StudentMessage,
    StudentWelcomeBonus,
    StudentOtp,
    LiveClassAssignmentSubmission
};
use App\Jobs\{
    SendOtp,
    SendMailCommon
};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Jenssegers\Agent\Agent;
use Stevebauman\Location\Facades\Location;
use Torann\GeoIP\Facades\GeoIP;
use Illuminate\Validation\Rule;
use Session;
use Storage;
use Image;
use App\Http\Resources\{
    InvoiceInterviewResorce,
    InvoiceLiveClassResorce,
    InvoiceMembershipResorce,
    InterviewOrderResource, 
    InterviewScheduleResource,
    InvoiceTeacherOnCallResorce,
    LiveClassOrderResource,
    LiveClassScheduleResource,
    MembershipOrderResource,
    StudentCartResource, 
    StudentTeacherOnCallPackageResource,
    StudentTeacherOnCallLiveStreamingResource,
    StudentTeacherOnCallLiveStreamingMessageResource,
    StudentPackageTestResource,
    StudentResource,
    StudentResultResource,
    StudentTestDetailQuestionResource,
    StudentTestSolutionResource,
    TeacherOnCallHistoryResorce,
    TeacheronCallOrderResource,
    TeacherResource,
    WishlistResource,
    StudentPackageResource,
    StudentTestSeriesPackageResource,
    StudentTestResource,
    StudentResultMainResource,
    TrainingResourceUserPdfResource,
    InterviewOrdeSchedulerResource,
    LiveClassOrdeScheduleResource,
    LiveClassScheduleHistoryResource,
    StudentTestCompleteResource,
    LiveClassRoomResource
    };
use Razorpay\Api\Api; 
use PDF;
use Carbon\Carbon; 
use Illuminate\Database\Eloquent\Builder;
use App\Events\TeacherLiveClassStatusUpdate;
use App\Events\VideoCallEnded;
use App\Events\MakeAgoraCall;
use App\Events\LiveStreamMessage;
use App\Traits\ZoomTrait;
use App\Classes\AgoraDynamicKey\RtcTokenBuilder;
use App\Notifications\StudentNotification;
use Illuminate\Support\Facades\Retry;
use App\Helpers\AgoraRTM;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;

class AuthController extends Controller
{ 
    use ZoomTrait;
    public function __construct(){
        $this->updateorderstudent();
    }
    
    public function signup(Request $request)
    {
        $welcomeBonusApplied = false;
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|min:3|max:55',
            'last_name' => 'required|min:3|max:55',
            'email' => 'required|email|unique:students',
            'mobile_number' => 'required|digits:10|unique:students,contact',
            'password' => 'nullable|confirmed|min:8|max:20|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]+$/',
            'password_confirmation' => 'nullable',
            'address' => 'nullable',
            'device_id' => 'required',
            'country' => 'nullable|integer|exists:countries,id',
            'state' => 'nullable|integer|exists:states,id',
            'city' => 'nullable|integer|exists:cities,id',
        ], [
            'password.regex' => 'Password must be 8 characters and include at least one uppercase letter, one lowercase letter,one special character and one digit'
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                while (true) {
                    $registration_number = 'SRN-' . random_int(1000000, 9999999);
                    if (!Student::where('registration_number', $registration_number)->exists()) {
                        break;
                    }
                }
                $fullName = $request->first_name . $request->last_name;
                $get_name = mb_substr(str_replace(' ', '', $fullName), 0, 5);
                $get_contact = mb_substr($request->mobile_number, -5);


                $studentData = array(
                    'name' => $request->first_name . " " . $request->last_name,
                    'contact' => $request->mobile_number,
                    'email' => $request->email,
                    'dob' => Null,
                    'gender' => Null,
                    'address' => Null,
                    'country_id' => $request->country,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'password' => Hash::make($request->password),
                    'registration_number' => $registration_number,
                    'referral_code' => strtoupper($get_name . $get_contact),
                    'wallet_amount' => 0,
                    'status' => 'active',
                );
                $student = Student::create($studentData);

                // =======================
                // WELCOME BONUS LOGIC
                // =======================
                $welcomeBonus = StudentWelcomeBonus::where('is_active', 1)->first();

                if ($welcomeBonus && $welcomeBonus->amount > 0) {

                    while (true) {
                        $transaction_number = 'WB-' . random_int(100000, 999999);
                        if (!StudentWalletHistory::where('transaction_number', $transaction_number)->exists()) {
                            break;
                        }
                    }

                    StudentWalletHistory::create([
                        'student_id' => $student->id,
                        'amount' => $welcomeBonus->amount,
                        'wallet_amount_before_transaction' => $student->wallet_amount,
                        'wallet_amount_after_transaction' => $student->wallet_amount + $welcomeBonus->amount,
                        'transaction_type' => 'credit',
                        'transaction_number' => $transaction_number,
                        'transaction_detail' => 'welcome_bonus',
                        'remark' => 'Welcome Bonus on Registration',
                        'transaction_status' => 'success',
                        'transaction_approved' => 'yes',
                    ]);

                    $student->update([
                        'wallet_amount' => $student->wallet_amount + $welcomeBonus->amount,
                    ]);
                    $welcomeBonusApplied = true;
                }


                // =======================
                // REFERRAL LOGIC (FINAL)
                // =======================

                $referred_by = null;

                // Validate referral code if provided
                if ($request->filled('referral_code')) {
                    $referred_by = Student::where('referral_code', $request->referral_code)->first();

                    //  Invalid referral code
                    if (!$referred_by) {
                        throw new \Exception('Invalid referral code');
                    }

                    //  Self-referral not allowed
                    if ($referred_by->id === $student->id) {
                        throw new \Exception('You cannot use your own referral code');
                    }
                }

                if ($referred_by) {

                    // Get active referral rule
                    $referral_master = ReferralMaster::where('status', 'active')->firstOrFail();

                    // Save referral meta on new student
                    $student->update([
                        'referred_by' => $referred_by->referral_code,
                        'sender_amount' => $referral_master->sender_amount,
                        'sender_first_order_required' => $referral_master->sender_first_order_required,
                        'receiver_amount' => $referral_master->receiver_amount,
                        'receiver_first_order_required' => $referral_master->receiver_first_order_required,
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | SENDER CREDIT (Immediate only if first order NOT required)
                    |--------------------------------------------------------------------------
                    */
                    if (
                        $referral_master->sender_first_order_required === 'no' &&
                        $student->sender_amount_status !== 'success'
                    ) {
                        do {
                            $transaction_number = 'ONL-' . random_int(100000, 999999);
                        } while (
                            StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                        );

                        StudentWalletHistory::create([
                            'student_id' => $referred_by->id,
                            'amount' => $referral_master->sender_amount,
                            'wallet_amount_before_transaction' => $referred_by->wallet_amount,
                            'wallet_amount_after_transaction' =>
                                $referred_by->wallet_amount + $referral_master->sender_amount,
                            'transaction_number' => $transaction_number,
                            'remark' => 'Referral reward (sender)',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);

                        $referred_by->update([
                            'wallet_amount' =>
                                $referred_by->wallet_amount + $referral_master->sender_amount,
                        ]);

                        $student->update([
                            'sender_amount_status' => 'success',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | RECEIVER CREDIT (Immediate only if first order NOT required)
                    |--------------------------------------------------------------------------
                    */
                    if (
                        $referral_master->receiver_first_order_required === 'no' &&
                        $student->receiver_amount_status !== 'success'
                    ) {
                        do {
                            $transaction_number = 'ONL-' . random_int(100000, 999999);
                        } while (
                            StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                        );

                        StudentWalletHistory::create([
                            'student_id' => $student->id,
                            'amount' => $referral_master->receiver_amount,
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' =>
                                $student->wallet_amount + $referral_master->receiver_amount,
                            'transaction_number' => $transaction_number,
                            'remark' => 'Referral reward (receiver)',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);

                        $student->update([
                            'wallet_amount' =>
                                $student->wallet_amount + $referral_master->receiver_amount,
                            'receiver_amount_status' => 'success',
                        ]);
                    }
                }


                $student_carts = StudentCartUnauth::where('device_id', $request->device_id)->get();
                foreach ($student_carts as $student_cart) {
                    StudentCart::create([
                        'student_id' => $student->id,
                        'type' => $student_cart['type'],
                        'name' => $student_cart['name'],
                        'image' => $student_cart['image'],
                        'description' => $student_cart['description'],
                        'validity' => $student_cart['validity'],
                        'testpackage_id' => $student_cart['testpackage_id'],
                        'test_series_id' => $student_cart['test_series_id'],
                        'test_id' => $student_cart['test_id'],
                        'previous_year_test_package_id' => $student_cart['previous_year_test_package_id'],
                        'previous_year_test_series_id' => $student_cart['previous_year_test_series_id'],
                        'university_id' => $student_cart['university_id'],
                        'course_id' => $student_cart['course_id'],
                        'semester_id' => $student_cart['semester_id'],
                        'board_id' => $student_cart['board_id'],
                        'grade_id' => $student_cart['grade_id'],
                        'exam_category_id' => $student_cart['exam_category_id'],
                        'cost' => $student_cart['cost'],
                        'discount' => $student_cart['discount'],
                        'cost_after_discount' => $student_cart['cost_after_discount'],
                        'data_details' => $student_cart['data_details'],
                    ]);
                }
                StudentCartUnauth::where('device_id', $request->device_id)->delete();
                $token = $student->createToken('auth_token')->plainTextToken;
                DB::commit();
                return response()->json([
                    'success' => true,
                    'welcome_bonus_applied' => $welcomeBonusApplied,
                    'message' => 'Student Registered Successfully!',
                    'token' => $token,
                    'token_type' => 'Bearer',
                ], 200);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }

    public function googlelogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'email|required',
            'name' => 'required',
            'device_id' => 'required',
            'google_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()
            ], 422);
        }
        $student = Student::where('email', $request->email)->first();
        if (!$student) {
            while (true) {
                $registration_number = 'SRN-' . random_int(1000000, 9999999);
                if (!Student::where('registration_number', $registration_number)->exists()) {
                    break;
                }
            }
            $baseName = mb_substr(str_replace(' ', '', $request->name), 0, 5);

            do {
                $referral_code = strtoupper($baseName . random_int(10000, 99999));
            } while (Student::where('referral_code', $referral_code)->exists());

            $studentData = [
                'name' => $request->name,
                'email' => $request->email,
                'email_verified' => 'yes',
                'status' => 'active',
                'google_id' => $request->google_id,
                'registration_number' => $registration_number,
                'referral_code' => $referral_code,
                'wallet_amount' => 0,
            ];
            $student = Student::create($studentData);
            // =======================
// WELCOME BONUS (ONLY ON FIRST CREATE)
// =======================
            $welcomeBonus = StudentWelcomeBonus::where('is_active', 1)->first();

            if ($welcomeBonus && $welcomeBonus->amount > 0) {

                while (true) {
                    $transaction_number = 'WB-' . random_int(100000, 999999);
                    if (!StudentWalletHistory::where('transaction_number', $transaction_number)->exists()) {
                        break;
                    }
                }

                StudentWalletHistory::create([
                    'student_id' => $student->id,
                    'amount' => $welcomeBonus->amount,
                    'wallet_amount_before_transaction' => 0,
                    'wallet_amount_after_transaction' => $welcomeBonus->amount,
                    'transaction_type' => 'credit',
                    'transaction_detail' => 'welcome_bonus',
                    'transaction_number' => $transaction_number,
                    'remark' => 'Welcome Bonus on Registration',
                    'transaction_status' => 'success',
                    'transaction_approved' => 'yes',
                ]);

                $student->update([
                    'wallet_amount' => $welcomeBonus->amount,
                ]);
            }
            // =======================
            // REFERRAL LOGIC (FINAL)
            // =======================

            $referred_by = null;

            //  Validate referral code if provided
            if ($request->filled('referral_code')) {
                $referred_by = Student::where('referral_code', $request->referral_code)->first();

                //  Invalid referral code
                if (!$referred_by) {
                    throw new \Exception('Invalid referral code');
                }

                //  Self-referral not allowed
                if ($referred_by->id === $student->id) {
                    throw new \Exception('You cannot use your own referral code');
                }
            }

            if ($referred_by) {

                // Get active referral rule
                $referral_master = ReferralMaster::where('status', 'active')->firstOrFail();

                // Save referral meta on new student
                $student->update([
                    'referred_by' => $referred_by->referral_code,
                    'sender_amount' => $referral_master->sender_amount,
                    'sender_first_order_required' => $referral_master->sender_first_order_required,
                    'receiver_amount' => $referral_master->receiver_amount,
                    'receiver_first_order_required' => $referral_master->receiver_first_order_required,
                ]);

                /*
                |--------------------------------------------------------------------------
                | SENDER CREDIT (Immediate only if first order NOT required)
                |--------------------------------------------------------------------------
                */
                if (
                    $referral_master->sender_first_order_required === 'no' &&
                    $student->sender_amount_status !== 'success'
                ) {
                    do {
                        $transaction_number = 'ONL-' . random_int(100000, 999999);
                    } while (
                        StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                    );

                    StudentWalletHistory::create([
                        'student_id' => $referred_by->id,
                        'amount' => $referral_master->sender_amount,
                        'wallet_amount_before_transaction' => $referred_by->wallet_amount,
                        'wallet_amount_after_transaction' =>
                            $referred_by->wallet_amount + $referral_master->sender_amount,
                        'transaction_number' => $transaction_number,
                        'remark' => 'Referral reward (sender)',
                        'transaction_status' => 'success',
                        'transaction_approved' => 'yes',
                    ]);

                    $referred_by->update([
                        'wallet_amount' =>
                            $referred_by->wallet_amount + $referral_master->sender_amount,
                    ]);

                    $student->update([
                        'sender_amount_status' => 'success',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | RECEIVER CREDIT (Immediate only if first order NOT required)
                |--------------------------------------------------------------------------
                */
                if (
                    $referral_master->receiver_first_order_required === 'no' &&
                    $student->receiver_amount_status !== 'success'
                ) {
                    do {
                        $transaction_number = 'ONL-' . random_int(100000, 999999);
                    } while (
                        StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                    );

                    StudentWalletHistory::create([
                        'student_id' => $student->id,
                        'amount' => $referral_master->receiver_amount,
                        'wallet_amount_before_transaction' => $student->wallet_amount,
                        'wallet_amount_after_transaction' =>
                            $student->wallet_amount + $referral_master->receiver_amount,
                        'transaction_number' => $transaction_number,
                        'remark' => 'Referral reward (receiver)',
                        'transaction_status' => 'success',
                        'transaction_approved' => 'yes',
                    ]);

                    $student->update([
                        'wallet_amount' =>
                            $student->wallet_amount + $referral_master->receiver_amount,
                        'receiver_amount_status' => 'success',
                    ]);
                }
            }
        }

        $student_carts = StudentCartUnauth::where('device_id', $request->device_id)->get();
        foreach ($student_carts as $student_cart) {
            StudentCart::create([
                'student_id' => $student->id,
                'type' => $student_cart['type'],
                'name' => $student_cart['name'],
                'image' => $student_cart['image'],
                'description' => $student_cart['description'],
                'validity' => $student_cart['validity'],
                'testpackage_id' => $student_cart['testpackage_id'],
                'test_series_id' => $student_cart['test_series_id'],
                'test_id' => $student_cart['test_id'],
                'previous_year_test_package_id' => $student_cart['previous_year_test_package_id'],
                'previous_year_test_series_id' => $student_cart['previous_year_test_series_id'],
                'university_id' => $student_cart['university_id'],
                'course_id' => $student_cart['course_id'],
                'semester_id' => $student_cart['semester_id'],
                'board_id' => $student_cart['board_id'],
                'grade_id' => $student_cart['grade_id'],
                'exam_category_id' => $student_cart['exam_category_id'],
                'cost' => $student_cart['cost'],
                'discount' => $student_cart['discount'],
                'cost_after_discount' => $student_cart['cost_after_discount'],
                'data_details' => $student_cart['data_details'],
            ]);
        }
        StudentCartUnauth::where('device_id', $request->device_id)->delete();
        //  $user =   Student::query()
        //         ->firstOrCreate(['email'=> $request->email],[
        //         'name'=> $request->name,
        //         'email'=> $request->email,
        //         'google_id'=> $request->google_id,
        //         ]);
        $token = $student->createToken('auth_token')->plainTextToken;
        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'success' => true,
            'message' => 'Student Login Successfully!',
        ]);
    }

   public function login(Request $request)
{
    $input = trim($request->input);

    // ✅ Validate input
    $validator = is_numeric($input)
        ? Validator::make($request->all(), ['input' => 'required|digits:10'])
        : Validator::make($request->all(), ['input' => 'required|email']);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'code' => 422,
            'errors' => $validator->errors(),
        ], 422);
    }

    try {

        $isNewUser = false;
        $otp = rand(100000, 999999);

        /*
        |--------------------------------------------------------------------------
        | MOBILE LOGIN
        |--------------------------------------------------------------------------
        */
        if (is_numeric($input)) {

            $student = Student::where('contact', $input)->first();

            if ($student && $student->status === 'block') {
                return response()->json([
                    'success' => false,
                    'message' => 'Your Account is Blocked',
                ], 422);
            }

            if (!$student) {
                $isNewUser = true;

                // remove old OTP
                StudentOtp::where('input', $input)->delete();

                StudentOtp::create([
                    'input' => $input,
                    'otp' => $otp,
                    'expires_at' => now()->addMinutes(10),
                ]);
            } else {
                $student->update(['otp' => $otp]);
            }

            // ✅ EXACT DLT TEMPLATE MESSAGE (match approved template)
           $message = "$otp is the One Time Password(OTP) to verify your MOB number at Web Mingo, This OTP is Usable only once and is valid for 10 min,PLS DO NOT SHARE THE OTP WITH ANYONE";

            // ✅ Dispatch SMS job
            SendOtp::dispatch([
                'mobile_number' => $input,
                'message' => $message,
                'dlt_id' => '1307161465983326774',
            ]);

            return response()->json([
                'success' => true,
                'is_new_user' => $isNewUser,
                'message' => 'OTP sent successfully on mobile',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | EMAIL LOGIN
        |--------------------------------------------------------------------------
        */
        $student = Student::where('email', $input)->first();

        if ($student && $student->status === 'block') {
            return response()->json([
                'success' => false,
                'message' => 'Your Account is Blocked',
            ], 422);
        }

        if (!$student) {
            $isNewUser = true;

            StudentOtp::where('input', $input)->delete();

            StudentOtp::create([
                'input' => $input,
                'otp' => $otp,
                'expires_at' => now()->addMinutes(10),
            ]);
        } else {
            $student->update(['otp' => $otp]);
        }

        // send email OTP
        SendMailCommon::dispatch([
            'subject' => 'OTP for Login',
            'view' => 'emails.otp-login',
            'otp' => $otp,
            'email_recepient' => $input,
        ]);

        return response()->json([
            'success' => true,
            'is_new_user' => $isNewUser,
            'message' => 'OTP sent successfully on email',
        ]);

    } catch (\Exception $ex) {
        \Log::error('Login OTP Error: '.$ex->getMessage());

        return response()->json([
            'success' => false,
            'msgText' => 'Something went wrong. Please try again.',
        ]);
    }
}


    public function verifyemailmobile(Request $request)
    {
        $isNewUser = false;
        $welcomeBonusApplied = false;

        if (is_numeric($request->input)) {
            $validator = Validator::make($request->all(), [
                'input' => 'required|digits:10',
                'otp' => 'required',
                'device_id' => 'required',
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'input' => 'required|email',
                'otp' => 'required',
                'device_id' => 'required',
            ]);
        }

        if (!$validator->passes()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {

            /*
            |--------------------------------------------------------------------------
            | MOBILE FLOW
            |--------------------------------------------------------------------------
            */
            if (is_numeric($request->input)) {

                $student = Student::where('contact', $request->input)->first();

                // OTP mismatch
                if ($student && $student->otp != $request->otp) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid Otp',
                    ], 400);
                }

                // Blocked user
                if ($student && $student->status === 'block') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Your Account is Blocked',
                    ], 422);
                }

                /*
                |--------------------------------------------------------------------------
                | CREATE STUDENT (FIRST TIME)
                |--------------------------------------------------------------------------
                */
                if (!$student) {

                  $otpRow = StudentOtp::where('input', $request->input)
    ->where('otp', $request->otp)
    ->where('expires_at', '>', now())
    ->first();

if (!$otpRow) {
    return response()->json([
        'success' => false,
        'message' => 'Invalid or Expired OTP',
    ], 400);
}



                    do {
                        $registration_number = 'SRN-' . random_int(1000000, 9999999);
                    } while (Student::where('registration_number', $registration_number)->exists());

                    do {
                        $referral_code = 'GST' . random_int(10000, 99999);
                    } while (Student::where('referral_code', $referral_code)->exists());

                    $student = Student::create([
                        'name' => 'Guest',
                        'contact' => $request->input,
                        'registration_number' => $registration_number,
                        'referral_code' => $referral_code,
                        'wallet_amount' => 0,
                        'status' => 'active',
                        'otp' => $request->otp,
                    ]);

                    $isNewUser = true;

                    /*
                    |--------------------------------------------------------------------------
                    | WELCOME BONUS
                    |--------------------------------------------------------------------------
                    */
                    $welcomeBonus = StudentWelcomeBonus::where('is_active', 1)->first();

                    if ($welcomeBonus && $welcomeBonus->amount > 0) {

                        do {
                            $transaction_number = 'WB-' . random_int(100000, 999999);
                        } while (
                            StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                        );

                        StudentWalletHistory::create([
                            'student_id' => $student->id,
                            'amount' => $welcomeBonus->amount,
                            'wallet_amount_before_transaction' => 0,
                            'wallet_amount_after_transaction' => $welcomeBonus->amount,
                            'transaction_type' => 'credit',
                            'transaction_detail' => 'welcome_bonus',
                            'transaction_number' => $transaction_number,
                            'remark' => 'Welcome Bonus on Registration',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);

                        $student->update([
                            'wallet_amount' => $welcomeBonus->amount,
                        ]);

                        $welcomeBonusApplied = true;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | REFERRAL LOGIC (SAME AS LOGIN)
                    |--------------------------------------------------------------------------
                    */
                    if ($request->filled('referral_code')) {

                        $referred_by = Student::where('referral_code', $request->referral_code)->first();

                        if (!$referred_by) {
                            throw new \Exception('Invalid referral code');
                        }

                        if ($referred_by->id === $student->id) {
                            throw new \Exception('You cannot use your own referral code');
                        }

                        $referral_master = ReferralMaster::where('status', 'active')->firstOrFail();

                        $student->update([
                            'referred_by' => $referred_by->referral_code,
                            'sender_amount' => $referral_master->sender_amount,
                            'sender_first_order_required' => $referral_master->sender_first_order_required,
                            'receiver_amount' => $referral_master->receiver_amount,
                            'receiver_first_order_required' => $referral_master->receiver_first_order_required,
                        ]);

                        /*
                        |--------------------------------------------------------------
                        | SENDER CREDIT (IF NO FIRST ORDER REQUIRED)
                        |--------------------------------------------------------------
                        */
                        if (
                            $referral_master->sender_first_order_required === 'no' &&
                            $student->sender_amount_status !== 'success'
                        ) {
                            do {
                                $transaction_number = 'ONL-' . random_int(100000, 999999);
                            } while (
                                StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                            );

                            StudentWalletHistory::create([
                                'student_id' => $referred_by->id,
                                'amount' => $referral_master->sender_amount,
                                'wallet_amount_before_transaction' => $referred_by->wallet_amount,
                                'wallet_amount_after_transaction' =>
                                    $referred_by->wallet_amount + $referral_master->sender_amount,
                                'transaction_number' => $transaction_number,
                                'remark' => 'Referral reward (sender)',
                                'transaction_status' => 'success',
                                'transaction_approved' => 'yes',
                            ]);

                            $referred_by->update([
                                'wallet_amount' =>
                                    $referred_by->wallet_amount + $referral_master->sender_amount,
                            ]);

                            $student->update([
                                'sender_amount_status' => 'success',
                            ]);
                        }

                        /*
                        |--------------------------------------------------------------
                        | RECEIVER CREDIT (IF NO FIRST ORDER REQUIRED)
                        |--------------------------------------------------------------
                        */
                        if (
                            $referral_master->receiver_first_order_required === 'no' &&
                            $student->receiver_amount_status !== 'success'
                        ) {
                            do {
                                $transaction_number = 'ONL-' . random_int(100000, 999999);
                            } while (
                                StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                            );

                            StudentWalletHistory::create([
                                'student_id' => $student->id,
                                'amount' => $referral_master->receiver_amount,
                                'wallet_amount_before_transaction' => $student->wallet_amount,
                                'wallet_amount_after_transaction' =>
                                    $student->wallet_amount + $referral_master->receiver_amount,
                                'transaction_number' => $transaction_number,
                                'remark' => 'Referral reward (receiver)',
                                'transaction_status' => 'success',
                                'transaction_approved' => 'yes',
                            ]);

                            $student->update([
                                'wallet_amount' =>
                                    $student->wallet_amount + $referral_master->receiver_amount,
                                'receiver_amount_status' => 'success',
                            ]);
                        }
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | FINAL LOGIN
                |--------------------------------------------------------------------------
                */
                $session = Str::random(40);
                $agent = new Agent();
                $currentUserInfo = GeoIP::getLocation($request->ip());

                $student->update([
                    'otp' => null,
                    'mobile_verified' => 'yes',
                    'session_identifier' => $session,
                    'device_type' => $agent->platform(),
                    'device_name' => $agent->device(),
                    'location' => $currentUserInfo->country . ',' . $currentUserInfo->state_name . ',' . $currentUserInfo->city,
                    'ip' => $request->ip(),
                    'loggedin_at' => now(),
                ]);

                // Merge carts
                $student_carts = StudentCartUnauth::where('device_id', $request->device_id)->get();
                foreach ($student_carts as $cart) {
                    StudentCart::create(array_merge(
                        $cart->toArray(),
                        ['student_id' => $student->id]
                    ));
                }
                StudentCartUnauth::where('device_id', $request->device_id)->delete();

                Session::put('session_identifier', $session);

                return response()->json([
                    'success' => true,
                    'is_new_user' => $isNewUser,
                    'welcome_bonus_applied' => $welcomeBonusApplied,
                    'message' => 'Student Login Successfully!',
                    'token' => $student->createToken('auth_token')->plainTextToken,
                    'token_type' => 'Bearer',
                ]);
            } else {

                $student = Student::where('email', $request->input)->first();

                /*
                |--------------------------------------------------------------------------
                | EXISTING STUDENT → OTP FROM DB
                |--------------------------------------------------------------------------
                */
                if ($student) {

                    if ($student->otp != $request->otp) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Invalid OTP',
                        ], 400);
                    }

                    if ($student->status === 'block') {
                        return response()->json([
                            'success' => false,
                            'message' => 'Your Account is Blocked',
                        ], 422);
                    }
                }
                /*
                |--------------------------------------------------------------------------
                | NEW STUDENT → OTP FROM CACHE
                |--------------------------------------------------------------------------
                */ else {

                    $otpRow = StudentOtp::where('input', $request->input)
    ->where('otp', $request->otp)
    ->where('expires_at', '>', now())
    ->first();

if (!$otpRow) {
    return response()->json([
        'success' => false,
        'message' => 'Invalid or Expired OTP',
    ], 400);
}
                    // Unique numbers
                    do {
                        $registration_number = 'SRN-' . random_int(1000000, 9999999);
                    } while (Student::where('registration_number', $registration_number)->exists());

                    do {
                        $referral_code = 'GST' . random_int(10000, 99999);
                    } while (Student::where('referral_code', $referral_code)->exists());

                    // CREATE STUDENT
                    $student = Student::create([
                        'name' => 'Guest',
                        'email' => $request->input,
                        'registration_number' => $registration_number,
                        'referral_code' => $referral_code,
                        'wallet_amount' => 0,
                        'status' => 'active',
                        'email_verified' => 'yes',
                        'otp' => null,
                    ]);

                    $isNewUser = true;

                    /*
                    |--------------------------------------------------------------------------
                    | WELCOME BONUS (OPTIONAL – SAME AS MOBILE)
                    |--------------------------------------------------------------------------
                    */
                    $welcomeBonus = StudentWelcomeBonus::where('is_active', 1)->first();

                    if ($welcomeBonus && $welcomeBonus->amount > 0) {

                        do {
                            $transaction_number = 'WB-' . random_int(100000, 999999);
                        } while (
                            StudentWalletHistory::where('transaction_number', $transaction_number)->exists()
                        );

                        StudentWalletHistory::create([
                            'student_id' => $student->id,
                            'amount' => $welcomeBonus->amount,
                            'wallet_amount_before_transaction' => 0,
                            'wallet_amount_after_transaction' => $welcomeBonus->amount,
                            'transaction_type' => 'credit',
                            'transaction_detail' => 'welcome_bonus',
                            'transaction_number' => $transaction_number,
                            'remark' => 'Welcome Bonus on Registration',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);

                        $student->update([
                            'wallet_amount' => $welcomeBonus->amount,
                        ]);

                        $welcomeBonusApplied = true;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | FINAL EMAIL LOGIN
                |--------------------------------------------------------------------------
                */
                $session = Str::random(40);
                $agent = new Agent();
                $currentUserInfo = GeoIP::getLocation($request->ip());

                $student->update([
                    'otp' => null,
                    'email_verified' => 'yes',
                    'session_identifier' => $session,
                    'device_type' => $agent->platform(),
                    'device_name' => $agent->device(),
                    'location' => $currentUserInfo->country . ',' . $currentUserInfo->state_name . ',' . $currentUserInfo->city,
                    'ip' => $request->ip(),
                    'loggedin_at' => now(),
                ]);

                Session::put('session_identifier', $session);

                return response()->json([
                    'success' => true,
                    'is_new_user' => $isNewUser,
                    'welcome_bonus_applied' => $welcomeBonusApplied,
                    'message' => 'Student Login Successfully!',
                    'token' => $student->createToken('auth_token')->plainTextToken,
                    'token_type' => 'Bearer',
                ]);
            }


        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function StudentUpdateProfile(Request $request)
    {
        $student = auth()->user();

        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'email' => 'required|email|unique:students,email,' . $student->id,
            'mobile' => 'required|digits:10|unique:students,contact,' . $student->id,
            'referral_code' => 'nullable|string|exists:students,referral_code',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $student) {

                /*----------------------------------------------------
                | BASIC PROFILE UPDATE
                ----------------------------------------------------*/
                $student->update([
                    'name' => $request->first_name . " " . $request->last_name,
                    'email' => $request->email ?? $student->email,
                    'contact' => $request->mobile ?? $student->contact,
                ]);

                /*----------------------------------------------------
                | REFERRAL CODE (ONLY ONCE)
                ----------------------------------------------------*/
                if (
                    $request->filled('referral_code') &&
                    empty($student->referred_by)
                ) {
                    $referredBy = Student::where('referral_code', $request->referral_code)->first();

                    if (!$referredBy) {
                        throw new \Exception('Invalid referral code');
                    }

                    if ($referredBy->id === $student->id) {
                        throw new \Exception('You cannot use your own referral code');
                    }

                    $referralMaster = ReferralMaster::where('status', 'active')->firstOrFail();

                    $student->update([
                        'referred_by' => $referredBy->referral_code,
                        'sender_amount' => $referralMaster->sender_amount,
                        'sender_first_order_required' => $referralMaster->sender_first_order_required,
                        'receiver_amount' => $referralMaster->receiver_amount,
                        'receiver_first_order_required' => $referralMaster->receiver_first_order_required,
                    ]);

                    /*----------------------------------------------
                    | SENDER WALLET CREDIT
                    ----------------------------------------------*/
                    if (
                        $referralMaster->sender_first_order_required === 'no' &&
                        $student->sender_amount_status !== 'success'
                    ) {
                        $txn = 'ONL-' . random_int(100000, 999999);

                        StudentWalletHistory::create([
                            'student_id' => $referredBy->id,
                            'amount' => $referralMaster->sender_amount,
                            'wallet_amount_before_transaction' => $referredBy->wallet_amount,
                            'wallet_amount_after_transaction' =>
                                $referredBy->wallet_amount + $referralMaster->sender_amount,
                            'transaction_number' => $txn,
                            'remark' => 'Referral reward (sender)',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);

                        $referredBy->increment('wallet_amount', $referralMaster->sender_amount);

                        $student->update([
                            'sender_amount_status' => 'success',
                        ]);
                    }

                    /*----------------------------------------------
                    | RECEIVER WALLET CREDIT
                    ----------------------------------------------*/
                    if (
                        $referralMaster->receiver_first_order_required === 'no' &&
                        $student->receiver_amount_status !== 'success'
                    ) {
                        $txn = 'ONL-' . random_int(100000, 999999);

                        StudentWalletHistory::create([
                            'student_id' => $student->id,
                            'amount' => $referralMaster->receiver_amount,
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' =>
                                $student->wallet_amount + $referralMaster->receiver_amount,
                            'transaction_number' => $txn,
                            'remark' => 'Referral reward (receiver)',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);

                        $student->increment('wallet_amount', $referralMaster->receiver_amount);

                        $student->update([
                            'receiver_amount_status' => 'success',
                        ]);
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
            ]);

        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage(),
            ], 400);
        }
    }

    public function updateAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'country' => 'required|integer',
            'state' => 'required|integer',
            'city' => 'required|integer',
            'address' => 'required',
            'pincode' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();

        $user->update([
            'country_id' => $request->country,
            'state_id' => $request->state,
            'city_id' => $request->city,
            'address' => $request->address,
            'pincode' => $request->pincode,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Address updated successfully',
            'data' => $user
        ]);
    }
   
    public function profile(Request $request)
    {
        $user = Auth::user();
        $data = Student::findOrFail($user->id);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => new StudentResource($user),
        ],200);
    }
    
    
     public function submitquiz(Request $request){
         $validator = Validator::make($request->all(), [
                'quiz_id' => 'required|exists:manage_quiz,id',
                'total_time_taken'=>'required',
                'option_selected.*'=>'nullable|in:A,B,C,D,E'
            ]);
            if($validator->fails()){
                 return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
            } 
       $quiz = ManageQuiz::where('id',$request->quiz_id)->first();
       $max_mark = 100;
       $pass_mark = 30;
        $studentquiz = StudentQuiz::create([
            'student_id'=>Auth::user()->id,
            'title'=>$quiz->title,
            'description'=>$quiz->description,
            'slug'=>$quiz->slug,
            'total_time_taken'=>$request->total_time_taken,
            'max_mark'=>$max_mark,
            'pass_mark'=>$pass_mark,
            ]);
        $correct = 0;
        $incorrect = 0;
        
        $notattempted = 0;
        foreach($quiz->questions as $key=>$quizq){
            if(!isset($request->option_selected[$key]) || $request->option_selected[$key] == ""){
                $notattempted += 1;
            }else if(ucfirst($quizq->answer) == ucfirst($request->option_selected[$key])){
                $correct += 1;
            }else{
                $incorrect += 1;
            }
            StudentQuizQuestion::create([
                'quiz_id'=>$studentquiz->id,
                'question'=>$quizq->question,
                'option_a'=>$quizq->option_a,
                'option_b'=>$quizq->option_b,
                'option_c'=>$quizq->option_c,
                'option_d'=>$quizq->option_d,
                'option_e'=>$quizq->option_e,
                'answer'=>$quizq->answer,
                'solution'=>$quizq->solution,
                'student_answer'=> $request->option_selected[$key] ?? "",
                ]);
            
        }
        $percentage_correct = ($correct/count($quiz->questions))*100;
        $percentage_incorrect = ($incorrect/count($quiz->questions))*100;
        $percentage_not_attempted = ($notattempted/count($quiz->questions))*100;
        $markobtained = $max_mark * $percentage_correct/100;
        $status = $markobtained >= $pass_mark  ? "pass":"fail";
        $studentquiz->update([
            'correct_question_count'=>$correct,
            'incorrect_question_count'=>$incorrect,
            'not_attempted_question_count'=>$notattempted,
            'percentage_correct'=>$percentage_correct,
            'percentage_incorrect'=>$percentage_incorrect,
            'percentage_not_attempted'=>$percentage_not_attempted,
            'mark_obtained'=>$markobtained,
            
            'time_in_minutes'=>3000,
            'no_of_attempt'=>1,
            'total_attempted'=>1,
            'status'=>$status,
            ]);
            $msg = "";
            if($percentage_correct == 100){
                $msg = "Congratulations! your answer is correct!";
            }else if($percentage_correct == 0){
                $msg = "Oops! you have given the Wrong Answer, try next time!";
            }else{
                $msg = "Here is your performance!";
            }
            
            $quiz->update([
                'total_appeared_student'=>$quiz->total_appeared_student+1
                ]);  
                
                
                
                $quiz_questions_count = StudentQuizQuestion::where('quiz_id', $studentquiz->id)->count();
            
            
                $student_test = StudentQuiz::select(
            'student_quizs.*',
            DB::raw('(mark_obtained / max_mark * 100) as percentage')
                )
                ->where('id', $studentquiz->id)
                ->where('student_id', Auth::user()->id)
                ->first(); // returns a single model, not a collection
            
            if ($student_test) {
                // Compute time in minutes
                $student_test->time_in_mins = round($student_test->total_time_taken / 60, 2);
            
                // Example placeholders â€” normally you'd calculate rank among all students
                $prevPercentage = null;
                $prevTime = null;
                $currentRank = 0;
                $actualPosition = 1; // start from 1
            
                $positions = [
                    1 => 'Champion',
                    2 => 'Runner Up',
                    3 => '2nd Runner Up',
                ];
            
                // Rank logic (note: this makes sense only inside a loop)
                if ($student_test->percentage == $prevPercentage && $student_test->total_time_taken == $prevTime) {
                    $student_test->rank = $currentRank;
                } else {
                    $currentRank = $actualPosition;
                    $student_test->rank = $currentRank;
                }
            
                // Add position title for top 3
                $student_test->position = $positions[$student_test->rank] ?? null;
            
                // Remember current values (only useful if looping)
                $prevPercentage = $student_test->percentage;
                $prevTime = $student_test->total_time_taken;
                
                $student_test->total_question = $quiz_questions_count;
                $student_test->user_answer_count = $quiz_questions_count - $student_test->not_attempted_question_count;
            }
                    
                
                
            return response()->json([
                'success' => true,
                'message' => $msg,
                // 'redirect' => url('manage-quiz-detail/'.encrypt($studentquiz->id)),
                'data'=>[
                    'student_quiz_id'=>$studentquiz->id,
                    'percentage_correct'=>$percentage_correct,
                    'percentage_incorrect'=>$percentage_incorrect,
                    'percentage_not_attempted'=>$percentage_not_attempted
                    ],
                    'result' => $student_test,
            ]);
        
    }
    public function studentQuizResult($student_quiz_id)
    {
        try{
            
            $student = Student::findOrFail(Auth::user()->id);
            
            $quiz_questions_count = StudentQuizQuestion::where('quiz_id',$student_quiz_id)->count();
            
            
       $student_test = StudentQuiz::select(
        'student_quizs.*',
        DB::raw('(mark_obtained / max_mark * 100) as percentage')
            )
            ->where('id', $student_quiz_id)
            ->where('student_id', $student->id)
            ->first(); // returns a single model, not a collection
        
        if ($student_test) {
            // Compute time in minutes
            $student_test->time_in_mins = round($student_test->total_time_taken / 60, 2);
        
            // Example placeholders â€” normally you'd calculate rank among all students
            $prevPercentage = null;
            $prevTime = null;
            $currentRank = 0;
            $actualPosition = 1; // start from 1
        
            $positions = [
                1 => 'Champion',
                2 => 'Runner Up',
                3 => '2nd Runner Up',
            ];
        
            // Rank logic (note: this makes sense only inside a loop)
            if ($student_test->percentage == $prevPercentage && $student_test->total_time_taken == $prevTime) {
                $student_test->rank = $currentRank;
            } else {
                $currentRank = $actualPosition;
                $student_test->rank = $currentRank;
            }
        
            // Add position title for top 3
            $student_test->position = $positions[$student_test->rank] ?? null;
        
            // Remember current values (only useful if looping)
            $prevPercentage = $student_test->percentage;
            $prevTime = $student_test->total_time_taken;
            
            $student_test->total_question = $quiz_questions_count;
            $student_test->user_answer_count = $quiz_questions_count - $student_test->not_attempted_question_count;
        }
        
            
            
            $quiz_questions = StudentQuizQuestion::where('quiz_id',$student_quiz_id)->get();
            if(!$student_test){
                return response()->json([
                'success' => false,
                'message' => 'Not Found',
            ]);
            }
             return response()->json([
                'success' => true,
                'result' => $student_test,
                'data' => $quiz_questions,
               
            ]);
        } catch (\Exception $ex) {
             return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        }
    }
    public function updateprofile(Request $request)
    {
        $validator=Validator::make($request->all(),[
            'name'=>'required|max:255',
            "email"=>["required",Rule::unique('students','email')->ignore(Auth::user()->id),"email"],
            "mobile_number"=>["required",Rule::unique('students','contact')->ignore(Auth::user()->id),"digits:10"],
            'gender'=>'required',
            'dob'=>'required|date',
            'country'=>'required|integer',
            'state'=>'required|integer',
            'city'=>'required|integer',
            'address'=>'required',
            'pincode'=>'required|digits:6',
            'image'=>'nullable|image',
        ]);
        if ($validator->passes()) {
            try {
                $data=array(
                    'name'=>$request->name,
                    'email'=>$request->email,
                    'contact'=>$request->mobile_number,
                    'gender'=>$request->gender,
                    'dob'=>$request->dob,
                    'country_id'=>$request->country,
                    'state_id'=>$request->state,
                    'city_id'=>$request->city,
                    'address'=>$request->address,
                    'pincode'=>$request->pincode,
                );
                if ($request->hasFile('image')) {
                    $profile=$request->image->store('students');
                    
                    $data['image']=$profile;
                    Storage::delete(Auth::user()->image);
                }
                Student::where('id',Auth::user()->id)->update($data);
                return response()->json([
                    'success' => true,
                    'message' => "Updated Successfuly!"
                ],200);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
            }
        } else {
             return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
    }
     public function updatemobilenumber(Request $request)
    {
        $validator=Validator::make($request->all(),[
            "mobile_number"=>["required",Rule::unique('students','contact')->ignore(Auth::user()->id),"digits:10"],
            "otp"=>["required"],
        ]);
        if ($validator->passes()) {
            try {
                
                $student = Student::where('id',Auth::user()->id)->where('otp',$request->otp)->first();
                    if(!$student){
                     return response()->json([
                            'success' => false,
                            'code' => 422,
                            'message' => 'Invalid Otp',
                        ],400);
                    }
               $student->update(['contact'=>$request->mobile_number,'otp'=>NULL,'mobile_verified'=>'yes']);
                return response()->json([
                    'success' => true,
                    'message' => "Updated Successfuly!"
                ],200);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
            }
        } else {
             return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
    }
     public function updateemail(Request $request)
    {
        $validator=Validator::make($request->all(),[
            "email"=>["required",Rule::unique('students','email')->ignore(Auth::user()->id),"email"],
            "otp"=>["required"],
        ]);
        if ($validator->passes()) {
            try {
                
                $student = Student::where('id',Auth::user()->id)->where('otp',$request->otp)->first();
                    if(!$student){
                     return response()->json([
                            'success' => false,
                            'code' => 422,
                            'message' => 'Invalid Otp',
                        ],400);
                    }
               $student->update(['email'=>$request->email,'otp'=>NULL,'email_verified'=>'yes']);
                return response()->json([
                    'success' => true,
                    'message' => "Updated Successfuly!"
                ],200);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
            }
        } else {
             return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
    }
    public function sendotpchangemobileNumber(Request $request)
    {
        $validator=Validator::make($request->all(),[
            "mobile_number"=>["required",Rule::unique('students','contact')->ignore(Auth::user()->id),"digits:10"],
        ]);
        if ($validator->passes()) {
            try {
                $otp = rand(100000,999999);
                $student = Student::find(Auth::user()->id);
                     $student->update(['otp'=>$otp]);
                     $mobile_number = $request->mobile_number;
                    $message="$otp is the One Time Password(OTP) to verify your MOB number at Web Mingo, This OTP is Usable only once and is valid for 10 min,PLS DO NOT SHARE THE OTP WITH ANYONE";
                $dlt_id = '1307161465983326774';
                $data =[
                    'mobile_number'=>$mobile_number,
                    'message'=>$message,
                    'dlt_id'=>$dlt_id,
                    ];
                    SendOtp::dispatch($data);
                return response()->json([
                    'success' => true,
                    'message' => "Otp Send Successfuly!"
                ],200);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
            }
        } else {
             return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
    }
    public function sendotpchangeEmail(Request $request)
    {
        $validator=Validator::make($request->all(),[
            "email"=>["required",Rule::unique('students','email')->ignore(Auth::user()->id),"email"]
        ]);
        if ($validator->passes()) {
            try {
                $otp = rand(100000,999999);
                $student = Student::find(Auth::user()->id);
                     $student->update(['otp'=>$otp]);
                    $data =[
                    'subject'=>'Otp for Login',
                    'view'=>'emails.otp-login',
                    'otp'=>$otp,
                    'email_recepient'=>$request->email,
                    ];
                    //  return response()->json([
                    //     'success' => true,
                    //     'otp' => $otp,
                    //     'message' => 'Otp Successfully Send on Your Email!',
                    // ]);
                    SendMailCommon::dispatch($data);
                return response()->json([
                    'success' => true,
                    'message' => "Otp Send Successfuly!"
                ],200);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
            }
        } else {
             return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
    }
     public function updatepassword(Request $request)
    {
        $validator=Validator::make($request->all(),[
            // "current_password"=>"required",
            "new_password"=>"required|same:confirm_password|min:8|max:20|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]+$/",
            "confirm_password"=>"required",
        ],[
             'new_password.regex'=>'Password must be 8 characters and include at least one uppercase letter, one lowercase letter,one special character and one digit'
             ]);
        if ($validator->passes()) {
            try {
                // if($request->current_password == $request->new_password){
                //      return response()->json([
                //         'success' => false,
                //         'message' => "old password and new password not be same!",
                //     ],400);
                // }
                $student=Student::findOrFail(Auth::user()->id);
                // if (Hash::check($request->current_password,$student->password)) {
                    $data=array(
                        'password' => Hash::make($request->new_password)
                    );
                    Student::where('id',Auth::user()->id)->update($data);
                    return response()->json([
                        'success' => true,
                        'message' => "Updated Successfully!",
                    ],200);
                // } else {
                //     return response()->json([
                //         'success' => false,
                //         'message' => "password not match!",
                //     ],400);
                // }
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => "validation error",
                'error'=>$validator->errors(),
            ],422);
        }
    }   
    public function logout()
    {
        $student = Student::findOrFail(Auth::user()->id);
            $student->update([
                'session_identifier'=>NULL,
                ]); 
        Auth::guard('student')->logout(); 
         return response()->json([
            'success' => true,
            'message' => "Logged Out Successfully!",
        ],200);
    }
    
    public function addtocartauth(Request $request){
        $validator=Validator::make($request->all(),[
           // 'test_series_id'=>'required|exists:test_series,id',
            'type'=>'required',
            'is_pdf_purchase'=>'required',
        ]);
        if($validator->fails()){
           return response()->json([
                'success' => false,
                'message' => "validation error",
                'error'=>$validator->errors(),
            ],422); 
        }
        
        $student=Student::findOrFail(Auth::user()->id);
       $freeAttemptExists = StudentTestAttempt::where('student_id', $student->id)
        ->where('test_id', $request->test_series_id)
        ->where('purchase_type', 'free_test')
        ->where('is_free_limit_use', 1)
        ->exists();
                        
                    $is_pdf_purchase = "no";
                    $pdf_cost = 0;
                    if(isset($request->is_pdf_purchase) && $request->is_pdf_purchase !="" && $request->is_pdf_purchase == "yes")
                    {
                        $is_pdf_purchase = "yes";
                    }
                    
                    
                     if($request->type == 'package') {
                    $test_package = Testpackage::where('id',$request->test_series_id)->where('status','active')->firstOrFail();
                    StudentCart::create([
                        'student_id' => $student->id,
                        'type' => $request->type,
                        'name' => $test_package->name,
                        'image' => $test_package->image,
                        'description' => $test_package->feature,
                        'validity' => $test_package->validity,
                        'testpackage_id' => $test_package->id,
                        'test_series_id' => Null,
                        'test_id' => Null,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                        'university_id' => $test_package->university_id,
                        'course_id' => $test_package->course_id,
                        'semester_id' => $test_package->semester_id,
                        'board_id' => $test_package->board_id,
                        'grade_id' => $test_package->grade_id,
                        'exam_category_id' => Null,
                        'cost' => $test_package->cost,
                        'discount' => $test_package->discount,
                        'cost_after_discount' => $test_package->cost_after_discount,
                        'data_details' => $test_package->data_details,
                        'is_pdf_purchase' => $is_pdf_purchase,
                        'pdf_cost' => $pdf_cost,
                    ]);
                }
                if($request->type == 'series') {
                    $test_series = TestSeries::where('id',$request->test_series_id)
    ->where('status','active')
    ->where('is_current_version',1)
    ->firstOrFail();
                    StudentCart::create([
                        'student_id' => $student->id,
                        'type' => $request->type,
                        'name' => $test_series->name,
                        'image' => $test_series->image,
                        'description' => $test_series->description,
                        'validity' => $test_series->validity,
                        'testpackage_id' => Null,
                        'test_series_id' => $test_series->id,
                        'test_id' => Null,
                        'university_id' => Null,
                        'course_id' => Null,
                        'semester_id' => Null,
                        'board_id' => Null,
                        'grade_id' => Null,
                        'competitive_commission_id' => $test_series->competitive_commission_id,
                        'exam_category_id' => $test_series->exam_category_id,
                        // 'test_series_category_id' => $test_series->test_series_category_id,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                        'cost' => $test_series->cost,
                        'discount' => $test_series->discount,
                        'cost_after_discount' => $test_series->cost_after_discount,
                        'data_details' => $test_series->data_details,
                         'is_pdf_purchase' => $is_pdf_purchase,
                        'pdf_cost' => $pdf_cost,
                    ]);
                }
                if($request->type == 'single_paper') {
                    $test = Test::where('id',$request->test_series_id)
    ->where('status','active')
    ->where('is_current_version',1)
    ->firstOrFail();

                    if($is_pdf_purchase == "yes" && $test->generate_pdf == "yes")
                    {
                        $pdf_cost = $test->pdf_cost;
                    }
                    if($freeAttemptExists && $test->testmode == "free") {
                        if($is_pdf_purchase == "yes" && $test->generate_pdf == "yes")
                        {
                            $pdf_cost = $test->pdf_cost_after_free_limit;
                        }
                        
                        $cost = $test->cost_after_free_limit;
                        $discount = $test->cost_discount_after_free_limit;
                        $cost_after_discount = $test->cost_after_free_limit_discount;
                    }
                    else
                    {
                        $cost = $test->cost;
                        $discount = $test->discount;
                        $cost_after_discount = $test->cost_after_discount;
                    }
                    
                    
                    StudentCart::create([
                        'student_id' => $student->id,
                        'type' => $request->type,
                        'name' => $test->name,
                        'image' => $test->image,
                        'description' => Null,
                        'validity' => 30,
                        'testpackage_id' => Null,
                        'test_series_id' => Null,
                        'test_id' => $test->id,
                        'university_id' => $test->university_id,
                        'course_id' => $test->course_id,
                        'semester_id' => $test->semester_id,
                        'board_id' => $test->board_id,
                        'grade_id' => $test->grade_id,
                        'competitive_commission_id' => $test->competitive_commission_id,
                        'exam_category_id' => $test->exam_category_id,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                        'cost' => $cost,
                        'discount' => $discount,
                        'cost_after_discount' => $cost_after_discount + $pdf_cost,
                        'data_details' => Null,
                        'is_pdf_purchase' => $is_pdf_purchase,
                        'pdf_cost' => $pdf_cost,
                    ]);
                }
                if($request->type == 'prev_single_paper') {
                   $test = Test::where('id',$request->test_series_id)
    ->where('paper_type','previous_year')
    ->where('status','active')
    ->where('disabled','no')
    ->where('is_current_version',1)
    ->firstOrFail();
                     if($is_pdf_purchase == "yes" && $test->generate_pdf == "yes")
                    {
                        $pdf_cost = $test->pdf_cost;
                    }
                    if($freeAttemptExists && $test->testmode == "free") {
                        if($is_pdf_purchase == "yes" && $test->generate_pdf == "yes")
                        {
                            $pdf_cost = $test->pdf_cost_after_free_limit;
                        }
                        
                        $cost = $test->cost_after_free_limit;
                        $discount = $test->cost_discount_after_free_limit;
                        $cost_after_discount = $test->cost_after_free_limit_discount;
                    }
                    else
                    {
                        $cost = $test->cost;
                        $discount = $test->discount;
                        $cost_after_discount = $test->cost_after_discount;
                    }
                    
                    StudentCart::create([
                        'student_id' => $student->id,
                        'type' => $request->type,
                        'name' => $test->name,
                        'image' => $test->image,
                        'description' => Null,
                        'validity' => 30,
                        'testpackage_id' => Null,
                        'test_series_id' => Null,
                        'test_id' => $test->id,
                        'university_id' => $test->university_id,
                        'course_id' => $test->course_id,
                        'semester_id' => $test->semester_id,
                        'board_id' => $test->board_id,
                        'grade_id' => $test->grade_id,
                        'competitive_commission_id' => $test->competitive_commission_id,
                        'exam_category_id' => $test->exam_category_id,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                        'cost' => $cost,
                        'discount' => $discount,
                        'cost_after_discount' => $cost_after_discount + $pdf_cost,
                        'previous_year' => $test->previous_year,
                        'data_details' => Null,
                        'is_pdf_purchase' => $is_pdf_purchase,
                        'pdf_cost' => $pdf_cost,
                    ]);
                }
                if($request->type == 'prev_single_paper_pdf') {
                    $test = Test::where('id',$request->test_series_id)
    ->where('paper_type','previous_year')
    ->where('status','active')
    ->where('disabled','no')
    ->where('is_current_version',1)
    ->firstOrFail();

                     if($is_pdf_purchase == "yes" && $test->generate_pdf == "yes")
                    {
                        $pdf_cost = $test->pdf_cost;
                    }
                    if($freeAttemptExists && $test->testmode == "free") {
                        if($is_pdf_purchase == "yes" && $test->generate_pdf == "yes")
                        {
                            $pdf_cost = $test->pdf_cost_after_free_limit;
                        }
                        
                        $cost = $test->cost_after_free_limit;
                        $discount = $test->cost_discount_after_free_limit;
                        $cost_after_discount = $test->cost_after_free_limit_discount;
                    }
                    else
                    {
                        $cost = $test->cost;
                        $discount = $test->discount;
                        $cost_after_discount = $test->cost_after_discount;
                    }
                    StudentCart::create([
                        'student_id' => $student->id,
                        'type' => $request->type,
                        'name' => $test->name,
                        'image' => $test->image,
                        'description' => Null,
                        'validity' => 30,
                        'testpackage_id' => Null,
                        'test_series_id' => Null,
                        'test_id' => $test->id,
                        'university_id' => $test->university_id,
                        'course_id' => $test->course_id,
                        'semester_id' => $test->semester_id,
                        'board_id' => $test->board_id,
                        'grade_id' => $test->grade_id,
                        'exam_category_id' => $test->exam_category_id,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                       'cost' => $cost,
                        'discount' => $discount,
                        'cost_after_discount' => $cost_after_discount + $pdf_cost,
                        'previous_year' => $test->previous_year,
                        'data_details' => Null,
                        'is_pdf_purchase' => $is_pdf_purchase,
                        'pdf_cost' => $pdf_cost,
                        
                    ]);
                }
                 if($request->type == 'prev_series'){
                    $test = PreviousYearTestSeries::where('id',$request->test_series_id)->where('status','active')->where('disabled','no')->firstOrFail();
                    StudentCart::create([
                       'student_id' => $student->id,
                        'type' => $request->type,
                        'name' => $test->name,
                        'image' => $test->image,
                        'description' => Null,
                        'validity' => 30,
                        'testpackage_id' => Null,
                        'test_series_id' => Null,
                        'test_id' => $test->id,
                        'university_id' => $test->university_id,
                        'course_id' => $test->course_id,
                        'semester_id' => $test->semester_id,
                        'board_id' => $test->board_id,
                        'grade_id' => $test->grade_id,
                        'competitive_commission_id' => $test->competitive_commission_id,
                        'exam_category_id' => $test->exam_category_id,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                        'cost' => $test->cost,
                        'discount' => $test->discount,
                        'cost_after_discount' => $test->cost_after_discount,
                      //  'previous_year' => $test->previous_year,
                        'data_details' => Null,
                        'is_pdf_purchase' => $is_pdf_purchase,
                        'pdf_cost' => $pdf_cost,
                    ]);
                }
                    //  $test_series = TestSeries::where('id',$request->test_series_id)->where('status','active')->firstOrFail();
                    //  $checkexists = StudentCart::where('student_id',$student->id)->where('test_series_id',$request->test_series_id)->exists();
                    //  if($checkexists){
                    //      return response()->json([
                    //     'success' => false,
                    //     'message' => "Already in cart exists!",
                    // ],400); 
                    //  }
                    // StudentCart::create([
                    //     'student_id' => $student->id,
                    //     'type' => 'series',
                    //     'name' => $test_series->name,
                    //     'image' => $test_series->image,
                    //     'description' => $test_series->description,
                    //     'validity' => $test_series->validity,
                    //     'testpackage_id' => Null,
                    //     'test_series_id' => $test_series->id,
                    //     'test_id' => Null,
                    //     'university_id' => Null,
                    //     'course_id' => Null,
                    //     'semester_id' => Null,
                    //     'board_id' => Null,
                    //     'grade_id' => Null,
                    //     'competitive_commission_id' => $test_series->competitive_commission_id,
                    //     'exam_category_id' => $test_series->exam_category_id,
                    //     'test_series_category_id' => $test_series->test_series_category_id,
                    //     'previous_year_test_package_id' => Null,
                    //     'previous_year_test_series_id' => Null,
                    //     'cost' => $test_series->cost,
                    //     'discount' => $test_series->discount,
                    //     'cost_after_discount' => $test_series->cost_after_discount,
                    //     'data_details' => $test_series->data_details,
                    // ]);  
                     return response()->json([
                        'success' => true,
                        'message' => "Add to cart Successfully!",
                    ],201);
    }
    
    public function removeFromCartauth($id)
    {
        try {
            if(Auth::user()) {
                $student = Student::findOrFail(Auth::user()->id);
                $student_cart = StudentCart::where('student_id',$student->id)->whereIn('id',explode(",",$id))->delete();
               // $student_cart->delete();
            }
             return response()->json([
            'success' => true,
            'message' => "Removed From cart",
        ],200);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
        }
    }
    
    public function getCartauth()
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $gstArr = [];
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $admin = User::where('id',2)->firstOrFail();
            if(Auth::user()) {
                $student = Student::findOrFail(Auth::user()->id);
                $student_cart = StudentCart::where('student_id',$student->id)->get();
                $total_price = StudentCart::where('student_id',$student->id)->sum('cost_after_discount');
                $total_mrp = StudentCart::where('student_id',$student->id)->sum('cost');
                $total_pdf_price = StudentCart::where('student_id',$student->id)->sum('pdf_cost');
                $mrp = $total_mrp;
                $prediscountAmount = $total_mrp - ($total_price -$total_pdf_price);
                
                $prediscount =  StudentCart::where('student_id',$student->id)->sum('discount');
                
                
                if($student->state_id == $admin->state_id) {
                    $igst_percentage = $gst_setting->igst ?? 0;
                    $cgst_percentage = $gst_setting->cgst  ?? 0;
                    $sgst_percentage = $gst_setting->sgst  ?? 0;
                    $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                    $sgst_amount = $total_price * ($sgst_percentage/100);
                    $cgst_amount = $total_price * ($cgst_percentage/100);
                    $igst_amount = $total_price * ($igst_percentage/100);
                    $total_gst_amount = $sgst_amount + $cgst_amount;
                    $final_amount = $total_price + $total_gst_amount;
                    $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
                } else {
                    $igst_percentage = $gst_setting->igst  ?? 0;
                    $cgst_percentage = $gst_setting->cgst  ?? 0;
                    $sgst_percentage = $gst_setting->sgst  ?? 0;
                    $total_gst_percentage = $igst_percentage;
                    $sgst_amount = $total_price * ($sgst_percentage/100);
                    $cgst_amount = $total_price * ($cgst_percentage/100);
                    $igst_amount = $total_price * ($igst_percentage/100);
                    $total_gst_amount = $igst_amount;
                    $final_amount = $total_price + $total_gst_amount;
                    $gst_type =isset($gst_setting) ? 'IGST' : null;
                }
        
                $gstArr = [
                    'gst_type' => $gst_type,
                    'gst_percentage' => $total_gst_percentage,
                    'cgst_percentage' => $cgst_percentage,
                    'sgst_percentage' => $sgst_percentage,
                    'igst_percentage' => $igst_percentage,
                    'cgst_amount' => $cgst_amount,
                    'sgst_amount' => $sgst_amount,
                    'igst_amount' => $igst_amount,
                    'total_gst_amount' => $total_gst_amount,
                    'mrp' => $mrp,
                    'pre_discount' => $prediscount,
                    
                    'subtotal' => $total_price,
                    'final_amount' => $final_amount,
                    'pre_discount_amount' => $prediscountAmount,
                ];
            }
             return response()->json([
                'success' => true,
                'data' => StudentCartResource::collection($student_cart),
                'total_price' => $total_price,
                'get_details' =>$gstArr,
                'message' => "GET Successfully!",
            ],200);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
        }
    }
    
     public function addtowishlistauth(Request $request){
        $validator=Validator::make($request->all(),[
            'product_id'=>'required',
            'type'=>'required',
        ]);
        if($validator->fails()){
           return response()->json([
                'success' => false,
                'message' => "validation error",
                'error'=>$validator->errors(),
            ],422); 
        }
        
                    Wishlist::create([
                        'student_id' => Auth::user()->id,
                        'product_id' => $request->product_id,
                        'type' => $request->type,
                    ]);
               
                     return response()->json([
                        'success' => true,
                        'message' => "Add to wishlist Successfully!",
                    ],201);
    }
    public function removeFromwishlistauth(Request $request)
    {
         $validator=Validator::make($request->all(),[
            'item_id'=>'required|exists:wishlists,id',
        ]);
        if($validator->fails()){
           return response()->json([
                'success' => false,
                'message' => "validation error",
                'error'=>$validator->errors(),
            ],422); 
        }
        try {
                $student_cart = Wishlist::where('student_id',Auth::user()->id)->where('id',$request->item_id)->firstOrFail();
                $student_cart->delete();
             return response()->json([
            'success' => true,
            'message' => "Removed From wishlist",
        ],200);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
        }
    }
    public function getwishlistauth(Request $request)
    {
        $validator=Validator::make($request->all(),[
           // 'device_id'=>'required',
        ]);
        if($validator->fails()){
           return response()->json([
                'success' => false,
                'message' => "validation error",
                'error'=>$validator->errors(),
            ],422); 
        }
        try {
                $data = Wishlist::where('student_id',Auth::user()->id)->get();
             return response()->json([
            'success' => true,
            'data' => WishlistResource::collection($data),
            'message' => "GET Successfully",
        ],200);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'message' => "error",
                    'error'=>$ex->getMessage()
                ],400);
        }
    }
     
    public function applyCoupon(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'coupon_code' => 'required',
        ]);
        if($validator->passes()) {
            $student = Student::findOrFail(Auth::user()->id);
            $coupon = Coupon::where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();
            if($coupon) {
                $subtotal = 0;
                if ($coupon->exam_type == 'course_wise') {
                    $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('university_id',explode(',',$coupon->university_ids))->get()->SUM('cost_after_discount');
                    $subtotal = $student_package_cost;
                } elseif ($coupon->exam_type == 'category_wise') {
                    $examcategory = ExamCategory::whereIn('id',explode(',',$coupon->exam_category_ids))->get()->pluck('competitive_commission_id');
                    $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('competitive_commission_id',$examcategory)->get()->SUM('cost_after_discount');
                    $subtotal = $student_package_cost;
                } elseif($coupon->exam_type == 'board_wise') {
                    $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('board_id',explode(',',$coupon->board_ids))->get()->SUM('cost_after_discount');
                    $subtotal = $student_package_cost;
                } else {
                    return response()->json([
                        'success'=>false,
                        'code' => 422,
                        'errors'=>[
                            'coupon_code' => [
                                'Cannot Apply coupon',
                            ],
                        ],
                    ]);
                }
                // echo $subtotal;
                if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                    if($coupon->discount_type == 'percentage') {
                        $discount = $subtotal*($coupon->discount)/100;
                        if($coupon->max_discount > $discount) {
                            return response()->json([
                                'success' => true,
                                'coupon_discount' => $discount,
                            ]);
                        } else {
                            return response()->json([
                                'success' => true,
                                'coupon_discount' => $coupon->max_discount,
                            ]);
                        }
                    } else {
                        return response()->json([
                            'success' => true,
                            'coupon_discount' =>$coupon->discount,
                        ]);
                    }
                } else {
                    return response()->json([
                        'success'=>false,
                        'code' => 422,
                        'errors'=>[
                            'coupon_code' => [
                                'Subtotal Not applicable',
                            ],
                        ],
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
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ],422);
        }
    } 
    
    public function checkout(){
            $student = Student::findOrFail(Auth::user()->id);
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $student_carts->SUM('cost_after_discount');
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
         $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst  ?? 0;
                $sgst_percentage = $gst_setting->sgst  ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                $igst_percentage = $gst_setting->igst  ?? 0;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type =isset($gst_setting) ? 'IGST' : null;
            }
             return response()->json([
                 'success' => true,
                 'total_gst_percentage' => round($total_gst_percentage,2),
                'total_gst_amount' => round($total_gst_amount,2),
                'final_amount' => round($final_amount,2),
                'gst_type' => $gst_type,
                 'message' => "GET Successfully!",
        ],200);
    }
    public function encrypt($plainText,$key)
{
	$key = $this->hextobin(md5($key));
	$initVector = pack("C*", 0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0x09, 0x0a, 0x0b, 0x0c, 0x0d, 0x0e, 0x0f);
	$openMode = openssl_encrypt($plainText, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $initVector);
	$encryptedText = bin2hex($openMode);
	return $encryptedText;
}

public function decrypt($encryptedText,$key)
{
	$key = $this->hextobin(md5($key));
	$initVector = pack("C*", 0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0x09, 0x0a, 0x0b, 0x0c, 0x0d, 0x0e, 0x0f);
	$encryptedText = $this->hextobin($encryptedText);
	$decryptedText = openssl_decrypt($encryptedText, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $initVector);
	return $decryptedText;
}
public function hextobin($hexString) 
 { 
	$length = strlen($hexString); 
	$binString="";   
	$count=0; 
	while($count<$length) 
	{       
	    $subString =substr($hexString,$count,2);           
	    $packedString = pack("H*",$subString); 
	    if ($count==0)
	    {
			$binString=$packedString;
	    } 
	    
	    else 
	    {
			$binString.=$packedString;
	    } 
	    
	    $count+=2; 
	} 
        return $binString; 
  }  
  
  public function submitOrdersingle(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'test_series_id' => 'required',
            'type' => 'required|in:single_paper,series',
            'payment_method'=>'required',
            'online_payment_mode' => 'required_if:payment_method,online',
        ]);
        
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::user()->id);
                
                
                
                $student_carts = StudentCart::where('student_id',$student->id)->get();
                
                $coupon = Coupon::where('coupon_code',$request->coupon_code)
                ->whereIn('coupon_for', ['test_series','all'])
                ->where('number_of_use_remaining','>',0)
                ->where('status','active')
                ->whereDate('active_from','<=',now())
                ->whereDate('active_till','>=',now())
                ->first();
                
                $coupon_discount = 0;
                $coupon_code = $coupon->coupon_code ?? Null;
                 if($request->type == 'series') {
                     $pdfCost = 0;
                    $test_series = TestSeries::whereIn(
    'id',
    explode(",", $request->test_series_id)
)
->where('status','active')
->where('is_current_version',1)
->get();
                   $total_cost = $test_series->sum('cost');
                    $total_discount = $test_series->sum('discount');
                    $total_cost_after_discount = (float)$test_series->sum('cost_after_discount') + $pdfCost;
                    $total_cart_count = $test_series->count();
                }
               
                if($request->type == 'single_paper') {
                    $total_cost = 0;
                    $total_discount = 0;
                    $total_cost_after_discount = 0;
                    
                    $freeAttemptTestIds = StudentTestAttempt::where('student_id', $student->id)
                        ->whereIn('test_id', explode(",", $request->test_series_id))
                        ->where('purchase_type', 'free_test')
                        ->where('is_free_limit_use', 1)
                        ->pluck('test_id')
                        ->toArray();
                    
                   $tests = Test::whereIn('id', explode(",", $request->test_series_id))
    ->where('status','active')
    ->where('is_current_version',1)
    ->get();
                    
                    foreach ($tests as $test) {

                        $freeAttemptExistsForThisTest = in_array($test->id,$freeAttemptTestIds);
                    
                        $price = $test->getEffectivePrice($freeAttemptExistsForThisTest);
                    
                        $total_cost += $price['cost'];
                        $total_discount += $price['discount'];
                        $total_cost_after_discount += $price['cost_after_discount'];
                        
                    }
                    
                    $pdfCost = $student_carts->sum('pdf_cost') ?? 0;
                    //$total_cost = $test->sum('cost');
                    //$total_discount = $test->sum('discount');
                    //$total_cost_after_discount = (float)$test->sum('cost_after_discount') + $pdfCost;
                    $total_cost_after_discount = (float)$total_cost_after_discount + $pdfCost;
                    $total_cart_count = $tests->count();
                }
                
               if($coupon)
               {
                   if($total_cost_after_discount > $coupon->subtotal_range_begin && $total_cost_after_discount < $coupon->subtotal_range_end) {
                       if($coupon->discount_type == 'percentage') {
                            $discount = ($total_cost_after_discount*($coupon->discount)/100);
                            if($coupon->max_discount > $discount) {
                                $coupon_discount = $discount;
                            }
                            else
                            {
                                $coupon_discount = $coupon->max_discount;
                            }
                       }
                       else
                        {
                            $coupon_discount = $coupon->discount;
                        }
                    }
                    else
                   {
                       return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'coupon_code' => [
                                    'Subtotal Not applicable',
                                ],
                            ],
                        ]);
                   }
               }
               
               

                $order_cost_after_coupon_discount = $total_cost_after_discount - $coupon_discount;

                
                $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                $admin = User::where('id',2)->firstOrFail();
                while(true) {
                    $order_number='SPN-'.random_int(1000000, 9999999);
                    if (!Studentpackage::where('order_number',$order_number)->exists()) {
                        break;
                    }
                }
                $studentPackageData = array(
                    'student_id' => $student->id,
                    'order_number' => $order_number,
                    'total_items' => $total_cart_count,
                    'order_cost' => round($total_cost,2),
                    'order_discount' => round($total_discount/$total_cart_count,2),
                    'order_discount_amount' => round(max($total_cost - ($total_cost_after_discount - $pdfCost), 0),2),
                    'order_cost_after_discount' => round($total_cost_after_discount,2),
                    'pdf_cost' => $pdfCost,
                    'coupon_discount' => $coupon_discount,
                    'coupon_code'=> $coupon_code,
                    'order_cost_after_coupon_discount' => round($order_cost_after_coupon_discount,2),
                    'extra_discount' => 0,
                    'extra_discount_amount' => 0,
                    'order_cost_after_extra_discount' => round($order_cost_after_coupon_discount,2),
                    'gst_applicable' => 'yes',
                    'payment_method' => $request->payment_method,
                    'type' => $request->type,
                    'remark' => $request->remark,
                );
                if($student->state_id == $admin->state_id) {
                    $cgst_percentage = $gst_setting->cgst  ?? 0;
                    $sgst_percentage = $gst_setting->sgst  ?? 0;
                    $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                    $sgst_amount = $total_cost_after_discount * ($sgst_percentage/100);
                    $cgst_amount = $total_cost_after_discount * ($cgst_percentage/100);
                    $total_gst_amount = $sgst_amount + $cgst_amount;
                    $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                    $studentPackageData['gst_type'] =isset($gst_setting) ? 'CGST + SGST' : null;
                    $studentPackageData['igst_percentage'] = 0;
                    $studentPackageData['cgst_percentage'] = $cgst_percentage;
                    $studentPackageData['sgst_percentage'] = $sgst_percentage;
                    $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                    $studentPackageData['igst_amount'] = 0;
                    $studentPackageData['cgst_amount'] = round($cgst_amount,2);
                    $studentPackageData['sgst_amount'] = round($sgst_amount,2);
                    $studentPackageData['total_gst_amount'] = $total_gst_amount;
                    $studentPackageData['order_cost_after_gst'] = round($order_cost_after_gst,2);
                } else {
                    $igst_percentage = $gst_setting->igst  ?? 0;
                    $total_gst_percentage = $igst_percentage;
                    $igst_amount = $total_cost_after_discount * ($igst_percentage/100);
                    $total_gst_amount = $igst_amount;
                    $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                    $studentPackageData['gst_type'] =isset($gst_setting) ? 'IGST' : null;
                    $studentPackageData['igst_percentage'] = $igst_percentage;
                    $studentPackageData['cgst_percentage'] = 0;
                    $studentPackageData['sgst_percentage'] = 0;
                    $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                    $studentPackageData['igst_amount'] = round($igst_amount,2);
                    $studentPackageData['cgst_amount'] = 0;
                    $studentPackageData['sgst_amount'] = 0;
                    $studentPackageData['total_gst_amount'] = $total_gst_amount;
                    $studentPackageData['order_cost_after_gst'] = round($order_cost_after_gst,2);
                }

                if($request->payment_method == 'online') {
                    $studentPackageData['payment_status'] = 'failed';
                    $studentPackageData['order_status'] = 'pending';
                    $studentPackageData['payment_approved'] = 'no';
                    $studentPackageData['transaction_number'] = Null;
                    $studentPackageData['transaction_detail'] = Null;
                    $studentPackageData['order_activation_date'] = Null;
                    $studentPackageData['order_payment_date'] = Null;
                } elseif($request->payment_method == 'wallet') {
                    if($student->wallet_amount >= $order_cost_after_gst) {
                        while(true) {
                            $transaction_number='ONL-'.random_int(100000, 999999);
                            if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                break;
                            }
                        }
                        $data = array(
                            'student_id' => $student->id,
                            'amount' => $order_cost_after_gst,
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' => $student->wallet_amount - $order_cost_after_gst,
                            'transaction_type' => 'debit',
                            'payment_method' => $request->payment_method,
                            'transaction_number' => $transaction_number,
                            'transaction_detail' => '-',
                            'remark' => 'Purchase using Wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        );
                        StudentWalletHistory::create($data);
                        $student->update([
                            'wallet_amount' => $student->wallet_amount - $order_cost_after_gst,
                        ]);
                        $studentPackageData['payment_status'] = 'paid';
                        $studentPackageData['order_status'] = 'active';
                        $studentPackageData['payment_approved'] = 'yes';
                        $studentPackageData['transaction_number'] = generate_transaction_number('WALL');//Str::uuid();
                        $studentPackageData['pay_transaction_number'] = Str::uuid();
                        $studentPackageData['transaction_detail'] = Null;
                        $studentPackageData['order_activation_date'] = now();
                        $studentPackageData['order_payment_date'] = now();
                        
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'payment_method' => [
                                    'Not Enough Balance in wallet',
                                ],
                            ],
                        ]);
                    }
                } else {
                    DB::rollback();
                    return response()->json([
                        'success' => false,
                        'msgText' => 'Unknown payment method',
                    ]);
                }
                $studentpackage = Studentpackage::create($studentPackageData);
                if($request->type == 'series') {
                           $seriess = TestSeries::whereIn(
    'id',
    explode(",", $request->test_series_id)
)
->where('is_current_version',1)
->get();
                            foreach($seriess as $series){
                                $studentPackageDetailData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'test_series_id' => $series->id,
                                'testpackage_id' => Null,
                                'package_type' => $series->test_type,
                                'package_language' => $series->language,
                                'exam_type' => 'category_wise',
                                'university_id' => Null,
                                'course_id' => Null,
                                'semester_id' => Null,
                                'board_id' => Null,
                                'grade_id' => Null,
                                'competitive_commission_id' => $series->competitive_commission_id,
                                'exam_category_id' => $series->exam_category_id,
                                // 'test_series_category_id' => $series->test_series_category_id,
                                'package_name' => $series->name,
                                'package_description' => $series->description,
                                'package_cost' => $series->cost,
                                'package_discount' => $series->discount,
                                'package_discount_amount' => $series->cost - $series->cost_after_discount,
                                'package_cost_after_discount' => $series->cost_after_discount,
                                'total_number_of_tests' => $series->total_number_of_tests,
                                'number_of_attempt_allowed' => $series->number_of_attempt_allowed,
                                'reshuffle_allowed' => $series->reshuffle_allowed,
                                'package_validity' => $series->validity,
                                'data_details' => $series->data_details,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailData['package_activation_date'] = Null;
                                $studentPackageDetailData['package_expiry_date'] = Null;
                                $studentPackageDetailData['package_status'] = 'pending';
                            } else {
                                $studentPackageDetailData['package_activation_date'] = now()->toDateString();
                                $studentPackageDetailData['package_expiry_date'] = now()->addDay($series->validity)->toDateString();
                                $studentPackageDetailData['package_status'] = 'active';
                            }
                            $studentpackagedetail = Studentpackagedetail::create($studentPackageDetailData);
                            if(isset($series->test_series_details) && count($series->test_series_details) > 0) {
                                foreach($series->test_series_details as $test_series_detail) {
                                    $test = Test::findOrFail($test_series_detail->test_id);
                                    $checkCart = StudentCart::where('student_id',$student->id)->where('id', $test->id)->where('is_pdf_purchase', 'yes')->first();
                                    if($checkCart && !empty($checkCart) && $checkCart->pdf_cost > 0)
                                    {
                                        $pdf_cost = $checkCart->pdf_cost;
                                        $is_pdf = $checkCart->is_pdf_purchase;
                                    }
                                    else
                                    {
                                        $pdf_cost = 0;
                                        $is_pdf = "no";
                                    }
                                    
                                    $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                        'package_id' => $studentpackage->id,
                                        'student_id'    => $student->id,
                                        'purchase_type' => $request->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0; 
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                       $series->number_of_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $series->number_of_attempt_allowed;
                                    
                                    $attempt->save();
                                    
                                    
                                    
                                    $studentPackageDetailTestsData = array(
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => $studentpackagedetail->id,
                                        'test_language' => $test->language,
                                        'purchase_type' => $request->type,
                                        'paper_type' => $test->paper_type,
                                        'exam_type' => $test->exam_type,
                                        'year' => $test->year,
                                        'competitive_commission_id' => $test->competitive_commission_id,
                                        'exam_category_id' => $test->exam_category_id,
                                        'competitive_topic_ids' => $test->competitive_topic_ids,
                                        'board_id' => $test->board_id,
                                        'grade_id' => $test->grade_id,
                                        'university_id' => $test->university_id,
                                        'course_id' => $test->course_id,
                                        'semester_id' => $test->semester_id,
                                        'questioncategory' => $test->questioncategory,
                                        'subject_id' => $test->subject_id,
                                        'testpackage_id' => Null,
                                        'test_series_id' => $series->id,
                                        'test_id' => $test_series_detail->test_id,
                                        'name' => $test->name,
                                        'duration' => $test->duration,
                                        'test_level_id' => $test->test_level_id,
                                        'total_questions' => $test->total_questions,
                                        'total_marks' => $test->total_marks,
                                        'test_instruction_id' => $test->test_instruction_id,
                                        'result_date_time' => $test->resultdatetime,
                                        'test_solution_url' => $test->testsolutionurl,
                                        'test_result_system' => $test->test_result_system,
                                        'testmode' => $test->testmode,
                                        'cost' => $test->cost,
                                        'discount' => $test->discount,
                                        'cost_after_discount' => $test->cost_after_discount,
                                        'pdf_cost' => $pdf_cost,
                                        'pdf' => $is_pdf,
                                        'security_mode' => $test->securitymode,
                                        'question_shuffling' => $test->questionshuffling,
                                        're_attempt_allowed' => $series->number_of_attempt_allowed > 0  ? "yes" : "no",
                                        're_attempt_number' => $series->number_of_attempt_allowed ?? 0,
                                        'calculator_allowed' => $test->calculatorallowed,
                                        'equation_from_browser' => $test->equationfrombrowser,
                                        'has_negative_marks' => $test->has_negative_marks,
                                         'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",
                                        'number_of_questions_mcq' => $test->total_questions_mcq,
                                        'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                        'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                        'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                        'number_of_questions_mca' => $test->total_questions_mca,
                                        'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                        'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                        'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                        'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                        'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                        'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                        'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                        'number_of_questions_passage' => $test->total_questions_passage,
                                        'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                        'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                        'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                        'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                        'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                        'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                        'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                        'number_of_questions_true_false' => $test->total_questions_true_false,
                                        'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                        'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                        'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                        'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank,
                                        'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                        'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                        'section_details' => $test->section_details,
                                        'has_section' => $test->has_section,
                                        'purchasing_type' => 'package_wise',
                                        'is_previous' => $test_series_detail->is_previous,
                                        'test_validity' => 30,
                                        'image' => $test->image,
                                        'video' => $test->video,
                                    );
                                    if($request->payment_method == 'online') {
                                        $studentPackageDetailTestsData['test_activation_date'] = Null;
                                        $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                        $studentPackageDetailTestsData['test_status'] = 'pending';
                                    } else {
                                        $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                        $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                        $studentPackageDetailTestsData['test_status'] = 'active';
                                    }
                                    $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                                    
                                    $quetestDetails = TestDetail::where('test_id', $test->id)
                                    ->get()
                                    ->keyBy('question_id'); // map by question_id
                                    
                                    $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                                    $questions = Question::whereIn('id',$question_ids)->get();
                                    if(isset($questions) && count($questions)>0) {
                                        foreach($questions as $question) {
                                            
                                            $qtdetail = $quetestDetails[$question->id] ?? null;
                                            
                                          $d =  StudentPackageTestQuestion::create([
                                                'student_id' => $student->id,
                                                'studentpackage_id' => $studentpackage->id,
                                                'studentpackagedetail_id' => $studentpackagedetail->id,
                                                'student_package_test_id' => $student_package_test->id,
                                                'exam_type' => $question->exam_type,
                                                'competitive_commission_id' => $question->competitive_commission_id,
                                                'exam_category_id' => $question->exam_category_id,
                                                'competitive_topic_id' => $question->competitive_topic_id,
                                                'board_id' => $question->board_id,
                                                'grade_id' => $question->grade_id,
                                                'university_id' => $question->university_id,
                                                'course_id' => $question->course_id,
                                                'semester_id' => $question->semester_id,
                                                'subject_id' => $question->subject_id,
                                                'topic_id' => $question->topic_id,
                                                'test_level_id' => $question->test_level_id,
                                                'haveinstruction' => $question->has_instruction,
                                                'haveoptione' => $question->has_option_e,
                                                'havesolution' => $question->has_solution,
                                                'havepassage' => $question->havepassage ?? "no",
                                                'questiontype' => $question->question_type,
                                                'questionlanguage' => $question->language,
                                                'instruction' => $question->instruction,
                                                'question' => $question->question,
                                                'passagecode' => $question->passagecode,
                                                'column1option' => $question->column1option,
                                                'column2option' => $question->column2option,
                                                'answer' => $question->answer,
                                                'answera' => $question->answera,
                                                'answerb' => $question->answerb,
                                                'answerc' => $question->answerc,
                                                'answerd' => $question->answerd,
                                                'answere' => $question->answere,
                                                'optiona' => $question->option_a,
                                                'optionb' => $question->option_b,
                                                'optionc' => $question->option_c,
                                                'optiond' => $question->option_d,
                                                'optione' => $question->option_e,
                                                'solution' => $question->solution,
                                                'passagequestiontype' => $question->passage_question_type,
                                                'answer_format' => $question->answer_format,
                                                'has_year' => $question->has_year,
                                                'year' => $question->year,
                                                 "question_id"=>$question->id,
                                                  'positive_mark' => $qtdetail->positive_marks ?? null,
                                                    'negative_mark' => $qtdetail->negative_marks ?? 0,
                                            ]);
                                            if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                 "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            
                                        }
                                    }
                                }
                            }
                            }
                            
                        } elseif($request->type == 'single_paper') {
                            $tests = Test::whereIn('id', explode(",", $request->test_series_id))
    ->where('is_current_version',1)
    ->get();
                            foreach($tests as $test){
                                
                                $checkCart = StudentCart::where('student_id',$student->id)->where('id', $test->id)->where('is_pdf_purchase', 'yes')->first();
                                if($checkCart && !empty($checkCart) && $checkCart->pdf_cost > 0)
                                {
                                    $pdf_cost = $checkCart->pdf_cost;
                                    $is_pdf = $checkCart->is_pdf_purchase;
                                }
                                else
                                {
                                    $pdf_cost = 0;
                                    $is_pdf = "no";
                                }
                                
                                $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                        'student_id'    => $student->id,
                                         'package_id' => $studentpackage->id,
                                        'purchase_type' => $request->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0;
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                       $test->number_of_re_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $test->number_of_re_attempt_allowed;
                                    
                                    $attempt->save();
                                    
                                $freeAttemptExists = StudentTestAttempt::where('student_id', $student->id)
                                ->where('test_id', $test->id)
                                ->where('purchase_type', 'free_test')
                                ->where('is_free_limit_use', 1)
                                ->exists();
                                
                                if($freeAttemptExists && $test->testmode == "free") {
                                    $cost = $test->cost_after_free_limit;
                                    $discount = $test->cost_discount_after_free_limit;
                                    $cost_after_discount = $test->cost_after_free_limit_discount;
                                    $testmode = "paid";
                                }
                                else
                                {
                                    $cost = $test->cost;
                                    $discount = $test->discount;
                                    $cost_after_discount = $test->cost_after_discount;
                                    $testmode = $test->testmode;
                                }
                                
                                
                                $studentPackageDetailTestsData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'studentpackagedetail_id' => Null,
                                'test_language' => $test->language,
                                'purchase_type' => $request->type,
                                'paper_type' => $test->paper_type,
                                'exam_type' => $test->exam_type,
                                'year' => $test->year,
                                'competitive_commission_id' => $test->competitive_commission_id,
                                'exam_category_id' => $test->exam_category_id,
                                'competitive_topic_ids' => $test->competitive_topic_ids,
                                'board_id' => $test->board_id,
                                'grade_id' => $test->grade_id,
                                'university_id' => $test->university_id,
                                'course_id' => $test->course_id,
                                'semester_id' => $test->semester_id,
                                'questioncategory' => $test->questioncategory,
                                'subject_id' => $test->subject_id,
                                'testpackage_id' => Null,
                                'test_series_id' => Null,
                                'test_id' => $test->id,
                                'name' => $test->name,
                                'duration' => $test->duration,
                                'test_level_id' => $test->test_level_id,
                                'total_questions' => $test->total_questions,
                                'total_marks' => $test->total_marks,
                                'test_instruction_id' => $test->test_instruction_id,
                                'result_date_time' => $test->result_date_time,
                                'test_solution_url' => $test->test_solution_url,
                                'test_result_system' => $test->test_result_system,
                                'testmode' => $testmode,
                                'cost' => $cost,
                                'discount' => $discount,
                                'cost_after_discount' => $cost_after_discount,
                                'pdf_cost' => $pdf_cost,
                                'pdf' => $is_pdf,
                                'security_mode' => $test->security_mode,
                                'question_shuffling' => $test->question_shuffling,
                                're_attempt_allowed' => $test->number_of_re_attempt_allowed > 0 ? "yes" : "no",
                                're_attempt_number' => $test->number_of_re_attempt_allowed ?? 0,
                                'calculator_allowed' => $test->calculator_allowed,
                                'equation_from_browser' => $test->equation_from_browser ?? "no",
                                'has_negative_marks' => $test->has_negative_marks,
                                'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",
                                'number_of_questions_mcq' => $test->total_questions_mcq,
                                'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                'number_of_questions_mca' => $test->total_questions_mca,
                                'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                'number_of_questions_passage' => $test->total_questions_passage,
                                'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                'number_of_questions_true_false' => $test->total_questions_true_false,
                                'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ?? 0,
                                'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                'section_details' => $test->section_details,
                                'has_section' => $test->has_section,
                                'purchasing_type' => 'single_paper',
                                'is_previous' => Null,
                                'test_validity' => 30,
                                'image' => $test->image, 
                                'video' => $test->video,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailTestsData['test_activation_date'] = Null;
                                $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                $studentPackageDetailTestsData['test_status'] = 'pending';
                            } else {
                                $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                $studentPackageDetailTestsData['test_status'] = 'active';
                            }
                            $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                            
                            $quetestDetails = TestDetail::where('test_id', $test->id)
                            ->get()
                            ->keyBy('question_id'); // map by question_id
                            
                            $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                            $questions = Question::whereIn('id',$question_ids)->get();
                            if(isset($questions) && count($questions)>0) {
                                foreach($questions as $question) {
                                    $qtdetail = $quetestDetails[$question->id] ?? null;
                                  $d =  StudentPackageTestQuestion::create([
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => Null,
                                        'student_package_test_id' => $student_package_test->id,
                                        'exam_type' => $question->exam_type,
                                        'competitive_commission_id' => $question->competitive_commission_id,
                                        'exam_category_id' => $question->exam_category_id,
                                        'competitive_topic_id' => $question->competitive_topic_id,
                                        'board_id' => $question->board_id,
                                        'grade_id' => $question->grade_id,
                                        'university_id' => $question->university_id,
                                        'course_id' => $question->course_id,
                                        'semester_id' => $question->semester_id,
                                        'subject_id' => $question->subject_id,
                                        'topic_id' => $question->topic_id,
                                        'test_level_id' => $question->test_level_id,
                                        'haveinstruction' => $question->haveinstruction ? "yes":"no",
                                        'haveoptione' => $question->haveoptione ? "yes":"no", 
                                        'havesolution' => $question->havesolution ? "yes":"no",
                                        'havepassage' => $question->havepassage ? "yes":"no",
                                        'questiontype' => $question->question_type ?? "NULL",
                                        'questionlanguage' => $question->questionlanguage =="hindi" ? "hindi" :"english",
                                        'instruction' => $question->instruction,
                                        'question' => $question->question,
                                        'passagecode' => $question->passagecode,
                                        'column1option' => $question->column1option,
                                        'column2option' => $question->column2option,
                                        'answer' => $question->answer,
                                        'answera' => $question->answera,
                                        'answerb' => $question->answerb,
                                        'answerc' => $question->answerc,
                                        'answerd' => $question->answerd,
                                        'answere' => $question->answere,
                                        'optiona' => $question->option_a,
                                        'optionb' => $question->option_b,
                                        'optionc' => $question->option_c,
                                        'optiond' => $question->option_d,
                                        'optione' => $question->option_e,
                                        'solution' => $question->solution,
                                        'passagequestiontype' => $question->passage_question_type,
                                        'answer_format' => $question->answer_format,
                                        'has_year' => $question->has_year,
                                        'year' => $question->year,
                                        "question_id"=>$question->id,
                                        'positive_mark' => $qtdetail->positive_marks ?? null,
                                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                                    ]);
                                    if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                 "question_id"=>$detail->id,
                                                ]);
                                                } 
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                }
                            }
                            }
                            

                        }
                if($request->payment_method == 'wallet') {
                    StudentCart::where('student_id',$student->id)->delete();
                    // Student Refer Start
                    if($student->referred_by) {
                        $referred_by = Student::where('referral_code',$student->referred_by)->first();
                        if($referred_by) {
                            if($student->sender_amount_status == 'pending') {
                                while(true) {
                                    $transaction_number='ONL-'.random_int(100000, 999999);
                                    if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                        break;
                                    }
                                }
                                StudentWalletHistory::create([
                                    'student_id' => $referred_by->id,
                                    'amount' => $student->sender_amount,
                                    'wallet_amount_before_transaction' => $referred_by->wallet_amount,
                                    'wallet_amount_after_transaction' => $referred_by->wallet_amount + $student->sender_amount,
                                    'transaction_number' => $transaction_number,
                                    'remark' => 'Referral Amount Credit to wallet',
                                    'transaction_status' => 'success',
                                    'transaction_approved' => 'yes',
                                ]);
                                $referred_by->update([
                                    'wallet_amount' => $referred_by->wallet_amount + $student->sender_amount,
                                ]);
                                $student->update([
                                    'sender_amount_status' => 'success',
                                ]);
                            }
                            if($student->receiver_amount_status == 'pending') {
                                while(true) {
                                    $transaction_number='ONL-'.random_int(100000, 999999);
                                    if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                        break;
                                    }
                                }
                                StudentWalletHistory::create([
                                    'student_id' => $student->id,
                                    'amount' => $student->sender_amount,
                                    'wallet_amount_before_transaction' => $student->wallet_amount,
                                    'wallet_amount_after_transaction' => $student->wallet_amount + $student->sender_amount,
                                    'transaction_number' => $transaction_number,
                                    'remark' => 'Referral Amount Credit to wallet',
                                    'transaction_status' => 'success',
                                    'transaction_approved' => 'yes',
                                ]);
                                $student->update([
                                    'wallet_amount' => $student->wallet_amount + $student->sender_amount,
                                ]);
                                $student->update([
                                    'receiver_amount_status' => 'success',
                                ]);
                            }
                        }
                    }
                    // Student Refer End
                    $mobile_message_template = MobileMessageTemplate::where('id',2)->where('status','active')->first();
                    if($mobile_message_template) {
                        
                    }
                    $email_template = EmailTemplate::where('id',2)->where('status','active')->first();
                    if($email_template) {
    
                    }
                     $user = User::where('id',2)->firstOrFail();
                     $student = Student::where('id',$student->id)->first();
                     $studentpackages = Studentpackage::where('id',$studentpackage->id)->first();
                     $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
                            'student' => $student,
                             'order' => $studentpackages,
                            'type' => $studentpackages->type,
                            'user' => $user,
                             'url' => config('app.url'),
                        ])->setOptions(['defaultFont' => 'sans-serif']);;
                         Storage::put('invoices/invoices'.strtolower($studentpackages->order_number).'.pdf', $pdf->output());
                         $pdf_url=url('public/storage').'/invoices/invoices'.strtolower($studentpackages->order_number).'.pdf';
                         $studentpackages->update([
                            'invoice_url'=>'/invoices/invoices'.strtolower($studentpackages->order_number).'.pdf'
                         ]);
                         
                         if($coupon && $coupon->number_of_use_remaining > 0) {
    $coupon->increment('number_used');
    $coupon->decrement('number_of_use_remaining');
}
                         
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'pdf_url' => $pdf_url,
                        'package_id' => $studentpackage->id ?? null,
                        'payment_method' => 'wallet',
                        // 'total_cost_after_discount' => $total_cost_after_discount,
                        // 'order_cost_after_gst' => $order_cost_after_gst,
                        'order_number' => $order_number
                    ]); 
                }else {
                    if($request->online_payment_mode == 'razorpay') {
                        $api_key = ApiKey::where('id',4)->firstOrFail();
                        $displayAmount = round($order_cost_after_gst,2) * 100;
                        $paymentOption = array(
                            'receipt' => $order_number,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'notes'=> array('key1'=> 'value3','key2'=> 'value2')
                        );
                        $api = new Api($api_key->client_key,$api_key->secret_key);
                        $paymentData = $api->order->create($paymentOption);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $studentpackage->id ?? null,
                            'payment_method' => 'razorpay',
                            'key' => $api_key->client_key,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'name' => 'ExamToaster',
                            'logo' => '',
                            "prefill"=>[
                                "name" => $student->name,
                                "email" => $student->email,
                                "contact" => $student->contact,
                            ],
                            "theme"=>[
                                "color"=>"#F37254"
                            ],
                            "order_id"=>$paymentData['id'],
                        ]);
                    } elseif($request->online_payment_mode == 'payumoney') {
                        $amount = round($order_cost_after_gst,2);
                        $payu_money_key = ApiKey::where('id',5)->firstOrFail();
                        $payu_txn_id = Str::uuid();
                        $payu_money_pinfo = 'CartPayment';
                        $payu_money_hash = hash('sha512', $payu_money_key->client_key.'|'.$payu_txn_id.'|'.$amount.'|'.$payu_money_pinfo.'|'.$student->name.'|'.$student->email.'|||||'.$order_number.'||||||'.$payu_money_key->secret_key);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'payment_method' => 'payumoney',
                            'package_id' => $studentpackage->id ?? null,
                            'key' => $payu_money_key->client_key,
                            'amount' => $amount,
                            'txnid' => $payu_txn_id,
                            'hash' => $payu_money_hash,
                            'name' => $student->name,
                            'email' => $student->email,
                            'mobile' => $student->contact,
                            'udf5' => $order_number,
                            'pinfo' => $payu_money_pinfo,
                        ]);
                    }elseif($request->online_payment_mode == 'ccavenue'){
                        $working_key= env('CC_AVENUE_WORKING_KEY');
                    	$access_code= env('CC_AVENUE_ACCESS_CODE');
                    	$merchant_data='';
                    	$amount = round($order_cost_after_gst,2);
                    	$requestData1 = array(
                                "tid" => now(),
                                "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                                "order_id" => $order_number,
                                "amount" => $amount, 
                                "currency" => "INR",
                                "redirect_url" => url('/api/v1/submit-order-online-payment'),
                                "cancel_url" => url('/api/v1/submit-order-online-payment'),
                                "language" => "En"
                            );
                    	foreach ($requestData1 as $key => $value){
                    		$merchant_data.=$key.'='.$value.'&';
                    	}
                    	$encrypted_data=$this->encrypt($merchant_data,$working_key); // Method for encrypting the data.
                        $production_url='https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest='.$encrypted_data.'&access_code='.$access_code;
                          DB::commit();
                        return response()->json([
                            'success' => true,
                            'package_id' => $studentpackage->id ?? null,
                            'order_number' => $order_number,
                            'payment_method' => 'ccavenue',
                            'payment_url' => $production_url
                        ]);
                        
                        
                    }else if($request->online_payment_mode == 'cashfree'){
                        $api_key = ApiKey::where('id',7)->firstOrFail();
                        $curl = curl_init();
                        $amount = (string)round($order_cost_after_gst,2);
                    $orderdata = [
                       "order_amount" => $amount, 
                       "order_currency" => "INR",  
                       "customer_details" => [
                             "customer_id" => $student->registration_number, 
                             "customer_name" => $student->name, 
                             "customer_email" => $student->email, 
                             "customer_phone" => $student->contact ?? "7607770184" 
                          ], 
                       "order_meta" => [
                                "return_url" => url('/api/v1/submit-order-online-payment-cashfree?order_id='.$order_number)
                             ] 
                    ]; 
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
              

                curl_close($curl);
                $studentpackage->update(['pay_transaction_number'=>(json_decode($response)->order_id) ?? "",'transaction_detail'=>$response,'transaction_number'=>generate_transaction_number('CASF')]);
                  DB::commit();
                  $datar = json_decode($response,true);
                 return response()->json([
                            'success' => true,
                            'package_id' => $studentpackage->id ?? null,
                            // 'datar' => $datar,
                            // 'order_cost_after_gst' => $order_cost_after_gst,
                            'order_number' => $order_number,
                            'payment_method' => 'cashfree',
                            'data' => ['payment_session_id'=>$datar['payment_session_id'] ?? "",'order_id'=>$datar['order_id'] ?? ""],
                        ]);
                
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'online_payment_mode' => [
                                    'Method not available',
                                ],
                            ],
                        ]);
                    }
                }
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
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
    
  public function calculatetax(Request $request){
       $validator=Validator::make($request->all(),[
            'test_series_id'=>'required',
            'type'=>'required|in:series,single_paper',
        ]);
        if($validator->fails()){
           return response()->json([
                'success' => false,
                'message' => "validation error",
                'error'=>$validator->errors(),
            ],422); 
        }
            $student = Student::findOrFail(Auth::user()->id);
          //  $package_cost_after_discount = $student_carts->SUM('cost_after_discount');
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
         $admin = User::where('id',2)->firstOrFail();
         
                if($request->type == 'series') {
                    $test_series = TestSeries::whereIn('id',explode(",",$request->test_series_id))->where('is_current_version',1)->where('status','active')->sum('cost_after_discount');
                   $package_cost_after_discount = $test_series;
                   $test_series_data = TestSeries::whereIn('id',explode(",",$request->test_series_id))->where('is_current_version',1)->where('status','active')->get();
                   $mrp = $test_series_data->sum('cost');
                    $prediscount = $test_series_data->sum('discount');
                    $prediscountAmount = $mrp - $package_cost_after_discount;
                    $offer_price = $test_series_data->sum('final_price');
                }
                if($request->type == 'single_paper') {
                //     $test = Test::whereIn('id',explode(",",$request->test_series_id))->where('status','active')->sum('cost_after_discount');
                //   $package_cost_after_discount =  $test;
                //   $testData = Test::whereIn('id',explode(",",$request->test_series_id))->where('status','active')->get();
                //   $mrp = $testData->sum('cost');
                //   $prediscountAmount = $mrp - $package_cost_after_discount;
                //   $prediscount = $testData->sum('discount');
                //   $offer_price = $testData->sum('final_price');
                
                //**10 feb(by shalini)***//
                
                    $testIds = explode(",", $request->test_series_id);

                    $package_cost_after_discount = 0;
                    $mrp = 0;
                    $prediscount = 0;
                    $offer_price = 0;

                    // Per-test free attempt check
                    $freeAttemptTestIds = StudentTestAttempt::where('student_id', $student->id)
                        ->whereIn('test_id', $testIds)
                        ->where('purchase_type', 'free_test')
                        ->where('is_free_limit_use', 1)
                        ->pluck('test_id')
                        ->flip();

                    $tests = Test::whereIn('id', $testIds)
    ->where('status', 'active')
    ->where('is_current_version', 1)
    ->get();

                    foreach ($tests as $test) {
                
                        $price = $test->getEffectivePrice($freeAttemptTestIds->has($test->id));
                
                        // MRP (original cost)
                        $mrp += (float) $price['cost'];
                
                        // Discount
                        $prediscount += (float) $price['discount'];
                
                        // Offer price (after discount)
                        $offer_price += (float) $price['cost_after_discount'];
                    }
                
                    $package_cost_after_discount = $offer_price;
                    $prediscountAmount = $mrp - $package_cost_after_discount;
                
                }
               
                
           
            
            $subtortal = $package_cost_after_discount;
            if($student->state_id == $admin->state_id) {
                 $igst_percentage = $gst_setting->igst  ?? 0;
                $cgst_percentage = $gst_setting->cgst  ?? 0;
                $sgst_percentage = $gst_setting->sgst  ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                
                $total_gst_amount = $sgst_amount + $cgst_amount;
                
                
                
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                 $igst_percentage = $gst_setting->igst  ?? 0;
                $cgst_percentage = $gst_setting->cgst  ?? 0;
                $sgst_percentage = $gst_setting->sgst  ?? 0;
                $total_gst_percentage = $igst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type =isset($gst_setting) ? 'IGST' : null;
            }
            return response()->json([
                     'success' => true,
                     'mrp' => round($mrp,2),
                     'pre_discount' => round($prediscount,2),
                     'offer_price' => round($offer_price,2),
                     'total_gst_percentage' => round($total_gst_percentage,2),
                    'total_gst_amount' => round($total_gst_amount,2),
                    'final_amount' => round($final_amount,2),
                    'gst_type' => $gst_type,
                    'cgst_percentage' => $cgst_percentage,
                    'sgst_percentage' => $sgst_percentage,
                    'cgst_amount' => $cgst_amount,
                    'sgst_amount' => $sgst_amount,
                    'igst_percentage' => $igst_percentage,
                    'igst_amount' => $igst_amount,
                    'subtotal'=>$subtortal,
                    'pre_discount_amount' => $prediscountAmount,
                    'message' => "GET Successfully!",
        ],200);
    }
     public function applyCouponsingle(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'coupon_code' => 'required',
            'test_series_id' => 'required',
            'type' => 'required|in:series,single_paper',
        ]);
        if($validator->passes()) {
            $student = Student::findOrFail(Auth::user()->id);
            if($request->type == 'series') {
                    $test_series = TestSeries::whereIn('id',explode(",",$request->test_series_id))->where('is_current_version',1)->where('status','active')->sum('cost_after_discount');
                   $package_cost_after_discount = $test_series;
                }
                if($request->type == 'single_paper') {
                //     $test = Test::whereIn('id',explode(",",$request->test_series_id))->where('status','active')->sum('cost_after_discount');
                //   $package_cost_after_discount =  $test; 
                
                    //10 feb(by shalini)***//
                    
                    $testIds = explode(",", $request->test_series_id);

                    $package_cost_after_discount = 0;
                
                    // Per-test free attempt map
                    $freeAttemptTestIds = StudentTestAttempt::where('student_id', $student->id)
                        ->whereIn('test_id', $testIds)
                        ->where('purchase_type', 'free_test')
                        ->where('is_free_limit_use', 1)
                        ->pluck('test_id')
                        ->flip();
                
                   $tests = Test::whereIn('id', $testIds)
    ->where('status', 'active')
    ->where('is_current_version', 1)
    ->get();
                
                    foreach ($tests as $test) {
                
                        $price = $test->getEffectivePrice(
                            $freeAttemptTestIds->has($test->id));
                
                        $package_cost_after_discount += (float) $price['cost_after_discount'];
                    }
                }
            $coupon = Coupon::where('coupon_code',$request->coupon_code)
            ->whereIn('coupon_for', ['test_series','all']) 
            ->where('number_of_use_remaining','>',0)
            ->where('status','active')
            ->whereDate('active_from','<=',now())
            ->whereDate('active_till','>=',now())
            ->first();
            if($coupon) {
                $subtotal = 0;
                if ($coupon->exam_type == 'course_wise') {
                    $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('university_id',explode(',',$coupon->university_ids))->get()->SUM('cost_after_discount');
                    $subtotal = $student_package_cost;
                } elseif ($coupon->exam_type == 'category_wise') {
                    $examcategory = ExamCategory::whereIn('id',explode(',',$coupon->exam_category_ids))->get()->pluck('competitive_commission_id');
                    $student_package_cost = $package_cost_after_discount;
                    $subtotal = $student_package_cost;
                } elseif($coupon->exam_type == 'board_wise') {
                    $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('board_id',explode(',',$coupon->board_ids))->get()->SUM('cost_after_discount');
                    $subtotal = $student_package_cost;
                } else {
                    $subtotal = $package_cost_after_discount;
                }
                // echo $subtotal;
                if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                    if($coupon->discount_type == 'percentage') {
                        $discount = ($subtotal*($coupon->discount)/100);
                        if($coupon->max_discount > $discount) {
                            
                            $data = $this->gettaxdata($request->test_series_id, $request->type, $discount);
                            return response()->json([
                                'success' => true,
                                'coupon_discount' => $discount,
                                'data'=>$data
                            ]);
                        } else {
                            $data = $this->gettaxdata($request->test_series_id, $request->type, $coupon->max_discount);
                            return response()->json([
                                'success' => true,
                                'coupon_discount' => $coupon->max_discount,
                                'data'=>$data
                            ]);
                        }
                    } else {
                        $data = $this->gettaxdata($request->test_series_id, $request->type, $coupon->discount);
                        return response()->json([
                            'success' => true,
                            'coupon_discount' =>$coupon->discount,
                            'data'=>$data
                        ]);
                    }
                } else {
                    return response()->json([
                        'success'=>false,
                        'code' => 422,
                        'errors'=>[
                            'coupon_code' => [
                                'Subtotal Not applicable',
                            ],
                        ],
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
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ],422);
        }
    } 
    
    public function applyCouponLiveClass(Request $request)
{
    $validator = Validator::make($request->all(), [
        'coupon_code' => 'required',
        'package_id' => 'required',
    ]);

    if (!$validator->passes()) {
        return response()->json([
            'success'=>false,
            'code' => 422,
            'errors'=>$validator->errors(),
        ],422);
    }

    $student = Student::findOrFail(Auth::user()->id);

    // ✅ Get Live Class Package
    $package = LiveClassPackage::where('id', $request->package_id)
        ->where('status','active')
        ->first();

    if (!$package) {
        return response()->json([
            'success'=>false,
            'code'=>422,
            'errors'=>[
                'package_id' => ['Invalid Package']
            ],
        ]);
    }

    $package_cost_after_discount = $package->cost_after_discount;

    // ✅ Get Coupon (same as your system)
    $coupon = Coupon::where('coupon_code',$request->coupon_code)
    ->whereIn('coupon_for', ['live_classes','all'])
        ->where('number_of_use_remaining','>',0)
        ->where('status','active')
        ->whereDate('active_from','<=',now())
        ->whereDate('active_till','>=',now())
        ->first();

    if(!$coupon){
        return response()->json([
            'success'=>false,
            'code' => 422,
            'errors'=>[
                'coupon_code' => ['Enter Valid Coupon'],
            ],
        ]);
    }

    // ✅ Subtotal logic (same pattern as your system)
    $subtotal = $package_cost_after_discount;

    if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {

        // ✅ Discount Calculation (same as your system)
        if($coupon->discount_type == 'percentage') {

            $discount = ($subtotal * $coupon->discount) / 100;

            if($coupon->max_discount > $discount) {
                $couponAmount = $discount;
            } else {
                $couponAmount = $coupon->max_discount;
            }

        } else {
            $couponAmount = $coupon->discount;
        }

        // ✅ GST CALCULATION (copied from gettaxdata)
        $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
        $admin = User::where('id',2)->firstOrFail();

        if($student->state_id == $admin->state_id) {

            $cgst_percentage = $gst_setting->cgst ?? 0;
            $sgst_percentage = $gst_setting->sgst ?? 0;

            $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
            $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);

            $total_gst_amount = $cgst_amount + $sgst_amount;
            $gst_type = 'CGST + SGST';

        } else {

            $igst_percentage = $gst_setting->igst ?? 0;

            $igst_amount = $package_cost_after_discount * ($igst_percentage/100);

            $total_gst_amount = $igst_amount;
            $gst_type = 'IGST';
        }

        // ✅ FINAL AMOUNT (same formula as your system)
        $final_amount = $package_cost_after_discount + $total_gst_amount - $couponAmount;

        return response()->json([
            'success' => true,
            'coupon_discount' => $couponAmount,
            'data' => [
                'gst_type' => $gst_type,
                'total_gst_amount' => $total_gst_amount,
                'offer_price' => $package_cost_after_discount,
                'subtotal' => $package_cost_after_discount - $couponAmount,
                'final_amount' => $final_amount,
            ]
        ]);

    } else {

        return response()->json([
            'success'=>false,
            'code' => 422,
            'errors'=>[
                'coupon_code' => ['Subtotal Not applicable'],
            ],
        ]);
    }
}

 public function applyCouponLiveInterview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'coupon_code' => 'required',
            'package_id' => 'required',
        ]);

        if (!$validator->passes()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }

        $student = Student::findOrFail(Auth::user()->id);

        // ✅ Get Interview Package
        $package = InterviewPackage::where('id', $request->package_id)
            ->where('status', 'active')
            ->first();

        if (!$package) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => [
                    'package_id' => ['Invalid Package']
                ],
            ]);
        }

        $package_cost_after_discount = $package->cost_after_discount;

        // ✅ Get Coupon
        $coupon = Coupon::where('coupon_code', $request->coupon_code)
        ->whereIn('coupon_for', ['interviews','all'])
            ->where('number_of_use_remaining', '>', 0)
            ->where('status', 'active')
            ->whereDate('active_from', '<=', now())
            ->whereDate('active_till', '>=', now())
            ->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => [
                    'coupon_code' => ['Enter Valid Coupon'],
                ],
            ]);
        }

        // ✅ Subtotal check
        $subtotal = $package_cost_after_discount;

        if ($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {

            // ✅ Discount calculation
            if ($coupon->discount_type == 'percentage') {

                $discount = ($subtotal * $coupon->discount) / 100;

                $couponAmount = min($discount, $coupon->max_discount);

            } else {
                $couponAmount = $coupon->discount;
            }

            // ✅ PRICE AFTER COUPON
            $price_after_coupon = $package_cost_after_discount - $couponAmount;

            // ✅ GST CALCULATION (AFTER COUPON)
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $admin = User::where('id', 2)->firstOrFail();

            if ($student->state_id == $admin->state_id) {

                $cgst_percentage = $gst_setting->cgst ?? 0;
                $sgst_percentage = $gst_setting->sgst ?? 0;

                $cgst_amount = $price_after_coupon * ($cgst_percentage / 100);
                $sgst_amount = $price_after_coupon * ($sgst_percentage / 100);

                $total_gst_amount = $cgst_amount + $sgst_amount;
                $gst_type = 'CGST + SGST';

            } else {

                $igst_percentage = $gst_setting->igst ?? 0;

                $igst_amount = $price_after_coupon * ($igst_percentage / 100);

                $total_gst_amount = $igst_amount;
                $gst_type = 'IGST';
            }

            // ✅ FINAL AMOUNT
            $final_amount = $price_after_coupon + $total_gst_amount;

            return response()->json([
                'success' => true,
                'coupon_discount' => $couponAmount,
                'data' => [
                    'gst_type' => $gst_type,
                    'total_gst_amount' => $total_gst_amount,
                    'offer_price' => $package_cost_after_discount,
                    'subtotal' => $price_after_coupon,
                    'final_amount' => $final_amount,
                ]
            ]);

        } else {

            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => [
                    'coupon_code' => ['Subtotal Not applicable'],
                ],
            ]);
        }
    }
    
 public function submitOrderOnlinePaymentcashfree(Request $request)
    {
        DB::beginTransaction();
        try {

            // $student = Student::findOrFail(Auth::user()->id);
            if ($request->has('order_id')) {
                $student_package = Studentpackage::where('order_number', $request->order_id)->firstOrFail();
                $api_key = ApiKey::where('id', 7)->firstOrFail();
                $student = Student::findOrFail($student_package->student_id);
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/' . $student_package->pay_transaction_number,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_HTTPHEADER => array(
                        'X-Client-Secret: ' . $api_key->secret_key,
                        'X-Client-Id: ' . $api_key->client_key,
                        'x-api-version: 2023-08-01',
                        'Content-Type: application/json',
                        'Accept: application/json'
                    ),
                ));

                $response = curl_exec($curl);

                curl_close($curl);
                $response1 = json_decode($response);
                if ($response1->order_status == "PAID") {
                    $student_package->update([
                        'online_payment_mode' => 'cashfree',
                        'payment_status' => 'paid',
                        'order_status' => 'active',
                        'payment_approved' => 'yes',
                        'transaction_number' => $student_package->transaction_number,
                        'pay_transaction_number' => $student_package->pay_transaction_number,
                        'transaction_detail' => json_encode($response1),
                        'order_activation_date' => now(),
                        'order_payment_date' => now()
                    ]);

                    if ($student_package->coupon_discount > 0 && !empty($student_package->coupon_code)) {

                        $coupon = Coupon::where('coupon_code', $student_package->coupon_code)->first();

                        if ($coupon && $coupon->number_of_use_remaining > 0) {
                            $coupon->increment('number_used');
                            $coupon->decrement('number_of_use_remaining');
                        }
                    }

                    $student_package_details = Studentpackagedetail::where('studentpackage_id', $student_package->id)->get();
                    foreach ($student_package_details as $student_package_detail) {
                        $student_package_detail->update([
                            'package_activation_date' => now()->toDateString(),
                            'package_expiry_date' => now()->addDay($student_package_detail->package_validity)->toDateString(),
                            'package_status' => 'active',
                        ]);
                    }
                    $student_package_tests = StudentPackageTest::where('studentpackage_id', $student_package->id)->get();
                    foreach ($student_package_tests as $student_package_test) {
                        $student_package_test->update([
                            'test_activation_date' => now()->toDateString(),
                            'test_expiry_date' => now()->addDay(30)->toDateString(),
                            'test_status' => 'active',
                        ]);
                    }
                    $user = User::where('id', 2)->firstOrFail();
                    $student_packages = Studentpackage::where('student_id', $student->id)->where('order_number', $request->order_id)->firstOrFail();
                    $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
                        'student' => $student,
                        'user' => $user,
                        'order' => $student_packages,
                        'type' => $student_packages->type,
                         'url' => config('app.url'),
                    ])->setOptions(['defaultFont' => 'sans-serif']);
                    ;
                    Storage::put('invoices/invoices' . strtolower($student_packages->order_number) . '.pdf', $pdf->output());
                    $pdf_url = url('public/storage') . '/invoices/invoices' . strtolower($student_packages->order_number) . '.pdf';
                    $student_packages->update([
                        'invoice_url' => '/invoices/invoices' . strtolower($student_packages->order_number) . '.pdf'
                    ]);
                    StudentCart::where('student_id', $student->id)->delete();
                    DB::commit();
                    return redirect('https://theexamtime.com/thank-you/' . $request->order_id . '/' . $student_packages->id);
                    // return response()->json([
                    //     'success' => true,
                    //     'order_number' => $student_package->order_number
                    // ],200);
                } else {
                    return redirect('https://theexamtime.com/thank-you/' . $request->order_id . '/' . $student_packages->id);
                    return response()->json([
                        'success' => false,
                        'message' => 'Something went wrong!'
                    ], 200);
                }

            } else {
                return response()->json([
                    'success' => false
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage() . $ex->getLine(),
            ]);
            DB::rollback();
        }
    }
    
  public function submitOrderOnlinePayment(Request $request)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            if($request->has('razorpay_payment_id')) {
                $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = $request->online_payment_mode;
                if($online_payment_mode == 'razorpay') {
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $pay_transaction_number = $razorpay_order_id;
                    $transaction_number = generate_transaction_number('RAZP');
                    $payment_detail = array(
                        'razorpay_payment_id' => $razorpay_payment_id,
                        'razorpay_order_id' => $razorpay_order_id,
                        'razorpay_signature' => $razorpay_signature
                    );
                }
                $student_package->update([
                    'online_payment_mode' => $online_payment_mode,
                    'payment_status' => 'paid',
                    'order_status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
                    'pay_transaction_number' => $pay_transaction_number,
                    'transaction_detail' => json_encode($payment_detail),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                
                if($student_package->coupon_discount !="" && $student_package->coupon_discount > 0 && $student_package->coupon_code !="")
                {
                    $coupon = Coupon::where('coupon_code',$student_package->coupon_code)->first();
                    if($coupon)
                    {
                        $coupon->update([
                            'number_used' => $coupon->number_used + 1,
                            'number_of_use_remaining' => $coupon->number_of_use_remaining - 1,
                        ]);
                    }
                }
                $student_package_details = Studentpackagedetail::where('studentpackage_id',$student_package->id)->get();
                foreach($student_package_details as $student_package_detail) {
                    $student_package_detail->update([
                        'package_activation_date' => now()->toDateString(),
                        'package_expiry_date' => now()->addDay($student_package_detail->package_validity)->toDateString(),
                        'package_status' => 'active',
                    ]);
                }
                $student_package_tests = StudentPackageTest::where('studentpackage_id',$student_package->id)->get();
                foreach($student_package_tests as $student_package_test) {
                    $student_package_test->update([
                        'test_activation_date' => now()->toDateString(),
                        'test_expiry_date' => now()->addDay(30)->toDateString(),
                        'test_status' => 'active',
                    ]);
                }
                    $user = User::where('id',2)->firstOrFail();
                     $student_packages = Studentpackage::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                     $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
                            'student' => $student,
                            'user' => $user,
                            'order' => $student_packages,
                            'type' => $student_packages->type,
                             'url' => config('app.url'),
                        ])->setOptions(['defaultFont' => 'sans-serif']);;
                         Storage::put('invoices/invoices'.strtolower($student_packages->order_number).'.pdf', $pdf->output());
                         $pdf_url=url('public/storage').'/invoices/invoices'.strtolower($student_packages->order_number).'.pdf';
                         $student_packages->update([
                            'invoice_url'=>'/invoices/invoices'.strtolower($student_packages->order_number).'.pdf'
                         ]);
                StudentCart::where('student_id',$student->id)->delete();
                DB::commit();
                return response()->json([
                    'success' => true,
                    'order_number' => $student_package->order_number
                ],200);
            } else if($request->has('encResp')){
                    $workingKey=env("CC_AVENUE_WORKING_KEY");		
                	$encResponse=$request->encResp;			
                	$rcvdString=$this->decrypt($encResponse,$workingKey);			
                	$order_status="";
                	$decryptValues=explode('&', $rcvdString);
                	
                	$dataSize=sizeof($decryptValues);
                    $order_id = "";
                	$tracking_id = "";
                	$message = "";
                	for($i = 0; $i < $dataSize; $i++) 
                	{
                		$information=explode('=',$decryptValues[$i]);
                		if($i==3)	$order_status=$information[1];
                		if($i==8)	$message=$information[1];
                		if($i==0)	$order_id = $information[1];
                		if($i==1)	$tracking_id = $information[1];
                	}
                     
                	if($order_status==="Success")
                	{
                	    $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $student_package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'order_status' => 'active',
                            'payment_approved' => 'yes',
                            'pay_transaction_number' => $tracking_id,
                            'transaction_number' => generate_transaction_number('CC'),
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        if($student_package->coupon_discount !="" && $student_package->coupon_discount > 0 && $student_package->coupon_code !="")
                        {
                            $coupon = Coupon::where('coupon_code',$student_package->coupon_code)->first();
                            if($coupon)
                            {
                                $coupon->update([
                                    'number_used' => $coupon->number_used + 1,
                                    'number_of_use_remaining' => $coupon->number_of_use_remaining - 1,
                                ]);
                            }
                        }
                        $student_package_details = Studentpackagedetail::where('studentpackage_id',$student_package->id)->get();
                        foreach($student_package_details as $student_package_detail) {
                            $student_package_detail->update([
                                'package_activation_date' => now()->toDateString(),
                                'package_expiry_date' => now()->addDay($student_package_detail->package_validity)->toDateString(),
                                'package_status' => 'active',
                            ]);
                        }
                        $student_package_tests = StudentPackageTest::where('studentpackage_id',$student_package->id)->get();
                        foreach($student_package_tests as $student_package_test) {
                            $student_package_test->update([
                                'test_activation_date' => now()->toDateString(),
                                'test_expiry_date' => now()->addDay(30)->toDateString(),
                                'test_status' => 'active',
                            ]);
                        }
                        $student_packages = Studentpackage::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                     $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
                            'student' => $student,
                            'order' => $student_packages,
                            'type' => $student_packages->type,
                            'user' => $user,
                             'url' => config('app.url'),
                        ])->setOptions(['defaultFont' => 'sans-serif']);;
                         Storage::put('invoices/invoices'.strtolower($student_packages->order_number).'.pdf', $pdf->output());
                         $pdf_url=url('public/storage').'/invoices/invoices'.strtolower($student_packages->order_number).'.pdf';
                         $student_packages->update([
                            'invoice_url'=>'/invoices/invoices'.strtolower($student_packages->order_number).'.pdf'
                         ]);
                        StudentCart::where('student_id',$student->id)->delete();
                        DB::commit();
                        return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$student_packages->id);
                	}
                	else if($order_status==="Aborted")
                	{
                	    $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $student_package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'Aborted',
                        ]);

                	     return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$student_package->id);
                	   	
                	}
                	else if($order_status==="Failure")
                	{
                	    $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $student_package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'Failure',
                        ]);
                	    return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$student_package->id);
                	}
                	else
                	{
                	    $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $student_package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => $order_status,
                        ]);
                	   return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$student_package->id);
                	
                	}
            }else if($request->has('order_id')) {
                 $api_key = ApiKey::where('id',7)->firstOrFail();
                 $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$request->order_id)->firstOrFail();
                 $curl = curl_init();
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/'.$student_package->pay_transaction_number,
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'GET',
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $response1 = json_decode($response);
                if($response1['order_status'] == "Paid"){
                    $student_package->update([
                    'online_payment_mode' => 'cashfree',
                    'payment_status' => 'paid',
                    'order_status' => 'active',
                    'payment_approved' => 'yes',
                    'pay_transaction_number' => $student_package->transaction_number,
                    'transaction_number' =>  generate_transaction_number('CASF'),
                    'transaction_detail' => json_encode($response1),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                if($student_package->coupon_discount !="" && $student_package->coupon_discount > 0 && $student_package->coupon_code !="")
                {
                    $coupon = Coupon::where('coupon_code',$student_package->coupon_code)->first();
                    if($coupon)
                    {
                        $coupon->update([
                            'number_used' => $coupon->number_used + 1,
                            'number_of_use_remaining' => $coupon->number_of_use_remaining - 1,
                        ]);
                    }
                }
                $student_package_details = Studentpackagedetail::where('studentpackage_id',$student_package->id)->get();
                foreach($student_package_details as $student_package_detail) {
                    $student_package_detail->update([
                        'package_activation_date' => now()->toDateString(),
                        'package_expiry_date' => now()->addDay($student_package_detail->package_validity)->toDateString(),
                        'package_status' => 'active',
                    ]);
                }
                $student_package_tests = StudentPackageTest::where('studentpackage_id',$student_package->id)->get();
                foreach($student_package_tests as $student_package_test) {
                    $student_package_test->update([
                        'test_activation_date' => now()->toDateString(),
                        'test_expiry_date' => now()->addDay(30)->toDateString(),
                        'test_status' => 'active',
                    ]);
                }
                    $user = User::where('id',2)->firstOrFail();
                     $student_packages = Studentpackage::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                     $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
                            'student' => $student,
                            'order' => $student_packages,
                            'type' => $student_packages->type,
                            'user' => $user,
                             'url' => config('app.url'),
                        ])->setOptions(['defaultFont' => 'sans-serif']);;
                         Storage::put('invoices/invoices'.strtolower($student_packages->order_number).'.pdf', $pdf->output());
                         $pdf_url=url('public/storage').'/invoices/invoices'.strtolower($student_packages->order_number).'.pdf';
                         $student_packages->update([
                            'invoice_url'=>'/invoices/invoices'.strtolower($student_packages->order_number).'.pdf'
                         ]);
                StudentCart::where('student_id',$student->id)->delete();
                DB::commit();
                return redirect('https://theexamtime.com/thank-you/'.$request->order_id.'/'.$student_packages->id);
                // return response()->json([
                //     'success' => true,
                //     'order_number' => $student_package->order_number
                // ],200);
                }else{
                    return redirect('https://theexamtime.com/thank-you/'.$request->order_id.'/'.$student_packages->id);
                }
                 
            }
        } catch (\Exception $ex) {
            DB::rollback();
        }
    }
   
     public function submitOrder(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'coupon_code' => 'nullable',
            'payment_method'=>'required',
            'online_payment_mode' => 'required_if:payment_method,online',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::user()->id);
                $student_carts = StudentCart::where('student_id',$student->id)->get();
                if(count($student_carts) == 0){
                    return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>'cart is empty please add to cart',
                            'errortype'=>'cart-error',
                        ]); 
                }
                $coupon = Coupon::where('coupon_code',$request->coupon_code)
                ->whereIn('coupon_for', ['test_series','all'])
                ->where('number_of_use_remaining','>',0)
                ->where('status','active')
                ->whereDate('active_from','<=',now())
                ->whereDate('active_till','>=',now())
                ->first();
                $coupon_discount = 0;
                $coupon_code = $coupon->coupon_code ?? Null;
                if($coupon) {
                    $subtotal = 0;
                    if ($coupon->exam_type == 'course_wise') {
                        $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('university_id',explode(',',$coupon->university_ids))->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost;
                    } elseif ($coupon->exam_type == 'category_wise') {
                        $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('exam_category_id',explode(',',$coupon->exam_category_ids))->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost;
                    } elseif($coupon->exam_type == 'board_wise') {
                        $student_package_cost = StudentCart::where('student_id',$student->id)->whereIn('board_id',explode(',',$coupon->board_ids))->get()->SUM('cost_after_discount');
                        $subtotal = $student_package_cost;
                    } else {
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'coupon_code' => [
                                    'Cannot Apply coupon',
                                ],
                            ],
                        ]);
                    }
                    if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                        if($coupon->discount_type == 'percentage') {
                            $discount = $subtotal - ($subtotal*($coupon->discount)/100);
                            if($coupon->max_discount > $discount) {
                                $coupon_discount = $discount;
                            } else {
                                $coupon_discount = $coupon->max_discount;
                            }
                        } else {
                            $coupon_discount = $coupon->discount;
                        }
                    } else {
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'coupon_code' => [
                                    'Subtotal Not applicable',
                                ],
                            ],
                        ]);
                    }
                }
                $total_cost = $student_carts->SUM('cost');
                $total_discount = $student_carts->SUM('discount');
                $total_cost_after_discount = $student_carts->SUM('cost_after_discount');
                $order_cost_after_coupon_discount = $total_cost_after_discount - $coupon_discount;

                $total_cart_count = $student_carts->count();
                $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                $admin = User::where('id',2)->firstOrFail();
                while(true) {
                    $order_number='SPN-'.random_int(1000000, 9999999);
                    if (!Studentpackage::where('order_number',$order_number)->exists()) {
                        break;
                    }
                }
                $studentPackageData = array(
                    'student_id' => $student->id,
                    'order_number' => $order_number,
                    'total_items' => $total_cart_count,
                    'order_cost' => round($total_cost,2),
                    'order_discount' => round($total_discount/$total_cart_count,2),
                    'order_discount_amount' => round($total_cost - $total_cost_after_discount,2),
                    'order_cost_after_discount' => round($total_cost_after_discount,2),
                    'coupon_code' => $coupon_code,
                    'coupon_discount' => $coupon_discount,
                    'order_cost_after_coupon_discount' => round($order_cost_after_coupon_discount,2),
                    'extra_discount' => 0,
                    'extra_discount_amount' => 0,
                    'order_cost_after_extra_discount' => round($order_cost_after_coupon_discount,2),
                    'gst_applicable' => 'yes',
                    'payment_method' => $request->payment_method,
                    'remark' => $request->remark,
                );
                if($student->state_id == $admin->state_id) {
                    $cgst_percentage = $gst_setting->cgst  ?? 0;
                    $sgst_percentage = $gst_setting->sgst  ?? 0;
                    $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                    $sgst_amount = $total_cost_after_discount * ($sgst_percentage/100);
                    $cgst_amount = $total_cost_after_discount * ($cgst_percentage/100);
                    $total_gst_amount = $sgst_amount + $cgst_amount;
                    $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                    $studentPackageData['gst_type'] = isset($gst_setting) ? 'CGST + SGST' : null;
                    $studentPackageData['igst_percentage'] = 0;
                    $studentPackageData['cgst_percentage'] = $cgst_percentage;
                    $studentPackageData['sgst_percentage'] = $sgst_percentage;
                    $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                    $studentPackageData['igst_amount'] = 0;
                    $studentPackageData['cgst_amount'] = round($cgst_amount,2);
                    $studentPackageData['sgst_amount'] = round($sgst_amount,2);
                    $studentPackageData['total_gst_amount'] = $total_gst_amount;
                    $studentPackageData['order_cost_after_gst'] = round($order_cost_after_gst,2);
                } else {
                    $igst_percentage = $gst_setting->igst  ?? 0;
                    $total_gst_percentage = $igst_percentage  ?? 0;
                    $igst_amount = $total_cost_after_discount * ($igst_percentage/100);
                    $total_gst_amount = $igst_amount;
                    $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                    $studentPackageData['gst_type'] =isset($gst_setting) ? 'IGST' : null;
                    $studentPackageData['igst_percentage'] = $igst_percentage;
                    $studentPackageData['cgst_percentage'] = 0;
                    $studentPackageData['sgst_percentage'] = 0;
                    $studentPackageData['total_gst_percentage'] = $total_gst_percentage;
                    $studentPackageData['igst_amount'] = round($igst_amount,2);
                    $studentPackageData['cgst_amount'] = 0;
                    $studentPackageData['sgst_amount'] = 0;
                    $studentPackageData['total_gst_amount'] = $total_gst_amount;
                    $studentPackageData['order_cost_after_gst'] = round($order_cost_after_gst,2);
                }

                if($request->payment_method == 'online') {
                    $studentPackageData['payment_status'] = 'failed';
                    $studentPackageData['order_status'] = 'pending';
                    $studentPackageData['payment_approved'] = 'no';
                    $studentPackageData['transaction_number'] = Null;
                    $studentPackageData['transaction_detail'] = Null;
                    $studentPackageData['order_activation_date'] = Null;
                    $studentPackageData['order_payment_date'] = Null;
                } elseif($request->payment_method == 'wallet') {
                    if($student->wallet_amount >= $order_cost_after_gst) {
                        while(true) {
                            $transaction_number='ONL-'.random_int(100000, 999999);
                            if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                break;
                            }
                        }
                        $data = array(
                            'student_id' => $student->id,
                            'amount' => $order_cost_after_gst,
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' => $student->wallet_amount - $order_cost_after_gst,
                            'transaction_type' => 'debit',
                            'payment_method' => $request->payment_method,
                            'transaction_number' => $transaction_number,
                            'transaction_detail' => '-',
                            'remark' => 'Purchase using Wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        );
                        StudentWalletHistory::create($data);
                        $student->update([
                            'wallet_amount' => $student->wallet_amount - $order_cost_after_gst,
                        ]);
                        $studentPackageData['payment_status'] = 'paid';
                        $studentPackageData['order_status'] = 'active';
                        $studentPackageData['payment_approved'] = 'yes';
                        $studentPackageData['pay_transaction_number'] = Str::uuid();
                        $studentPackageData['transaction_number'] = generate_transaction_number('WALL');
                        $studentPackageData['transaction_detail'] = Null;
                        $studentPackageData['order_activation_date'] = now();
                        $studentPackageData['order_payment_date'] = now();
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'payment_method' => [
                                    'Not Enough Balance in wallet',
                                ],
                            ],
                        ]);
                    }
                } else {
                    DB::rollback();
                    return response()->json([
                        'success' => false,
                        'msgText' => 'Unknown payment method',
                    ]);
                }
                $studentpackage = Studentpackage::create($studentPackageData);
                if(isset($student_carts) && count($student_carts) > 0) {
                    foreach($student_carts as $student_cart) {
                        if($student_cart->type == 'package') {
                            $testpackage = Testpackage::findOrFail($student_cart->testpackage_id);
                            $studentPackageDetailData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'test_series_id' => Null,
                                'testpackage_id' => $student_cart->testpackage_id,
                                'package_type' => $testpackage->test_type,
                                'package_language' => $testpackage->testlanguage,
                                'exam_type' => $testpackage->exam_type,
                                'university_id' => $testpackage->university_id,
                                'course_id' => $testpackage->course_id,
                                'semester_id' => $testpackage->semester_id,
                                'board_id' => $testpackage->board_id,
                                'grade_id' => $testpackage->grade_id,
                                'package_name' => $testpackage->name,
                                'package_description' => $testpackage->feature,
                                'package_cost' => $testpackage->cost,
                                'package_discount' => $testpackage->discount,
                                'package_discount_amount' => $testpackage->cost - $testpackage->cost_after_discount,
                                'package_cost_after_discount' => $testpackage->cost_after_discount,
                                'total_number_of_tests' => $testpackage->total_number_of_tests,
                                'number_of_attempt_allowed' => $testpackage->number_of_attempt_allowed,
                                'reshuffle_allowed' => $testpackage->reshuffle_allowed,
                                'package_validity' => $testpackage->validity,
                                'data_details' => $testpackage->data_details,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailData['package_activation_date'] = Null;
                                $studentPackageDetailData['package_expiry_date'] = Null;
                                $studentPackageDetailData['package_status'] = 'pending';
                            } else {
                                $studentPackageDetailData['package_activation_date'] = now()->toDateString();
                                $studentPackageDetailData['package_expiry_date'] = now()->addDay($testpackage->validity)->toDateString();
                                $studentPackageDetailData['package_status'] = 'active';
                            }
                            $studentpackagedetail = Studentpackagedetail::create($studentPackageDetailData);
                            if(isset($testpackage->testpackagedetails) && count($testpackage->testpackagedetails) > 0){
                                foreach($testpackage->testpackagedetails as $testpackagedetail) {
                                    $test = Test::findOrFail($testpackagedetail->test_id);
                                    
                                    
                                    $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                         'package_id' => $studentpackage->id,
                                        'student_id'    => $student->id,
                                        'purchase_type' => $student_cart->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0; 
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                       $test->number_of_re_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $test->number_of_re_attempt_allowed;
                                    
                                    $attempt->save();
                                    
                                    
                                    
                                    $studentPackageDetailTestsData = array(
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => $studentpackagedetail->id,
                                        'test_language' => $test->testlanguage,
                                        'purchase_type' => $student_cart->type,
                                        'paper_type' => $test->paper_type,
                                        'exam_type' => $test->exam_type,
                                        'year' => $test->year,
                                        'competitive_commission_id' => $test->competitive_commission_id,
                                        'exam_category_id' => $test->exam_category_id,
                                        'competitive_topic_ids' => $test->competitive_topic_ids,
                                        'board_id' => $test->board_id,
                                        'grade_id' => $test->grade_id,
                                        'university_id' => $test->university_id,
                                        'course_id' => $test->course_id,
                                        'semester_id' => $test->semester_id,
                                        'questioncategory' => $test->questioncategory,
                                        'subject_id' => $test->subject_id,
                                        'test_series_id' => Null,
                                        'testpackage_id' => $testpackage->id,
                                        'test_id' => $testpackagedetail->test_id,
                                        'name' => $test->name,
                                        'duration' => $test->duration,
                                        'test_level_id' => $test->test_level_id,
                                        'total_questions' => $test->total_questions,
                                        'total_marks' => $test->total_marks,
                                        'test_instruction_id' => $test->test_instruction_id,
                                        'result_date_time' => $test->resultdatetime,
                                        'test_solution_url' => $test->testsolutionurl,
                                        'test_result_system' => $test->test_result_system,
                                        'testmode' => $test->testmode,
                                        'cost' => $test->cost,
                                        'discount' => $test->discount,
                                        'cost_after_discount' => $test->cost_after_discount,
                                        'pdf_cost' => $test->pdf_cost,
                                        'pdf' => $test->generate_pdf,
                                        'security_mode' => $test->securitymode,
                                        'question_shuffling' => $test->question_shuffling,
                                        're_attempt_allowed' => $test->number_of_re_attempt_allowed > 0 ? "yes" : "no",
                                        're_attempt_number' => $test->number_of_re_attempt_allowed,
                                        'calculator_allowed' => $test->calculatorallowed,
                                        'equation_from_browser' => $test->equationfrombrowser,
                                        'has_negative_marks' => $test->has_negative_marks,
                                        'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",
                                        'number_of_questions_mcq' => $test->total_questions_mcq,
                                        'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                        'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                        'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                        'number_of_questions_mca' => $test->total_questions_mca,
                                        'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                        'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                        'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                        'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                        'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                        'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                        'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                        'number_of_questions_passage' => $test->total_questions_passage	,
                                        'positive_marks_per_question_passage' => $test->positive_marks_per_question_reasoning,
                                        'negative_marks_per_question_passage' => $test->negative_marks_per_question_reasoning,
                                        'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                        'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                        'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                        'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                        'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                        'number_of_questions_true_false' => $test->total_questions_true_false,
                                        'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                        'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                        'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                        'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank,
                                        'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                        'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                        'purchasing_type' => 'package_wise',
                                        'is_previous' => Null,
                                        'test_validity' => 30,
                                        'image' => $test->image,
                                        'video' => $test->video,
                                        'section_details' => $test->section_details,
                                        'has_section' => $test->has_section,
                                    );
                                    if($request->payment_method == 'online') {
                                        $studentPackageDetailTestsData['test_activation_date'] = Null;
                                        $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                        $studentPackageDetailTestsData['test_status'] = 'pending';
                                    } else {
                                        $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                        $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                        $studentPackageDetailTestsData['test_status'] = 'active';
                                    }
                                    $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                                    $quetestDetails = TestDetail::where('test_id', $test->id)
            ->get()
            ->keyBy('question_id'); // map by question_id
                                    
                                    $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                                    $questions = Question::whereIn('id',$question_ids)->get();
                                    
                                    if(isset($questions) && count($questions)>0) {
                                        foreach($questions as $question) {
                                            $qtdetail = $quetestDetails[$question->id] ?? null;
                                          $d =  StudentPackageTestQuestion::create([
                                                'student_id' => $student->id,
                                                'studentpackage_id' => $studentpackage->id,
                                                'studentpackagedetail_id' => $studentpackagedetail->id,
                                                'student_package_test_id' => $student_package_test->id,
                                                'exam_type' => $question->exam_type,
                                                'competitive_commission_id' => $question->competitive_commission_id,
                                                'exam_category_id' => $question->exam_category_id,
                                                'competitive_topic_id' => $question->competitive_topic_id,
                                                'board_id' => $question->board_id,
                                                'grade_id' => $question->grade_id,
                                                'university_id' => $question->university_id,
                                                'course_id' => $question->course_id,
                                                'semester_id' => $question->semester_id,
                                                'subject_id' => $question->subject_id,
                                                'topic_id' => $question->topic_id,
                                                'test_level_id' => $question->test_level_id,
                                                'haveinstruction' => $question->has_instruction ?? "no",
                                                'haveoptione' => $question->has_option_e ?? "no",
                                                'havesolution' => $question->has_solution ?? "no",
                                                'havepassage' => $question->havepassage,
                                                'questiontype' => $question->question_type,
                                                'questionlanguage' => $question->questionlanguage,
                                                'instruction' => $question->instruction,
                                                'question' => $question->question,
                                                'passagecode' => $question->passagecode,
                                                'column1option' => $question->column1option,
                                                'column2option' => $question->column2option,
                                                
                                                'answer' => $question->answer,
                                                'answera' => $question->answera,
                                                'answerb' => $question->answerb,
                                                'answerc' => $question->answerc,
                                                'answerd' => $question->answerd,
                                                'answere' => $question->answere,
                                                'optiona' => $question->option_a,
                                                'optionb' => $question->option_b,
                                                'optionc' => $question->option_c,
                                                'optiond' => $question->option_d,
                                                'optione' => $question->option_e,
                                                'solution' => $question->solution,
                                                'passagequestiontype' => $question->passage_question_type,
                                                'answer_format' => $question->answer_format,
                                                'has_year' => $question->has_year,
                                                'year' => $question->year,
                                                'positive_mark' => $question->negative_mark,
                                                'negative_mark' => $question->negative_mark,
                                                'question_id' => $question->id,
                                                 'positive_mark' => $qtdetail->positive_marks ?? null,
                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                                            ]);
                                            if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                 "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                 "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                        }
                                    }
                                }
                            }
                        } elseif($student_cart->type == 'series') {
                            $series = TestSeries::where('id', $student_cart->test_series_id)
    ->where('is_current_version', 1)
    ->firstOrFail();
                            $studentPackageDetailData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'test_series_id' => $series->id,
                                'testpackage_id' => Null,
                                'package_type' => $series->test_type,
                                'package_language' => $series->language,
                                'exam_type' => 'category_wise',
                                'university_id' => Null,
                                'course_id' => Null,
                                'semester_id' => Null,
                                'board_id' => Null,
                                'grade_id' => Null,
                                'competitive_commission_id' => $series->competitive_commission_id,
                                'exam_category_id' => $series->exam_category_id,
                                // 'test_series_category_id' => $series->test_series_category_id,
                                'package_name' => $series->name,
                                'package_description' => $series->description,
                                'package_cost' => $series->cost,
                                'package_discount' => $series->discount,
                                'package_discount_amount' => $series->cost - $series->cost_after_discount,
                                'package_cost_after_discount' => $series->cost_after_discount,
                                'total_number_of_tests' => $series->total_number_of_tests,
                                'number_of_attempt_allowed' => $series->number_of_attempt_allowed,
                                'reshuffle_allowed' => $series->reshuffle_allowed,
                                'package_validity' => $series->validity,
                                'data_details' => $series->data_details,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailData['package_activation_date'] = Null;
                                $studentPackageDetailData['package_expiry_date'] = Null;
                                $studentPackageDetailData['package_status'] = 'pending';
                            } else {
                                $studentPackageDetailData['package_activation_date'] = now()->toDateString();
                                $studentPackageDetailData['package_expiry_date'] = now()->addDay($series->validity)->toDateString();
                                $studentPackageDetailData['package_status'] = 'active';
                            }
                            $studentpackagedetail = Studentpackagedetail::create($studentPackageDetailData);
                            if(isset($series->test_series_details) && count($series->test_series_details) > 0) {
                                foreach($series->test_series_details as $test_series_detail) {
                                    $test = Test::findOrFail($test_series_detail->test_id);
                                    
                                    $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                        'package_id' => $studentpackage->id,
                                        'student_id'    => $student->id,
                                        'purchase_type' => $student_cart->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0; 
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                       $series->number_of_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $series->number_of_attempt_allowed;
                                    
                                    $attempt->save();
                                    
                                    
                                    
                                    $studentPackageDetailTestsData = array(
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => $studentpackagedetail->id,
                                        'test_language' => $test->language,
                                        'purchase_type' => $student_cart->type,
                                        'paper_type' => $test->paper_type,
                                        'exam_type' => $test->exam_type,
                                        'year' => $test->year,
                                        'competitive_commission_id' => $test->competitive_commission_id,
                                        'exam_category_id' => $test->exam_category_id,
                                        'competitive_topic_ids' => $test->competitive_topic_ids,
                                        'board_id' => $test->board_id,
                                        'grade_id' => $test->grade_id,
                                        'university_id' => $test->university_id,
                                        'course_id' => $test->course_id,
                                        'semester_id' => $test->semester_id,
                                        'questioncategory' => $test->questioncategory,
                                        'subject_id' => $test->subject_id,
                                        'testpackage_id' => Null,
                                        'test_series_id' => $series->id,
                                        'test_id' => $test_series_detail->test_id,
                                        'name' => $test->name,
                                        'duration' => $test->duration,
                                        'test_level_id' => $test->test_level_id,
                                        'total_questions' => $test->total_questions,
                                        'total_marks' => $test->total_marks,
                                        'test_instruction_id' => $test->test_instruction_id,
                                        'result_date_time' => $test->resultdatetime,
                                        'test_solution_url' => $test->testsolutionurl,
                                        'test_result_system' => $test->test_result_system,
                                        'testmode' => $test->testmode,
                                        'cost' => $test->cost,
                                        'discount' => $test->discount,
                                        'cost_after_discount' => $test->cost_after_discount,
                                        'pdf_cost' => $test->pdf_cost,
                                        'pdf' => $test->generate_pdf,
                                        'security_mode' => $test->securitymode,
                                        'question_shuffling' => $test->questionshuffling,
                                        're_attempt_allowed' => $series->number_of_attempt_allowed > 0  ? "yes" : "no",
                                        're_attempt_number' => $series->number_of_attempt_allowed ?? 0,
                                        
                                        'calculator_allowed' => $test->calculatorallowed,
                                        'equation_from_browser' => $test->equationfrombrowser,
                                        'has_negative_marks' => $test->has_negative_marks,
                                         'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",
                                        'number_of_questions_mcq' => $test->total_questions_mcq,
                                        'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                        'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                        'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                        'number_of_questions_mca' => $test->total_questions_mca,
                                        'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                        'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                        'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                        'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                        'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                        'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                        'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                        'number_of_questions_passage' => $test->total_questions_passage,
                                        'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                        'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                        'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                        'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                        'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                        'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                        'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                        'number_of_questions_true_false' => $test->total_questions_true_false,
                                        'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                        'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                        'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                        'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank,
                                        'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                        'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                        'purchasing_type' => 'package_wise',
                                        'is_previous' => $test_series_detail->is_previous,
                                        'test_validity' => 30,
                                        'image' => $test->image,
                                        'video' => $test->video,
                                        'section_details' => $test->section_details,
                                        'has_section' => $test->has_section,
                                    );
                                    if($request->payment_method == 'online') {
                                        $studentPackageDetailTestsData['test_activation_date'] = Null;
                                        $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                        $studentPackageDetailTestsData['test_status'] = 'pending';
                                    } else {
                                        $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                        $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                        $studentPackageDetailTestsData['test_status'] = 'active';
                                    }
                                    $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                                    
                                    $quetestDetails = TestDetail::where('test_id', $test->id)
            ->get()
            ->keyBy('question_id'); // map by question_id
                                    $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                                    
                                    $questions = Question::whereIn('id',$question_ids)->get();
                                    
                                    
                                    if(isset($questions) && count($questions)>0) {
                                        foreach($questions as $question) {
                                            $qtdetail = $quetestDetails[$question->id] ?? null;
                                          $d =  StudentPackageTestQuestion::create([
                                                'student_id' => $student->id,
                                                'studentpackage_id' => $studentpackage->id,
                                                'studentpackagedetail_id' => $studentpackagedetail->id,
                                                'student_package_test_id' => $student_package_test->id,
                                                'exam_type' => $question->exam_type,
                                                'competitive_commission_id' => $question->competitive_commission_id,
                                                'exam_category_id' => $question->exam_category_id,
                                                'competitive_topic_id' => $question->competitive_topic_id,
                                                'board_id' => $question->board_id,
                                                'grade_id' => $question->grade_id,
                                                'university_id' => $question->university_id,
                                                'course_id' => $question->course_id,
                                                'semester_id' => $question->semester_id,
                                                'subject_id' => $question->subject_id,
                                                'topic_id' => $question->topic_id,
                                                'test_level_id' => $question->test_level_id,
                                                'haveinstruction' => $question->has_instruction,
                                                'haveoptione' => $question->has_option_e,
                                                'havesolution' => $question->has_solution,
                                                'havepassage' => $question->havepassage ?? "no",
                                                'questiontype' => $question->question_type,
                                                'questionlanguage' => $question->language,
                                                'instruction' => $question->instruction,
                                                'question' => $question->question,
                                                'passagecode' => $question->passagecode,
                                                'column1option' => $question->column1option,
                                                'column2option' => $question->column2option,
                                                'answer' => $question->answer,
                                                'answera' => $question->answera,
                                                'answerb' => $question->answerb,
                                                'answerc' => $question->answerc,
                                                'answerd' => $question->answerd,
                                                'answere' => $question->answere,
                                                'optiona' => $question->option_a,
                                                'optionb' => $question->option_b,
                                                'optionc' => $question->option_c,
                                                'optiond' => $question->option_d,
                                                'optione' => $question->option_e,
                                                'solution' => $question->solution,
                                                'passagequestiontype' => $question->passage_question_type,
                                                'answer_format' => $question->answer_format,
                                                'has_year' => $question->has_year,
                                                'year' => $question->year,
                                                 "question_id"=>$question->id,
                                                  'positive_mark' => $qtdetail->positive_marks ?? null,
                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                                            ]);
                                            if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                 "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            
                                        }
                                    }
                                }
                            }
                        } elseif($student_cart->type == 'single_paper') {
                            $test = Test::findOrFail($student_cart->test_id);
                            
                            $freeAttemptExists = StudentTestAttempt::where('student_id', $student->id)
                            ->where('test_id', $test->id)
                            ->where('purchase_type', 'free_test')
                            ->where('is_free_limit_use', 1)
                            ->exists();
                            
                           if($freeAttemptExists && $test->testmode == "free") {
                                $cost = $test->cost_after_free_limit;
                                $discount = $test->cost_discount_after_free_limit;
                                $cost_after_discount = $test->cost_after_free_limit_discount;
                                $testmode = "paid";
                            }
                            else
                            {
                                $cost = $test->cost;
                                $discount = $test->discount;
                                $cost_after_discount = $test->cost_after_discount;
                                $testmode = $test->testmode;
                            }
                            
                            $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                         'package_id' => $studentpackage->id,
                                        'student_id'    => $student->id,
                                        'purchase_type' => $student_cart->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0;
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                       $test->number_of_re_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $test->number_of_re_attempt_allowed;
                                    
                                    $attempt->save();
                            
                            
                            
                            $studentPackageDetailTestsData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'studentpackagedetail_id' => Null,
                                'test_language' => $test->language,
                                'purchase_type' => $student_cart->type,
                                'paper_type' => $test->paper_type,
                                'exam_type' => $test->exam_type,
                                'year' => $test->year,
                                'competitive_commission_id' => $test->competitive_commission_id,
                                'exam_category_id' => $test->exam_category_id,
                                'competitive_topic_ids' => $test->competitive_topic_ids,
                                'board_id' => $test->board_id,
                                'grade_id' => $test->grade_id,
                                'university_id' => $test->university_id,
                                'course_id' => $test->course_id,
                                'semester_id' => $test->semester_id,
                                'questioncategory' => $test->questioncategory,
                                'subject_id' => $test->subject_id,
                                'testpackage_id' => Null,
                                'test_series_id' => Null,
                                'test_id' => $test->id,
                                'name' => $test->name,
                                'duration' => $test->duration,
                                'test_level_id' => $test->test_level_id,
                                'total_questions' => $test->total_questions,
                                'total_marks' => $test->total_marks,
                                'test_instruction_id' => $test->test_instruction_id,
                                'result_date_time' => $test->result_date_time,
                                'test_solution_url' => $test->test_solution_url,
                                'test_result_system' => $test->test_result_system,
                                'testmode' => $testmode,
                                'cost' => $cost,
                                'discount' => $discount,
                                'cost_after_discount' => $cost_after_discount,
                                'pdf_cost' => $test->pdf_cost,
                                'pdf' => $test->generate_pdf,
                                'security_mode' => $test->security_mode,
                                'question_shuffling' => $test->question_shuffling,
                                're_attempt_allowed' => $test->number_of_re_attempt_allowed > 0 ? "yes" : "no",
                                're_attempt_number' => $test->number_of_re_attempt_allowed,
                                'calculator_allowed' => $test->calculator_allowed,
                                'equation_from_browser' => $test->equation_from_browser ?? "no",
                                'has_negative_marks' => $test->has_negative_marks,
                                'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",
                                'number_of_questions_mcq' => $test->total_questions_mcq,
                                'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                'number_of_questions_mca' => $test->total_questions_mca,
                                'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                'number_of_questions_passage' => $test->total_questions_passage,
                                'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                'number_of_questions_true_false' => $test->total_questions_true_false,
                                'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ?? 0,
                                'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                'purchasing_type' => 'single_paper',
                                'is_previous' => Null,
                                'test_validity' => 30,
                                'image' => $test->image, 
                                'video' => $test->video,
                                'section_details' => $test->section_details,
                                'has_section' => $test->has_section,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailTestsData['test_activation_date'] = Null;
                                $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                $studentPackageDetailTestsData['test_status'] = 'pending';
                            } else {
                                $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                $studentPackageDetailTestsData['test_status'] = 'active';
                            }
                            $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                            $quetestDetails = TestDetail::where('test_id', $test->id)
            ->get()
            ->keyBy('question_id'); // map by question_id
                            $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                            
                            $questions = Question::whereIn('id',$question_ids)->get();
                            if(isset($questions) && count($questions)>0) {
                                foreach($questions as $question) {
                                    $qtdetail = $quetestDetails[$question->id] ?? null;
                                  $d =  StudentPackageTestQuestion::create([
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => Null,
                                        'student_package_test_id' => $student_package_test->id,
                                        'exam_type' => $question->exam_type,
                                        'competitive_commission_id' => $question->competitive_commission_id,
                                        'exam_category_id' => $question->exam_category_id,
                                        'competitive_topic_id' => $question->competitive_topic_id,
                                        'board_id' => $question->board_id,
                                        'grade_id' => $question->grade_id,
                                        'university_id' => $question->university_id,
                                        'course_id' => $question->course_id,
                                        'semester_id' => $question->semester_id,
                                        'subject_id' => $question->subject_id,
                                        'topic_id' => $question->topic_id,
                                        'test_level_id' => $question->test_level_id,
                                        'haveinstruction' => $question->haveinstruction ? "yes":"no",
                                        'haveoptione' => $question->haveoptione ? "yes":"no", 
                                        'havesolution' => $question->havesolution ? "yes":"no",
                                        'havepassage' => $question->havepassage ? "yes":"no",
                                        'questiontype' => $question->question_type ?? "NULL",
                                        'questionlanguage' => $question->questionlanguage =="hindi" ? "hindi" :"english",
                                        'instruction' => $question->instruction,
                                        'question' => $question->question,
                                        'passagecode' => $question->passagecode,
                                        'column1option' => $question->column1option,
                                        'column2option' => $question->column2option,
                                        'answer' => $question->answer,
                                        'answera' => $question->answera,
                                        'answerb' => $question->answerb,
                                        'answerc' => $question->answerc,
                                        'answerd' => $question->answerd,
                                        'answere' => $question->answere,
                                        'optiona' => $question->option_a,
                                        'optionb' => $question->option_b,
                                        'optionc' => $question->option_c,
                                        'optiond' => $question->option_d,
                                        'optione' => $question->option_e,
                                        'solution' => $question->solution,
                                        'passagequestiontype' => $question->passage_question_type,
                                        'answer_format' => $question->answer_format,
                                        'has_year' => $question->has_year,
                                        'year' => $question->year,
                                        "question_id"=>$question->id,
                                         'positive_mark' => $qtdetail->positive_marks ?? null,
                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                                    ]);
                                    if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                 "question_id"=>$detail->id,
                                                ]);
                                                } 
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                }
                            }

                        } elseif($student_cart->type == 'prev_single_paper') {
                            $test = Test::findOrFail($student_cart->test_id);
                            
                            $freeAttemptExists = StudentTestAttempt::where('student_id', $student->id)
                                ->where('test_id', $test->id)
                                ->where('purchase_type', 'free_test')
                                ->where('is_free_limit_use', 1)
                                ->exists();
                                
                            if($freeAttemptExists && $test->testmode == "free") {
                                $cost = $test->cost_after_free_limit;
                                $discount = $test->cost_discount_after_free_limit;
                                $cost_after_discount = $test->cost_after_free_limit_discount;
                                $testmode = "paid";
                            }
                            else
                            {
                                $cost = $test->cost;
                                $discount = $test->discount;
                                $cost_after_discount = $test->cost_after_discount;
                                $testmode = $test->testmode;
                            }
                            
                             $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                        'student_id'    => $student->id,
                                         'package_id' => $studentpackage->id,
                                        'purchase_type' => $student_cart->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0;
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                       $test->number_of_re_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $test->number_of_re_attempt_allowed;
                                    
                                    $attempt->save();
                            
                           
                            
                            $studentPackageDetailTestsData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'studentpackagedetail_id' => Null,
                                'test_language' => $test->testlanguage,
                                'purchase_type' => $student_cart->type,
                                'paper_type' => $test->paper_type,
                                'previous_year' => $test->previous_year,
                                'exam_type' => $test->exam_type,
                                'year' => $test->year,
                                'competitive_commission_id' => $test->competitive_commission_id,
                                'exam_category_id' => $test->exam_category_id,
                                'competitive_topic_ids' => $test->competitive_topic_ids,
                                'board_id' => $test->board_id,
                                'grade_id' => $test->grade_id,
                                'university_id' => $test->university_id,
                                'course_id' => $test->course_id,
                                'semester_id' => $test->semester_id,
                                'questioncategory' => $test->questioncategory,
                                'subject_id' => $test->subject_id,
                                'testpackage_id' => Null,
                                'test_series_id' => Null,
                                'test_id' => $test->id,
                                'name' => $test->name,
                                'duration' => $test->duration,
                                'test_level_id' => $test->test_level_id,
                                'total_questions' => $test->total_questions,
                                'total_marks' => $test->total_marks,
                                'test_instruction_id' => $test->test_instruction_id,
                                'result_date_time' => $test->resultdatetime,
                                'test_solution_url' => $test->testsolutionurl,
                                'test_result_system' => $test->test_result_system,
                                'testmode' => $testmode,
                                'cost' => $cost,
                                'discount' => $discount,
                                'cost_after_discount' => $cost_after_discount,
                                'pdf_cost' => $test->pdf_cost,
                                'pdf' => $test->generate_pdf,
                                'security_mode' => $test->securitymode,
                                'question_shuffling' => $test->questionshuffling,
                                're_attempt_allowed' => $test->number_of_re_attempt_allowed > 0 ? "yes" : "no",
                                're_attempt_number' => $test->number_of_re_attempt_allowed,
                                'calculator_allowed' => $test->calculatorallowed,
                                'equation_from_browser' => $test->equationfrombrowser,
                                'has_negative_marks' => $test->has_negative_marks,
                                'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",
                                'number_of_questions_mcq' => $test->total_questions_mcq,
                                'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                'number_of_questions_mca' => $test->total_questions_mca,
                                'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                'number_of_questions_passage' => $test->total_questions_passage,
                                'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                'number_of_questions_true_false' => $test->total_questions_true_false,
                                'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank,
                                'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                'purchasing_type' => 'single_paper',
                                'is_previous' => Null,
                                'test_validity' => 30,
                                'image' => $test->image,
                                'video' => $test->video,
                                'section_details' => $test->section_details,
                                'has_section' => $test->has_section,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailTestsData['test_activation_date'] = Null;
                                $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                $studentPackageDetailTestsData['test_status'] = 'pending';
                            } else {
                                $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                $studentPackageDetailTestsData['test_status'] = 'active';
                            }
                            $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                            $quetestDetails = TestDetail::where('test_id', $test->id)
            ->get()
            ->keyBy('question_id'); // map by question_id
                            $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                            
                            $questions = Question::whereIn('id',$question_ids)->get();
                            
                            if(isset($questions) && count($questions)>0) {
                                foreach($questions as $question) {
                                    $qtdetail = $quetestDetails[$question->id] ?? null;
                                  $d =  StudentPackageTestQuestion::create([
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => Null,
                                        'student_package_test_id' => $student_package_test->id,
                                        'exam_type' => $question->exam_type,
                                        'competitive_commission_id' => $question->competitive_commission_id,
                                        'exam_category_id' => $question->exam_category_id,
                                        'competitive_topic_id' => $question->competitive_topic_id,
                                        'board_id' => $question->board_id,
                                        'grade_id' => $question->grade_id,
                                        'university_id' => $question->university_id,
                                        'course_id' => $question->course_id,
                                        'semester_id' => $question->semester_id,
                                        'subject_id' => $question->subject_id,
                                        'topic_id' => $question->topic_id,
                                        'test_level_id' => $question->test_level_id,
                                        'haveinstruction' => $question->haveinstruction,
                                        'haveoptione' => $question->haveoptione,
                                        'havesolution' => $question->havesolution,
                                        'havepassage' => $question->havepassage,
                                        'questiontype' => $question->question_type,
                                        'questionlanguage' => $question->questionlanguage,
                                        'instruction' => $question->instruction,
                                        'question' => $question->question,
                                        'passagecode' => $question->passagecode,
                                        'column1option' => $question->column1option,
                                        'column2option' => $question->column2option,
                                        'answer' => $question->answer,
                                        'answera' => $question->answera,
                                        'answerb' => $question->answerb,
                                        'answerc' => $question->answerc,
                                        'answerd' => $question->answerd,
                                        'answere' => $question->answere,
                                        'optiona' => $question->option_a,
                                        'optionb' => $question->option_b,
                                        'optionc' => $question->option_c,
                                        'optiond' => $question->option_d,
                                        'optione' => $question->option_e,
                                        'solution' => $question->solution,
                                        'passagequestiontype' => $question->passage_question_type,
                                        'answer_format' => $question->answer_format,
                                        'has_year' => $question->has_year,
                                        'year' => $question->year,
                                        "question_id"=>$question->id,
                                         'positive_mark' => $qtdetail->positive_marks ?? null,
                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                                    ]);
                                    if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                }
                            }
                        } elseif($student_cart->type == 'prev_single_paper_pdf') {
                            $test = Test::findOrFail($student_cart->test_id);
                            $freeAttemptExists = StudentTestAttempt::where('student_id', $student->id)
                                ->where('test_id', $test->id)
                                ->where('purchase_type', 'free_test')
                                ->where('is_free_limit_use', 1)
                                ->exists();
                            
                            if($freeAttemptExists && $test->testmode == "free") {
                                $cost = $test->cost_after_free_limit;
                                $discount = $test->cost_discount_after_free_limit;
                                $cost_after_discount = $test->cost_after_free_limit_discount;
                                $testmode = "paid";
                            }
                            else
                            {
                                $cost = $test->cost;
                                $discount = $test->discount;
                                $cost_after_discount = $test->cost_after_discount;
                                $testmode = $test->testmode;
                            }
                        
                             $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                        'student_id'    => $student->id,
                                         'package_id' => $studentpackage->id,
                                        'purchase_type' => $student_cart->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0;
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                       $test->number_of_re_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $test->number_of_re_attempt_allowed;
                                    
                                    $attempt->save();
                            
                            
                            $studentPackageDetailTestsData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'studentpackagedetail_id' => Null,
                                'test_language' => $test->testlanguage,
                                'purchase_type' => $student_cart->type,
                                'paper_type' => $test->paper_type,
                                'previous_year' => $test->previous_year,
                                'exam_type' => $test->exam_type,
                                'year' => $test->year,
                                'competitive_commission_id' => $test->competitive_commission_id,
                                'exam_category_id' => $test->exam_category_id,
                                'competitive_topic_ids' => $test->competitive_topic_ids,
                                'board_id' => $test->board_id,
                                'grade_id' => $test->grade_id,
                                'university_id' => $test->university_id,
                                'course_id' => $test->course_id,
                                'semester_id' => $test->semester_id,
                                'questioncategory' => $test->questioncategory,
                                'subject_id' => $test->subject_id,
                                'testpackage_id' => Null,
                                'test_series_id' => Null,
                                'test_id' => $test->id,
                                'name' => $test->name,
                                'duration' => $test->duration,
                                'test_level_id' => $test->test_level_id,
                                'total_questions' => $test->total_questions,
                                'total_marks' => $test->total_marks,
                                'test_instruction_id' => $test->test_instruction_id,
                                'result_date_time' => $test->resultdatetime,
                                'test_solution_url' => $test->testsolutionurl,
                                'test_result_system' => $test->test_result_system,
                                'testmode' => $testmode,
                                 'cost' => $cost,
                                'discount' => $discount,
                                'cost_after_discount' => $cost_after_discount,
                                'pdf_cost' => $test->pdf_cost,
                                'pdf' => $test->generate_pdf,
                                'security_mode' => $test->securitymode,
                                'question_shuffling' => $test->questionshuffling,
                                're_attempt_allowed' => $test->number_of_re_attempt_allowed > 0 ? "yes" : "no",
                                're_attempt_number' => $test->number_of_re_attempt_allowed,
                                'calculator_allowed' => $test->calculatorallowed,
                                'equation_from_browser' => $test->equationfrombrowser,
                                'has_negative_marks' => $test->has_negative_marks,
                                // 'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",,
                                'number_of_questions_mcq' => $test->total_questions_mcq,
                                'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                'number_of_questions_mca' => $test->total_questions_mca,
                                'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                'number_of_questions_passage' => $test->total_questions_passage,
                                'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                'number_of_questions_true_false' => $test->total_questions_true_false,
                                'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank,
                                'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                'purchasing_type' => 'single_paper',
                                'is_previous' => Null,
                                'test_validity' => 30,
                                'image' => $test->image,
                                'video' => $test->video,
                                'section_details' => $test->section_details,
                                'has_section' => $test->has_section,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailTestsData['test_activation_date'] = Null;
                                $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                $studentPackageDetailTestsData['test_status'] = 'pending';
                            } else {
                                $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                $studentPackageDetailTestsData['test_status'] = 'active';
                            }
                            $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                            $quetestDetails = TestDetail::where('test_id', $test->id)
            ->get()
            ->keyBy('question_id'); // map by question_id
                            
                            $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                            $questions = Question::whereIn('id',$question_ids)->get();
                            if(isset($questions) && count($questions)>0) {
                                foreach($questions as $question) {
                                    $qtdetail = $quetestDetails[$question->id] ?? null;
                                    StudentPackageTestQuestion::create([
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => Null,
                                        'student_package_test_id' => $student_package_test->id,
                                        'exam_type' => $question->exam_type,
                                        'competitive_commission_id' => $question->competitive_commission_id,
                                        'exam_category_id' => $question->exam_category_id,
                                        'competitive_topic_id' => $question->competitive_topic_id,
                                        'board_id' => $question->board_id,
                                        'grade_id' => $question->grade_id,
                                        'university_id' => $question->university_id,
                                        'course_id' => $question->course_id,
                                        'semester_id' => $question->semester_id,
                                        'subject_id' => $question->subject_id,
                                        'topic_id' => $question->topic_id,
                                        'test_level_id' => $question->test_level_id,
                                        'haveinstruction' => $question->haveinstruction,
                                        'haveoptione' => $question->haveoptione,
                                        'havesolution' => $question->havesolution,
                                        'havepassage' => $question->havepassage,
                                        'questiontype' => $question->question_type,
                                        'questionlanguage' => $question->questionlanguage,
                                        'instruction' => $question->instruction,
                                        'question' => $question->question,
                                        'passagecode' => $question->passagecode,
                                        'column1option' => $question->column1option,
                                        'column2option' => $question->column2option,
                                        'answer' => $question->answer,
                                        'answera' => $question->answera,
                                        'answerb' => $question->answerb,
                                        'answerc' => $question->answerc,
                                        'answerd' => $question->answerd,
                                        'answere' => $question->answere,
                                        'optiona' => $question->option_a,
                                        'optionb' => $question->option_b,
                                        'optionc' => $question->option_c,
                                        'optiond' => $question->option_d,
                                        'optione' => $question->option_e,
                                        'solution' => $question->solution,
                                        'passagequestiontype' => $question->passage_question_type,
                                        'answer_format' => $question->answer_format,
                                        'has_year' => $question->has_year,
                                        'year' => $question->year,
                                        "question_id"=>$question->id,
                                         'positive_mark' => $qtdetail->positive_marks ?? null,
                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                                    ]);
                                    if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                }
                            }
                        } elseif ($student_cart->type == 'prev_package') {

                        } elseif ($student_cart->type == 'prev_series') {
                    $series = PreviousYearTestSeries::findOrFail($student_cart->test_id);
                            $studentPackageDetailData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'test_series_id' => $series->id,
                                'testpackage_id' => Null,
                                'package_type' => $series->test_type,
                                'package_language' => $series->language,
                                'exam_type' => 'category_wise',
                                'university_id' => Null,
                                'course_id' => Null,
                                'semester_id' => Null,
                                'board_id' => Null,
                                'grade_id' => Null,
                                'competitive_commission_id' => $series->competitive_commission_id,
                                'exam_category_id' => $series->exam_category_id,
                                // 'test_series_category_id' => $series->test_series_category_id,
                                'package_name' => $series->name,
                                'package_description' => $series->description,
                                'package_cost' => $series->cost,
                                'package_discount' => $series->discount,
                                'package_discount_amount' => $series->cost - $series->cost_after_discount,
                                'package_cost_after_discount' => $series->cost_after_discount,
                                'total_number_of_tests' => $series->total_number_of_tests,
                                'number_of_attempt_allowed' => $series->number_of_attempt_allowed,
                                'reshuffle_allowed' => $series->reshuffle_allowed,
                                'package_validity' => $series->validity,
                                'data_details' => $series->test_series_details,
                            );
                            if($request->payment_method == 'online') {
                                $studentPackageDetailData['package_activation_date'] = Null;
                                $studentPackageDetailData['package_expiry_date'] = Null;
                                $studentPackageDetailData['package_status'] = 'pending';
                            } else {
                                $studentPackageDetailData['package_activation_date'] = now()->toDateString();
                                $studentPackageDetailData['package_expiry_date'] = now()->addDay($series->validity)->toDateString();
                                $studentPackageDetailData['package_status'] = 'active';
                            }
                            $studentpackagedetail = Studentpackagedetail::create($studentPackageDetailData);
                            if(isset($series->test_series_details) && count($series->test_series_details) > 0) {
                                foreach($series->test_series_details as $test_series_detail) {
                                    
                                    
                                    $test = Test::findOrFail($test_series_detail->test_id);
                                    
                                    $attempt = StudentTestAttempt::firstOrNew([
                                        'test_id'       => $test->id,
                                        'package_id'    => $studentpackage->id,
                                        'student_id'    => $student->id,
                                        'purchase_type' => $student_cart->type,
                                    ]);
                                    
                                    if (! $attempt->exists) {
                                        $attempt->attempted_number = 0; 
                                    }
                                    
                                    $attempt->re_attempt_allowed =
                                        $series->number_of_attempt_allowed > 0 ? 'yes' : 'no';
                                    
                                    $attempt->re_attempt_number =
                                        $series->number_of_attempt_allowed;
                                    
                                    $attempt->save();
                                    
                                    $studentPackageDetailTestsData = array(
                                        'student_id' => $student->id,
                                        'studentpackage_id' => $studentpackage->id,
                                        'studentpackagedetail_id' => $studentpackagedetail->id,
                                        'test_language' => $test->language,
                                        'purchase_type' => $student_cart->type,
                                        'paper_type' => $test->paper_type,
                                        'exam_type' => $test->exam_type,
                                        'year' => $test->year,
                                        'competitive_commission_id' => $test->competitive_commission_id,
                                        'exam_category_id' => $test->exam_category_id,
                                        'competitive_topic_ids' => $test->competitive_topic_ids,
                                        'board_id' => $test->board_id,
                                        'grade_id' => $test->grade_id,
                                        'university_id' => $test->university_id,
                                        'course_id' => $test->course_id,
                                        'semester_id' => $test->semester_id,
                                        'questioncategory' => $test->questioncategory,
                                        'subject_id' => $test->subject_id,
                                        'testpackage_id' => Null,
                                        'test_series_id' => $series->id,
                                        'test_id' => $test_series_detail->test_id,
                                        'name' => $test->name,
                                        'duration' => $test->duration,
                                        'test_level_id' => $test->test_level_id,
                                        'total_questions' => $test->total_questions,
                                        'total_marks' => $test->total_marks,
                                        'test_instruction_id' => $test->test_instruction_id,
                                        'result_date_time' => $test->resultdatetime, 
                                        'test_solution_url' => $test->testsolutionurl,
                                        'test_result_system' => $test->test_result_system,
                                        'testmode' => $test->testmode,
                                        'cost' => $test->cost,
                                        'discount' => $test->discount,
                                        'cost_after_discount' => $test->cost_after_discount,
                                        'pdf_cost' => $test->pdf_cost,
                                        'pdf' => $test->generate_pdf,
                                        'security_mode' => $test->securitymode,
                                        'question_shuffling' => $test->questionshuffling,
                                        
                                        're_attempt_allowed' => $series->number_of_attempt_allowed > 0  ? "yes" : "no",
                                        're_attempt_number' => $series->number_of_attempt_allowed ?? 0,
                                        
                                        //'re_attempt_allowed' => $test->reattempt,
                                        //'re_attempt_number' => $test->reattemptnumber,
                                        'calculator_allowed' => $test->calculatorallowed,
                                        'equation_from_browser' => $test->equationfrombrowser,
                                        'has_negative_marks' => $test->has_negative_marks,
                                         'question_type_mcq' => $test->total_questions_mcq ? "yes" : "no",
                                        'number_of_questions_mcq' => $test->total_questions_mcq,
                                        'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                                        'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                                        'question_type_mca' => $test->total_questions_mca ? "yes" : "no",
                                        'number_of_questions_mca' => $test->total_questions_mca,
                                        'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                                        'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                                        'question_type_digit_numeric' => $test->total_questions_digit_numeric ? "yes" : "no",
                                        'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                                        'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                                        'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                                        'question_type_passage' => $test->total_questions_passage ? "yes" : "no",
                                        'number_of_questions_passage' => $test->total_questions_passage,
                                        'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                                        'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                                        'question_type_reasoning' => $test->total_questions_reasoning ? "yes" : "no",
                                        'number_of_questions_reasoning' => $test->total_questions_reasoning,
                                        'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                                        'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                                        'question_type_true_false' => $test->total_questions_true_false ? "yes" : "no",
                                        'number_of_questions_true_false' => $test->total_questions_true_false,
                                        'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                                        'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                                        'question_type_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ? "yes" : "no",
                                        'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank,
                                        'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                                        'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                                        'purchasing_type' => 'package_wise',
                                        'is_previous' => $test_series_detail->is_previous,
                                        'test_validity' => 30,
                                        'image' => $test->image,
                                        'video' => $test->video,
                                        'section_details' => $test->section_details,
                                        'has_section' => $test->has_section,x
                                    );
                                    if($request->payment_method == 'online') {
                                        $studentPackageDetailTestsData['test_activation_date'] = Null;
                                        $studentPackageDetailTestsData['test_expiry_date'] = Null;
                                        $studentPackageDetailTestsData['test_status'] = 'pending';
                                    } else {
                                        $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                                        $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                                        $studentPackageDetailTestsData['test_status'] = 'active';
                                    }
                                    $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
                                    
                                    $quetestDetails = TestDetail::where('test_id', $test->id)
            ->get()
            ->keyBy('question_id'); // map by question_id
                                    
                                    $question_ids = TestDetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                                       $questions = Question::whereIn('id',$question_ids)->get();
                                    if(isset($questions) && count($questions)>0) {
                                        foreach($questions as $question) {
                                            $qtdetail = $quetestDetails[$question->id] ?? null;
                                          $d =  StudentPackageTestQuestion::create([
                                                'student_id' => $student->id,
                                                'studentpackage_id' => $studentpackage->id,
                                                'studentpackagedetail_id' => $studentpackagedetail->id,
                                                'student_package_test_id' => $student_package_test->id,
                                                'exam_type' => $question->exam_type,
                                                'competitive_commission_id' => $question->competitive_commission_id,
                                                'exam_category_id' => $question->exam_category_id,
                                                'competitive_topic_id' => $question->competitive_topic_id,
                                                'board_id' => $question->board_id,
                                                'grade_id' => $question->grade_id,
                                                'university_id' => $question->university_id,
                                                'course_id' => $question->course_id,
                                                'semester_id' => $question->semester_id,
                                                'subject_id' => $question->subject_id,
                                                'topic_id' => $question->topic_id,
                                                'test_level_id' => $question->test_level_id,
                                                'haveinstruction' => $question->has_instruction,
                                                'haveoptione' => $question->has_option_e,
                                                'havesolution' => $question->has_solution,
                                                'havepassage' => $question->havepassage ?? "no",
                                                'questiontype' => $question->question_type,
                                                'questionlanguage' => $question->language,
                                                'instruction' => $question->instruction,
                                                'question' => $question->question,
                                                'passagecode' => $question->passagecode,
                                                'column1option' => $question->column1option,
                                                'column2option' => $question->column2option,
                                                'answer' => $question->answer,
                                                'answera' => $question->answera,
                                                'answerb' => $question->answerb,
                                                'answerc' => $question->answerc,
                                                'answerd' => $question->answerd,
                                                'answere' => $question->answere,
                                                'optiona' => $question->option_a,
                                                'optionb' => $question->option_b,
                                                'optionc' => $question->option_c,
                                                'optiond' => $question->option_d,
                                                'optione' => $question->option_e,
                                                'solution' => $question->solution,
                                                'passagequestiontype' => $question->passage_question_type,
                                                'answer_format' => $question->answer_format,
                                                'has_year' => $question->has_year,
                                                'year' => $question->year,
                                                 "question_id"=>$question->id,
                                                  'positive_mark' => $qtdetail->positive_marks ?? null,
                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                                            ]);
                                            if($question->passage_question_type=="multiple_choice"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                 "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="true_false"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            if($question->passage_question_type=="reasoning_subjective"){
                                                $details = QuestionDetail::where('question_id',$question->id)->get();
                                                foreach($details as $detail){
                                                StudentPackageTestQuestionDetail::create([
                                                "student_package_test_question_id"=> $d->id,
                                                "question"=>$detail->question,
                                                "answer"=>$detail->answer,
                                                "optiona"=>$detail->option_a,
                                                "optionb"=>$detail->option_b,
                                                "optionc"=>$detail->option_c,
                                                "optiond"=>$detail->option_d,
                                                "question_id"=>$detail->id,
                                                ]);
                                                }
                                                
                                            }
                                            
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                if($request->payment_method == 'wallet') {
                    StudentCart::where('student_id',$student->id)->delete();
                    // Student Refer Start
                    if($student->referred_by) {
                        $referred_by = Student::where('referral_code',$student->referred_by)->first();
                        if($referred_by) {
                            if($student->sender_amount_status == 'pending') {
                                while(true) {
                                    $transaction_number='ONL-'.random_int(100000, 999999);
                                    if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                        break;
                                    }
                                }
                                StudentWalletHistory::create([
                                    'student_id' => $referred_by->id,
                                    'amount' => $student->sender_amount,
                                    'wallet_amount_before_transaction' => $referred_by->wallet_amount,
                                    'wallet_amount_after_transaction' => $referred_by->wallet_amount + $student->sender_amount,
                                    'transaction_number' => $transaction_number,
                                    'remark' => 'Referral Amount Credit to wallet',
                                    'transaction_status' => 'success',
                                    'transaction_approved' => 'yes',
                                ]);
                                $referred_by->update([
                                    'wallet_amount' => $referred_by->wallet_amount + $student->sender_amount,
                                ]);
                                $student->update([
                                    'sender_amount_status' => 'success',
                                ]);
                            }
                            if($student->receiver_amount_status == 'pending') {
                                while(true) {
                                    $transaction_number='ONL-'.random_int(100000, 999999);
                                    if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                        break;
                                    }
                                }
                                StudentWalletHistory::create([
                                    'student_id' => $student->id,
                                    'amount' => $student->sender_amount,
                                    'wallet_amount_before_transaction' => $student->wallet_amount,
                                    'wallet_amount_after_transaction' => $student->wallet_amount + $student->sender_amount,
                                    'transaction_number' => $transaction_number,
                                    'remark' => 'Referral Amount Credit to wallet',
                                    'transaction_status' => 'success',
                                    'transaction_approved' => 'yes',
                                ]);
                                $student->update([
                                    'wallet_amount' => $student->wallet_amount + $student->sender_amount,
                                ]);
                                $student->update([
                                    'receiver_amount_status' => 'success',
                                ]);
                            }
                        }
                    }
                    // Student Refer End
                    $mobile_message_template = MobileMessageTemplate::where('id',2)->where('status','active')->first();
                    if($mobile_message_template) {
                        
                    }
                    $email_template = EmailTemplate::where('id',2)->where('status','active')->first();
                    if($email_template) {
    
                    }
                     $user = User::where('id',2)->firstOrFail();
                     $student = Student::where('id',$student->id)->first();
                     $studentpackages = Studentpackage::where('id',$studentpackage->id)->first();
                     $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
                            'student' => $student,
                             'order' => $student_packages,
                            'type' => $student_packages->type,
                            'user' => $user,
                             'url' => config('app.url'),
                        ])->setOptions(['defaultFont' => 'sans-serif']);
                         Storage::put('invoices/invoices'.strtolower($studentpackages->order_number).'.pdf', $pdf->output());
                         $pdf_url=url('public/storage').'/invoices/invoices'.strtolower($studentpackages->order_number).'.pdf';
                         $studentpackages->update([
                            'invoice_url'=>'/invoices/invoices'.strtolower($studentpackages->order_number).'.pdf'
                         ]);
                         
                          if($coupon && $coupon->number_of_use_remaining > 0) {
    $coupon->increment('number_used');
    $coupon->decrement('number_of_use_remaining');
}
                         
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'pdf_url' => $pdf_url,
                        'payment_method' => 'wallet',
                        'package_id' => $studentpackage->id ?? null,
                        'order_number' => $order_number
                    ]);
                }else {
                    if($request->online_payment_mode == 'razorpay') {
                        $api_key = ApiKey::where('id',4)->firstOrFail();
                        $displayAmount = round($order_cost_after_gst,2) * 100;
                        $paymentOption = array(
                            'receipt' => $order_number,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'notes'=> array('key1'=> 'value3','key2'=> 'value2')
                        );
                        $api = new Api($api_key->client_key,$api_key->secret_key);
                        $paymentData = $api->order->create($paymentOption);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $studentpackage->id ?? null,
                            'payment_method' => 'razorpay',
                            'key' => $api_key->client_key,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'name' => 'ExamToaster',
                            'logo' => '',
                            "prefill"=>[
                                "name" => $student->name,
                                "email" => $student->email,
                                "contact" => $student->contact,
                            ],
                            "theme"=>[
                                "color"=>"#F37254"
                            ],
                            "order_id"=>$paymentData['id'],
                        ]);
                    } elseif($request->online_payment_mode == 'payumoney') {
                        $amount = round($order_cost_after_gst,2);
                        $payu_money_key = ApiKey::where('id',5)->firstOrFail();
                        $payu_txn_id = Str::uuid();
                        $payu_money_pinfo = 'CartPayment';
                        $payu_money_hash = hash('sha512', $payu_money_key->client_key.'|'.$payu_txn_id.'|'.$amount.'|'.$payu_money_pinfo.'|'.$student->name.'|'.$student->email.'|||||'.$order_number.'||||||'.$payu_money_key->secret_key);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $studentpackage->id ?? null,
                            'payment_method' => 'payumoney',
                            'key' => $payu_money_key->client_key,
                            'amount' => $amount,
                            'txnid' => $payu_txn_id,
                            'hash' => $payu_money_hash,
                            'name' => $student->name,
                            'email' => $student->email,
                            'mobile' => $student->contact,
                            'udf5' => $order_number,
                            'pinfo' => $payu_money_pinfo,
                        ]);
                    }elseif($request->online_payment_mode == 'ccavenue'){
                        $working_key= env('CC_AVENUE_WORKING_KEY');
                    	$access_code= env('CC_AVENUE_ACCESS_CODE');
                    	$merchant_data='';
                    	$amount = round($order_cost_after_gst,2);
                    	$requestData1 = array(
                                "tid" => now(),
                                "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                                "order_id" => $order_number,
                                "amount" => $amount, 
                                "currency" => "INR",
                                "redirect_url" => url('/api/v1/submit-order-online-payment'),
                                "cancel_url" => url('/api/v1/submit-order-online-payment'),
                                "language" => "En"
                            );
                    	foreach ($requestData1 as $key => $value){
                    		$merchant_data.=$key.'='.$value.'&';
                    	}
                    	$encrypted_data=$this->encrypt($merchant_data,$working_key); // Method for encrypting the data.
                        $production_url='https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest='.$encrypted_data.'&access_code='.$access_code;
                          DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $studentpackage->id ?? null,
                            'payment_method' => 'ccavenue',
                            'payment_url' => $production_url
                        ]);
                        
                        
                    }else if($request->online_payment_mode == 'cashfree'){
                        $api_key = ApiKey::where('id',7)->firstOrFail();
                        $curl = curl_init();
                        $amount = round($order_cost_after_gst,2);
                    $orderdata = [
                       "order_amount" => $amount, 
                       "order_currency" => "INR",  
                       "customer_details" => [
                             "customer_id" => $student->registration_number, 
                             "customer_name" => $student->name, 
                             "customer_email" => $student->email, 
                             "customer_phone" => $student->contact ?? "7607770184" 
                          ], 
                       "order_meta" => [
                                "return_url" => url('/api/v1/submit-order-online-payment-cashfree?order_id='.$order_number)
                             ] 
                    ]; 
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $studentpackage->update(['pay_transaction_number'=>json_decode($response)->order_id,'transaction_detail'=>$response,'transaction_number'=>generate_transaction_number('CASF')]);
                  DB::commit();
                  $datar = json_decode($response,true);
                 return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $studentpackage->id ?? null,
                            'payment_method' => 'cashfree',
                            'data' => ['payment_session_id'=>$datar['payment_session_id'] ?? "",'order_id'=>$datar['order_id'] ?? ""],
                        ]);
                
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'online_payment_mode' => [
                                    'Method not available',
                                ],
                            ],
                        ]);
                    }
                }
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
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
    
    public function order_invoice($order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail(['order_number','payment_status','invoice_url']);
             return response()->json([
                            'success' => true,
                            'data' => $student_package
                        ]);
        } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
        }
    }
    
    public function order()
{
    try {
        $student = Student::findOrFail(Auth::user()->id);

        $data = Studentpackage::where('student_id', $student->id)
            ->with([
                'student_package_tests:id,studentpackage_id,name'
            ])
            ->select([
                'id',
                'created_at',
                'order_number',
                'total_items',
                'order_cost',
                'order_discount',
                'total_gst_percentage',
                'order_discount_amount',
                'order_cost_after_discount',
                'order_cost_after_gst',
                'payment_method',
                'payment_status',
                'payment_approved',
                'online_payment_mode',
                'order_status',
                'invoice_url',
                'transaction_number',
                'type'
            ])
            ->latest()
            ->paginate(20);

        if ($data->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No records found',
            ], 404);
        }

        // Transform data to include paper_name
        $items = collect($data->items())->map(function ($order) {

            $testCount = $order->student_package_tests->count();

            if ($testCount === 1) {
                $order->package_title = $order->student_package_tests->first()->name;
            } elseif ($testCount > 1) {
                $order->package_title = 'Practice Test Papers';
            } else {
                $order->package_title = null;
            }

            // Optional: remove relation from response
            unset($order->student_package_tests);

            return $order;
        });

        return response()->json([
            'success' => true,
            'pagination' => [
                'current_page'   => $data->currentPage(),
                'last_page'      => $data->lastPage(),
                'per_page'       => $data->perPage(),
                'total'          => $data->total(),
                'prev_page_url'  => $data->previousPageUrl(),
                'next_page_url'  => $data->nextPageUrl(),
                'first_page_url' => $data->url(1),
                'last_page_url'  => $data->url($data->lastPage()),
            ],
            'data' => $items
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage() . ' on line ' . $ex->getLine(),
        ], 500);
    }
}

    
public function orderdetail($order_number)
{
    try {
        $student = Student::findOrFail(Auth::user()->id);

        $studentpackage = null;
        $orderType = null;
        $normalizeKey = null;

        $studentpackagedetail = [];
        $student_package_tests = [];
        $addonminute = [];

        /*
        |--------------------------------------------------------------------------
        | 1. FIND ORDER FROM RESPECTIVE TABLE
        |--------------------------------------------------------------------------
        */
        if ($studentpackage = Studentpackage::where('student_id', $student->id)->where('order_number', $order_number)->first()) {

            $orderType = $studentpackage->type;

            if (in_array($orderType, ['series', 'Test Series'])) {
                $normalizeKey = 'test-series';
            } elseif (in_array($orderType, ['single_paper', 'Single Paper'])) {
                $normalizeKey = 'single-papers';
            }

        } elseif ($studentpackage = StudentTeacherOnCallPackage::where('student_id', $student->id)->where('order_number', $order_number)->first()) {

            $orderType = 'Teacher on Call';
            $normalizeKey = 'teacher-on-call';

        } elseif ($studentpackage = InterviewMembershipStudent::where('student_id', $student->id)->where('order_number', $order_number)->first()) {

            $orderType = 'Interview Practice';
            $normalizeKey = 'interviews';

        } elseif ($studentpackage = TrainingResourceMemberShipUserModal::where('student_id', $student->id)->where('order_number', $order_number)->first()) {

            $orderType = 'Resources Membership';
            $normalizeKey = 'resources';

        } elseif ($studentpackage = LiveClassMembershipStudent::where('student_id', $student->id)->where('order_number', $order_number)->first()) {

            $orderType = 'Live Classes';
            $normalizeKey = 'live-classes';
        }

        if (!$studentpackage || !$normalizeKey) {
            return response()->json([
                'success' => false,
                'message' => 'Not Found'
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | 2. NORMALIZE ORDER (CALCULATION ONLY)
        |--------------------------------------------------------------------------
        */
        $normalized = normalizeOrder(clone $studentpackage, $normalizeKey);

        /*
        |--------------------------------------------------------------------------
        | 3. LOAD PACKAGE DETAILS
        |--------------------------------------------------------------------------
        */
        switch ($normalizeKey) {

            case 'test-series':
                $studentpackagedetail = StudentPackageResource::collection(
                    Studentpackagedetail::where('student_id', $student->id)
                        ->where('studentpackage_id', $studentpackage->id)
                        ->get()
                );

                $student_package_tests = StudentPackageTest::where('student_id', $student->id)
                    ->where('studentpackage_id', $studentpackage->id)
                    ->with('studenttests')
                    ->get();
                break;

            case 'single-papers':
                $student_package_tests = StudentPackageTest::where('student_id', $student->id)
                    ->where('studentpackage_id', $studentpackage->id)
                    ->with('studenttests')
                    ->get();

                $studentpackagedetail = StudentPackageTestResource::collection($student_package_tests);
                break;

            case 'teacher-on-call':
                $addonminute = StudentTeacherOnCallPackageExtraMinute::where(
                    'student_teacher_on_call_package_id',
                    $studentpackage->id
                )->where('payment_status', 'paid')->get();

                $studentpackagedetail =
                    \App\Http\Resources\TeacherOnCallPackageResource::collection([$studentpackage])
                        ->merge(\App\Http\Resources\TeacherOnCallPackageExtraResource::collection($addonminute));
                break;

            case 'interviews':
                $studentpackagedetail =
                    \App\Http\Resources\InterviewPackageResource::collection([$studentpackage]);
                break;

            case 'resources':
                $studentpackagedetail =
                    \App\Http\Resources\TrainingResourcePackageResource::collection([$studentpackage]);
                break;

            case 'live-classes':
                $studentpackagedetail =
                    \App\Http\Resources\LiveClassPackageResourceMain::collection([$studentpackage]);
                break;
        }

        /*
        |--------------------------------------------------------------------------
        | 4. RESPONSE (KEYS UNCHANGED)
        |--------------------------------------------------------------------------
        */
        $user = User::where('id', 2)->first();
        $gstsetting = SiteGstSetting::first();

        return response()->json([
            'success' => true,
            'orderdata' => [
                'order_type' => $orderType,
                'order_status' => $normalized->order_status,
                'order_number' => $studentpackage->order_number,
                'created_at' => $studentpackage->created_at,
                'invoice_url' => $studentpackage->invoice_url ?? null,

                'name' => $student->name,
                'add_on_min' => ($studentpackage->total_minutes ?? 0)
                    + (count($addonminute) ? $addonminute->sum('total_minutes') : 0),

                'email' => $student->email,
                'contact' => $student->contact,
                'address' => $student->address,

                'pdf_cost' => $studentpackage->pdf_cost ?? null,

                'package_cost_sum' => $normalized->order_cost
                    + (count($addonminute) ? $addonminute->sum('cost') : 0),

                'payment_method' => $studentpackage->payment_method ?? null,
                'online_payment_mode' => $studentpackage->online_payment_mode ?? null,
                'order_payment_date' => $studentpackage->order_payment_date ?? null,
                'payment_status' => $studentpackage->payment_status ?? null,

                'pre_discount_sum' => max($normalized->order_discount_amount, 0),

                'subtotal' => $normalized->order_cost_after_discount
                    + (count($addonminute) ? $addonminute->sum('cost_after_discount') : 0),

                'coupon_code' => $studentpackage->coupon_code ?? null,
                'coupon_discount' => $normalized->coupon_discount ?? 0,

                'gst_percentage' => $normalized->total_gst_percentage ?? 0,
                'gst_type' => $studentpackage->gst_type ?? null,

                'gst_amount' => (string) round(
                    $normalized->total_gst_amount
                    + (count($addonminute) ? $addonminute->sum('total_gst_amount') : 0),
                    2
                ),

                'total_amount' => (string) (
                    $normalized->order_cost_after_gst
                    + (count($addonminute) ? $addonminute->sum('order_cost_after_gst') : 0)
                ),

                'transaction_number' => $studentpackage->transaction_number ?? null,
                'invoice_number' => $studentpackage->order_number ?? null,
                'invoice_term' => $gstsetting->invoice_term,

                'studentpackagedetail' => $studentpackagedetail,
            ],
            'companydata' => [
                'company_name' => $user->company_name,
                'address' => $user->address,
                'email' => $user->email,
                'mobile_number' => $user->mobile_number,
                'state' => $user->state->name,
            ],
            'data' => StudentPackageTestResource::collection($student_package_tests)
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage() . $ex->getLine(),
        ]);
    }
}



    
    public function testpapers(Request $request) 
    { 
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $data = StudentPackageTest::where('student_id', $student->id)
    ->where('test_status', 'active')
    ->where('purchase_type', 'single_paper')
    ->when($request->search, function ($query, $search) {
        $query->where('name', 'like', '%' . $search . '%');
    })
    ->when($request->topic, function ($query, $topic) {
        $query->where('competitive_topic_ids', $topic);
    })
    ->with('studenttests')
    ->latest()
    ->paginate(10);
           $pagination = [
            'current_page' => $data->currentPage(),
            'last_page' => $data->lastPage(),
            'per_page' => $data->perPage(),
            'total' => $data->total(),
           
            'prev_page_url' => $data->previousPageUrl(),
            'next_page_url' => $data->nextPageUrl(),
            'first_page_url' => $data->url(1),
            'last_page_url' => $data->url($data->lastPage()),
        ];
             return response()->json([
                'success' => true,
                'pagination' => $pagination,
                'data' => StudentPackageTestResource::collection($data)
            ]);
        } catch (\Exception $ex) { 
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
        }
    }
    
    public function testpapersubject(){
        $data = StudentPackageTest::where('student_id',Auth::user()->id)
    ->where('test_status', 'active')
    ->where('purchase_type', 'single_paper')
    ->pluck('competitive_topic_ids')->toArray();
   $topics =  CompetitiveTopic::whereIn('id',$data)->get(['id','name']);
   
   return response()->json([
            'success' => true,
            'data' => $topics,
            'message' => 'Get successfully!'
        ], 200);  
    }
    
    public function testinstruction($test_uuid){
        
        $student = Student::findOrFail(Auth::user()->id);
        
        $student_test = StudentTest::where('test_uuid', $test_uuid)
            ->where('student_id', $student->id)
            ->where('test_status', '!=', 'submitted')
            ->firstOrFail();
        $section_info = [];
        
        $sectionDetails = null;

        if (!empty($student_test->has_section) && $student_test->has_section === "yes") {
            $sectionDetails = !empty($student_test->section_details) ? json_decode($student_test->section_details) : null;
        }
        

        elseif (isset($student_test->test) && !empty($student_test->test->has_section) && $student_test->test->has_section === "yes") {
            $sectionDetails = !empty($student_test->test->section_details) ? json_decode($student_test->test->section_details) : null;
        }

        if ($sectionDetails) {
            
        
            if ($sectionDetails && count($sectionDetails) > 0) {
                foreach ($sectionDetails as $sectionDetail) {
                    $section = [
                        'section_name' => $sectionDetail->section_name ?? "",
                        'section_instruction' => $sectionDetail->section_instruction ?? "",
                        'section_has_master_question' => $sectionDetail->section_has_master_question ?? "no"
                    ];
        
                    if ($section['section_has_master_question'] === "yes" && !empty($sectionDetail->section_question_details)) {
                        $section['master_question_details'] = [];
        
                        foreach ($sectionDetail->section_question_details as $masterDetail) {
                            $section['master_question_details'][] = [
                                'master_question_name' => $masterDetail->master_question_name ?? "",
                                'master_question_instruction' => $masterDetail->master_question_instruction ?? "",
                                
                            ];
                        }
                    }
        
                    $section_info[] = $section;
                }
            }
        }
          return response()->json([
            'success' => true,
            'instruction' => $student_test->test->test_instruction ?? "",
            'total_marks' => $student_test->total_marks ?? "",
            'time' => $student_test->duration ?? "",
            'section_info' => $section_info,
            'message' => 'Get successfully!'
        ], 200);  
    }
    
   public function starttests(Request $request, $test_uuid)
    {
        DB::beginTransaction();
        try {
            // Add start time in this function 
            // Add attempt and increment it
            $student = Student::findOrFail(Auth::user()->id);
            $student_test = StudentTest::where('test_uuid', $test_uuid)
                ->where('student_id', $student->id)
                ->where('test_status', '!=', 'submitted')
                ->firstOrFail();

            $prevYears = "";


            if (isset($student_test->test) && $student_test->test->previous_year != "") {
                $prevYears = $student_test->test->previous_year;
            }

            $total_questions = StudentTestDetail::where('student_test_id', $student_test->id)->count();

            if (!$request->page) {
                if ($student_test->test_status == 'not_started') {
                    $student_test->update([
                        'start_time' => now(),
                        'attempt_number' => (int) $student_test->attempt_number + 1,
                        'test_status' => 'started'
                    ]);
                } elseif ($student_test->test_status == 'started') {
                    if ($student_test->re_attempt_allowed == 'no') {
                        return response()->json([
                            'success' => false,
                            'message' => 'Reattempt Not Allowed'
                        ], 422);
                    } else {
                        if ($student_test->re_attempt_number > $student_test->attempt_number) {
                            $student_test->update([
                                'start_time' => now(),
                                'attempt_number' => (int) $student_test->attempt_number + 1,
                                'test_status' => 'started'
                            ]);

                            if ($student_test->question_shuffling == "yes") {
                                $student_test->update(['shuffled_question_ids' => null]);
                            }

                        } else {
                            return response()->json([
                                'success' => false,
                                'message' => 'Reattempt limit reached'
                            ], 422);
                        }
                    }





                }
            }

            $finalOrder = [];

            $hasShuffle = ($student_test->question_shuffling === "yes");
            $storedOrder = $student_test->shuffled_question_ids;

            if ($hasShuffle) {
                if (empty($storedOrder)) {
                    $finalOrder = $this->generateShuffledOrder($student_test->test, $student_test);
                    $student_test->update(['shuffled_question_ids' => json_encode($finalOrder)]);
                } else {
                    $finalOrder = array_map('intval', json_decode($storedOrder, true));
                }
            } else {
                if (!empty($storedOrder)) {
                    $finalOrder = array_map('intval', json_decode($storedOrder, true));
                } else {
                    $finalOrder = $this->generateShuffledOrder($student_test->test, $student_test);
                    $student_test->update(['shuffled_question_ids' => json_encode($finalOrder)]);
                }
            }






            /**
             * 2. FETCH ORDERED QUESTION (ONLY ONE QUERY FOR THE CURRENT PAGE)
             */
            $orderRaw = "FIELD(question_id, " . implode(',', $finalOrder) . ")";

            $student_test_details = StudentTestDetail::where('student_test_id', $student_test->id)
                ->orderByRaw($orderRaw)
                ->paginate(1);


            /**
             * 3. Log start time of current question
             */
            $current = $student_test_details->first();
            if ($current) {
                $current->update(['start_time' => now()]);
            }


            /**
             * 4. Fetch full ordered question list with statuses (avoid duplicate query logic)
             */
            $teststatus = StudentTestDetail::where('student_test_id', $student_test->id)
                ->orderByRaw($orderRaw)
                ->get([
                    'id',
                    'status',
                    'question_id',
                    'answer_given',
                    'audio_answer_given',
                    'video_answer_given',
                    'document_answer_given',
                    'image_answer_given'
                ])
                ->values()
                ->map(function ($item) use ($student_test, $finalOrder) {

                    //  Reuse getSectionInfo only once per item
                    $sectionInfo = $this->getSectionInfo($item->question_id, $student_test);

                    $item->current_section_name = $sectionInfo[0]['current_section_name'] ?? null;
                    $item->current_master_name = $sectionInfo[0]['current_master_name'] ?? null;

                    // Page number indexing
                    $index = array_search($item->question_id, $finalOrder);
                    $item->page_number = $index !== false ? $index + 1 : null;

                    return $item;
                });


            /**
             * 5. Current section name (optimized)
             */
            $section = "";

            $detailsJson = null;
            
            if ($student_test->has_section === "yes" && !empty($student_test->section_details)) {
                $detailsJson = $student_test->section_details;
            } elseif ($student_test->test->has_section === "yes" && !empty($student_test->test->section_details)) {
                $detailsJson = $student_test->test->section_details;
            }
            
            if ($detailsJson) {
                $sectionsval = json_decode($detailsJson);
                $section = $sectionsval[0]->section_name ?? "";
                
            }
            DB::commit();





            $attemptArr = collect($teststatus)
                ->where('status', 'attempted')
                ->pluck('question_id')
                ->toArray();

            // $lastAttemptedQuestionId = !empty($attemptArr) ? end($attemptArr) : null;
            $lastAttemptedQuestionId = StudentTestDetail::where('student_test_id', $student_test->id)
                ->where('status', 'attempted')
                ->orderBy('updated_at', 'desc')
                ->value('question_id');

            // ----------------------------------
            // SECTION DETAILS (DEFINE ONCE)
            // ----------------------------------
            $sectionDetails = [];
            if (!empty($student_test) && $student_test->has_section === "yes" && !empty($student_test->section_details)) {
    
                $sectionDetails = json_decode($student_test->section_details);

            } elseif (!empty($student_test->test) && $student_test->test->has_section === "yes" && !empty($student_test->test->section_details)) {
                $sectionDetails = json_decode($student_test->test->section_details);
            }

            $section_info = [];
            $attemptSectionCount = 0;
            
            $hasSectioVal =($student_test->has_section ?? null) === "yes" || ($student_test->test->has_section ?? null) === "yes";
            if ($hasSectioVal) {
                // SORT SECTIONS BY FIRST APPEARANCE IN finalOrder
                if ($sectionDetails && count($sectionDetails) > 0) {

                    foreach ($sectionDetails as $sectionDetail) {

                        $attemptMasterCount = 0;
                        $attemptedCount = 0;
                        $completedMasterCount = 0;
                        $partialMasterCount = 0;
                        $sectionarr = [
                            'section_question_id' => '',
                            'section_name' => '',
                            'section_instruction' => '',
                            'section_total_questions' => '',
                            'section_questions_to_attempt' => '',
                            'section_total_marks' => '',
                            'section_attempt_count' => 0,
                            'section_attempt_status' => 'Pending',
                            'section_master_count' => '',
                            'section_count' => '',
                            'required_section_count' => '',
                            'master_question_id' => '',
                            'master_question_name' => '',
                            'master_question_instruction' => '',
                            'master_question_total_marks' => '',
                            'master_question_total_questions' => '',
                            'master_question_questions_to_attempt' => '',
                            'master_attempt_count' => 0,
                            'master_attempt_status' => 'Pending',
                            'master_attempt_question_count' => 0,
                        ];

                        // Check master question
                        if ($sectionDetail->section_has_master_question === "yes" && !empty($sectionDetail->section_question_details)) {
                            foreach ($sectionDetail->section_question_details as $masterDetail) {



                                $matched = array_intersect($attemptArr, $masterDetail->master_question_question_ids);
                                $attemptedCount = count($matched);
                                if ($attemptedCount > 0) {
                                    $attemptMasterCount++;
                                }
                                if ($attemptedCount >= $masterDetail->master_question_questions_to_attempt) {
                                    $completedMasterCount++;

                                } elseif ($attemptedCount > 0) {
                                    $partialMasterCount++;
                                }

                                if (isset($student_test_details->first()->question_id) && in_array($student_test_details->first()->question_id, $masterDetail->master_question_question_ids)) {
                                    $questionBelongsToThisSection = true;
                                    $sectionarr['master_question_name'] = $masterDetail->master_question_name ?? '';
                                    $sectionarr['master_question_instruction'] = $masterDetail->master_question_instruction ?? '';
                                    $sectionarr['master_question_id'] = $student_test_details->first()->question_id;
                                    $sectionarr['master_question_total_marks'] = $masterDetail->master_question_total_marks ?? '';
                                    $sectionarr['master_question_total_questions'] = $masterDetail->master_question_total_questions ?? '';
                                    $sectionarr['master_question_questions_to_attempt'] = $masterDetail->master_question_questions_to_attempt ?? '';

                                    $sectionarr['master_attempt_status'] = ($attemptedCount == $masterDetail->master_question_questions_to_attempt) ? 'Completed' : 'Pending';

                                    $sectionarr['master_attempt_question_count'] = $attemptedCount;
                                    break; // Assuming one match is enough
                                }
                            }
                            $sectionarr['master_attempt_count'] = $attemptMasterCount;

                            $requiredMasters = $sectionDetail->section_questions_to_attempt ?? count($sectionDetail->section_question_details);

                            if ($completedMasterCount == $requiredMasters) {
                                $sectionarr['section_attempt_status'] = 'Completed';
                            } elseif ($partialMasterCount > 0 || $completedMasterCount > 0) {
                                $sectionarr['section_attempt_status'] = 'Under Attempt';
                            } else {
                                $sectionarr['section_attempt_status'] = 'Pending';
                            }


                            $matchedSection = array_intersect($attemptArr, $sectionDetail->section_question_ids ?? []);
                            if ($matchedSection > 0) {
                                $attemptSectionCount++;
                            }
                            //$attemptedCount = count($matchedSection);
                            $sectionarr['section_attempt_count'] = $attemptSectionCount;
                        } else {

                            $sectionQids = $sectionDetail->section_question_ids ?? [];

                            $attemptedCount = count(array_intersect(
                                $attemptArr,
                                $sectionQids
                            ));

                            $requiredQuestions = $sectionDetail->section_questions_to_attempt
                                ?? count($sectionQids);

                            if ($attemptedCount >= $requiredQuestions) {
                                $sectionarr['section_attempt_status'] = 'Completed';
                            } elseif ($attemptedCount > 0) {
                                $sectionarr['section_attempt_status'] = 'Under Attempt';
                            } else {
                                $sectionarr['section_attempt_status'] = 'Pending';
                            }
                        }



                        // Check regular section question
                        if (isset($student_test_details->first()->question_id) && in_array($student_test_details->first()->question_id, $sectionDetail->section_question_ids)) {
                            $sectionarr['section_name'] = $sectionDetail->section_name ?? '';
                            $sectionarr['section_question_id'] = $student_test_details->first()->question_id;
                            $sectionarr['section_instruction'] = $sectionDetail->section_instruction ?? '';

                            $sectionarr['section_total_questions'] = $sectionDetail->section_total_questions ?? '';
                            $sectionarr['section_total_marks'] = $sectionDetail->section_total_marks ?? '';
                            $sectionarr['section_questions_to_attempt'] = $sectionDetail->section_questions_to_attempt ?? '';
                            $sectionarr['section_master_count'] = $sectionDetail->section_has_master_question == "yes" ? $sectionDetail->section_master_question_count : 0;


                        }
                        $sectionarr['section_count'] = count($sectionDetails) ?? 0;
                        $sectionarr['required_section_count'] = $requiredMasters ?? 0;
                        // Only add to result if any relevant info is found
                        if (!empty($sectionarr['section_name']) || !empty($sectionarr['master_question_name'])) {
                            $section_info[] = $sectionarr;
                        }

                    }

                }
            }

            $question_attempted_status = "";
            /****************New code *****************/
            if ($student_test && isset($student_test->test) && $student_test->test->has_section == "yes") {

                if ($sectionDetails && count($sectionDetails) > 0) {
                    foreach ($sectionDetails as $sectionDetail) {
                        $attemptedMasterCount = 0;
                        $completedMasterCount = 0;
                        $current_master_status = 'Pending';
                        $questionBelongsToThisSection = false;
                        $currentMasterKey = null;

                        // SECTION WITH MASTER QUESTIONS
                        if ($sectionDetail->section_has_master_question === "yes" && !empty($sectionDetail->section_question_details)) {

                            // Step 1: Identify which master this question belongs to
                            foreach ($sectionDetail->section_question_details as $index => $masterDetail) {
                                if (isset($student_test_details->first()->question_id) && in_array($student_test_details->first()->question_id, $masterDetail->master_question_question_ids)) {
                                    $questionBelongsToThisSection = true;
                                    $currentMasterKey = $index;
                                }
                            }

                            // Step 2: Count attempted/complete masters (excluding current)
                            foreach ($sectionDetail->section_question_details as $index => $masterDetail) {
                                $matched = array_intersect($attemptArr, $masterDetail->master_question_question_ids);
                                $attemptedCount = count($matched);

                                if ($index != $currentMasterKey) {
                                    if ($attemptedCount > 0) {
                                        $attemptedMasterCount++;
                                    }
                                    if ($attemptedCount >= $masterDetail->master_question_questions_to_attempt) {
                                        $completedMasterCount++;
                                    }
                                } else {
                                    $current_master_status = ($attemptedCount == $masterDetail->master_question_questions_to_attempt)
                                        ? 'Completed'
                                        : ($attemptedCount > 0 ? 'Under Attempt' : 'Pending');
                                }
                            }

                            // Step 3: Required masters to attempt
                            $requiredMasters = $sectionDetail->section_questions_to_attempt ?? count($sectionDetail->section_question_details);
                            $section_attempt_status = ($attemptedMasterCount >= $requiredMasters) ? 'Completed' : 'Pending';
                        }

                        // SECTION WITHOUT MASTER QUESTIONS
                        else {
                            if (isset($sectionDetail->section_question_ids) && in_array($student_test_details->first()->question_id, $sectionDetail->section_question_ids)) {
                                $questionBelongsToThisSection = true;
                            }

                            $matchedSection = array_intersect($attemptArr, $sectionDetail->section_question_ids ?? []);
                            $attemptedCount = count($matchedSection);

                            $requiredQuestions = $sectionDetail->section_questions_to_attempt ?? count($sectionDetail->section_question_ids ?? []);
                            $section_attempt_status = ($attemptedCount >= $requiredQuestions) ? 'Completed' : 'Pending';
                            // 🔒 HARD BLOCK: stop extra attempts in section without master
                            if (
                                in_array($student_test_details->first()->question_id, $sectionDetail->section_question_ids ?? []) &&
                                $attemptedCount >= $requiredQuestions &&
                                !in_array($student_test_details->first()->question_id, $attemptArr)
                            ) {
                                $question_attempted_status = 'not_attempted';
                                break;
                            }

                        }

                        //  FINAL DECISION POINT: Should this question be skipped?
                        if ($questionBelongsToThisSection) {

                            // 1. Section level check (max masters already attempted)
                            if ($section_attempt_status === 'Completed') {
                                $question_attempted_status = 'not_attempted';
                            }

                            // 2. Master-level check: too many questions already attempted in current master
                            if ($sectionDetail->section_has_master_question === "yes" && isset($currentMasterKey)) {
                                $currentMasterDetail = $sectionDetail->section_question_details[$currentMasterKey] ?? null;

                                if ($currentMasterDetail) {
                                    $matchedInCurrentMaster = array_intersect($attemptArr, $currentMasterDetail->master_question_question_ids);
                                    $attemptedInCurrentMaster = count($matchedInCurrentMaster);
                                    $allowedInCurrentMaster = $currentMasterDetail->master_question_questions_to_attempt;

                                    // If current question is not already attempted and limit is reached
                                    if (
                                        $attemptedInCurrentMaster >= $allowedInCurrentMaster &&
                                        !in_array($student_test_details->first()->question_id, $matchedInCurrentMaster)
                                    ) {
                                        $question_attempted_status = 'not_attempted';
                                    }
                                }
                            }

                            // 
                            break;
                        }
                    }
                }
            }


            // Custom pagination array
            $pagination = [
                'current_page' => $student_test_details->currentPage(),
                'last_page' => $student_test_details->lastPage(),
                'per_page' => $student_test_details->perPage(),
                'total' => $student_test_details->total(),

                'prev_page_url' => $student_test_details->previousPageUrl(),
                'next_page_url' => $student_test_details->nextPageUrl(),
                'first_page_url' => $student_test_details->url(1),
                'last_page_url' => $student_test_details->url($student_test_details->lastPage()),
            ];
            
            
            $section_details_json = [];


            if (!empty($student_test->section_details)) {
                $section_details_json = json_decode($student_test->section_details, true); 
            
            
            } elseif (!empty($student_test->test->section_details)) {
                $section_details_json = json_decode($student_test->test->section_details, true); 
            }

           

            $keysToRemove = ['section_question_ids', 'section_question_details'];  // keys to remove

            $filteredSections = collect($section_details_json)->map(function ($section) use ($keysToRemove) {
                return collect($section)->except($keysToRemove)->toArray();
            });

            $qtype = $student_test_details->first()->questiontype ?? "";
            $qsubCount = isset($student_test_details->first()->student_test_detail_questions) ? $student_test_details->first()->student_test_detail_questions->count() : 0;

            $questionPageMap = [];
            foreach ($teststatus as $index => $item) {
                $questionPageMap[$item->question_id] = $index + 1;
            }

            // ==============================
// INIT (FIXED NEXT QUESTION LOGIC)
// ==============================
            $completed_section_name = null;
            $completed_master_name = null;
            $nextQuestionPage = null;
$justCompletedMaster = false; // ✅ ADD THIS

            /*
            |--------------------------------------------------------------------------
            | FIND LAST ATTEMPTED MASTER INDEX
            |--------------------------------------------------------------------------
            */
            $lastMasterIndex = null;

            if ($lastAttemptedQuestionId && !empty($sectionDetails)) {
                foreach ($sectionDetails as $sDetail) {
                    if (
                        $sDetail->section_has_master_question === "yes" &&
                        !empty($sDetail->section_question_details)
                    ) {
                        foreach ($sDetail->section_question_details as $mIndex => $mDetail) {
                            if (in_array($lastAttemptedQuestionId, $mDetail->master_question_question_ids)) {
                                $lastMasterIndex = $mIndex;
                                break 2; // exit both loops
                            }
                        }
                    }
                }
            }

            if (
                $student_test &&
                isset($student_test->test) &&
                $student_test->test->has_section === "yes" &&
                !empty($sectionDetails)
            ) {

                foreach ($sectionDetails as $sectionDetail) {

                    // ==================================================
                    // SECTION WITH MASTER QUESTIONS
                    // ==================================================
                    if (
                        $sectionDetail->section_has_master_question === "yes" &&
                        !empty($sectionDetail->section_question_details)
                    ) {

                        // ---------- 1. COUNT COMPLETED MASTERS ----------
                        $completedMasters = 0;

                        foreach ($sectionDetail->section_question_details as $masterDetail) {
                            $matched = array_intersect(
                                $attemptArr,
                                $masterDetail->master_question_question_ids
                            );

                            if (count($matched) >= $masterDetail->master_question_questions_to_attempt) {
                                $completedMasters++;
                            }
                        }

                        $requiredMasters = $sectionDetail->section_questions_to_attempt
                            ?? count($sectionDetail->section_question_details);

                        // ---------- 2. SECTION COMPLETED → SKIP ----------
                        if ($completedMasters >= $requiredMasters) {
    if (!$completed_section_name) {
        $completed_section_name = $sectionDetail->section_name ?? null;
    }
    continue;
}


                        // ---------- 3. PICK NEXT QUESTION (NO GOING BACK) ----------
                        foreach ($sectionDetail->section_question_details as $index => $masterDetail) {

                            // 🚫 DO NOT GO BACK TO PREVIOUS MASTERS
                            if ($lastMasterIndex !== null && $index < $lastMasterIndex) {
                                continue;
                            }

                            $matched = array_intersect(
                                $attemptArr,
                                $masterDetail->master_question_question_ids
                            );

                            // MASTER COMPLETED → SKIP
                            if (count($matched) >= $masterDetail->master_question_questions_to_attempt) {
                                continue;
                            }

                            // MASTER COMPLETION NAME
                            if (
                                $lastAttemptedQuestionId &&
                                in_array($lastAttemptedQuestionId, $masterDetail->master_question_question_ids) &&
                                count($matched) >= $masterDetail->master_question_questions_to_attempt &&
                                !$justCompletedMaster
                            ) {
                                $completed_master_name = $masterDetail->master_question_name ?? null;
                                $completed_section_name = $sectionDetail->section_name ?? null;
                                $justCompletedMaster = true;
                            }

                            // FIRST ALLOWED QUESTION ONLY
                            foreach ($masterDetail->master_question_question_ids as $qid) {
                                if (!in_array($qid, $attemptArr)) {
                                    $nextQuestionPage = $questionPageMap[$qid] ?? null;
                                    break 3; // EXIT ALL LOOPS
                                }
                            }
                        }
                    }

                    // ==================================================
                    // SECTION WITHOUT MASTER QUESTIONS
                    // ==================================================
                    else {

                        $sectionQids = $sectionDetail->section_question_ids ?? [];

                        $matched = array_intersect($attemptArr, $sectionQids);
                        $attemptedCount = count($matched);

                        $required = $sectionDetail->section_questions_to_attempt
                            ?? count($sectionQids);

                        // ---------- SECTION COMPLETE ----------
                        if (
                            $lastAttemptedQuestionId &&
                            in_array($lastAttemptedQuestionId, $sectionQids) &&
                            $attemptedCount == $required
                        ) {
                            $completed_section_name = $sectionDetail->section_name ?? null;
                        }

                        // 🚫 STOP NAVIGATION IF LIMIT REACHED
                        if ($attemptedCount >= $required) {
                            continue;
                        }

                        // PICK NEXT QUESTION
                        foreach ($sectionQids as $qid) {
                            if (!in_array($qid, $attemptArr)) {
                                $nextQuestionPage = $questionPageMap[$qid] ?? null;
                                break 2;
                            }
                        }

                    }
                }
            }

            // ==============================
            // CHECK: ALL SECTIONS COMPLETED ?
            // ==============================
            $allSectionsCompleted = true;

            foreach ($sectionDetails as $sectionDetail) {

                if (
                    $sectionDetail->section_has_master_question === "yes" &&
                    !empty($sectionDetail->section_question_details)
                ) {

                    $requiredMasters = $sectionDetail->section_questions_to_attempt
                        ?? count($sectionDetail->section_question_details);

                    $completedMasters = 0;

                    foreach ($sectionDetail->section_question_details as $masterDetail) {
                        $matched = array_intersect(
                            $attemptArr,
                            $masterDetail->master_question_question_ids
                        );

                        if (count($matched) >= $masterDetail->master_question_questions_to_attempt) {
                            $completedMasters++;
                        }
                    }

                    if ($completedMasters < $requiredMasters) {
                        $allSectionsCompleted = false;
                        break;
                    }
                } else {

                    $matched = array_intersect(
                        $attemptArr,
                        $sectionDetail->section_question_ids ?? []
                    );

                    $required = $sectionDetail->section_questions_to_attempt
                        ?? count($sectionDetail->section_question_ids ?? []);

                    if (count($matched) < $required) {
                        $allSectionsCompleted = false;
                        break;
                    }
                }
            }

            // SUBMIT TRIGGER (SEND LAST QUESTION PAGE)
            if ($allSectionsCompleted) {
                $nextQuestionPage = $student_test_details->lastPage();
            }
            // ==============================
            // ALLOWED PAGES (ONLY INCOMPLETE SECTIONS)
            // ==============================
            $allowedPages = [];

            foreach ($sectionDetails as $sectionDetail) {

                // ---------- SECTION WITH MASTER ----------
                if (
                    $sectionDetail->section_has_master_question === "yes" &&
                    !empty($sectionDetail->section_question_details)
                ) {

                    $requiredMasters = $sectionDetail->section_questions_to_attempt
                        ?? count($sectionDetail->section_question_details);

                    $completedMasters = 0;

                    foreach ($sectionDetail->section_question_details as $masterDetail) {
                        $matched = array_intersect(
                            $attemptArr,
                            $masterDetail->master_question_question_ids
                        );

                        if (count($matched) >= $masterDetail->master_question_questions_to_attempt) {
                            $completedMasters++;
                        }
                    }

                    // full SECTION COMPLETE → SKIP
                    if ($completedMasters >= $requiredMasters) {
                        continue;
                    }

                    foreach ($sectionDetail->section_question_details as $masterDetail) {

                        $matched = array_intersect(
                            $attemptArr,
                            $masterDetail->master_question_question_ids
                        );

                        if (count($matched) >= $masterDetail->master_question_questions_to_attempt) {
                            continue;
                        }

                        foreach ($masterDetail->master_question_question_ids as $qid) {
                            if (!in_array($qid, $attemptArr)) {
                                $allowedPages[] = $questionPageMap[$qid];
                            }
                        }
                    }
                }

                // ---------- SECTION WITHOUT MASTER ----------
                else {

                    $matched = array_intersect(
                        $attemptArr,
                        $sectionDetail->section_question_ids ?? []
                    );

                    $required = $sectionDetail->section_questions_to_attempt
                        ?? count($sectionDetail->section_question_ids ?? []);

                    if (count($matched) >= $required) {
                        continue;
                    }

                    foreach ($sectionDetail->section_question_ids ?? [] as $qid) {
                        if (!in_array($qid, $attemptArr)) {
                            $allowedPages[] = $questionPageMap[$qid];
                        }
                    }
                }
            }

            // ==============================
            // FINAL FALLBACK
            // ==============================
            if (!$nextQuestionPage && !empty($allowedPages) && !$allSectionsCompleted) {
                $nextQuestionPage = min($allowedPages); // safest forward move
            }

            return response()->json([
                'success' => true,
                'paper_name' => $student_test->test->name ?? "",
                'data' => StudentTestDetailQuestionResource::collection($student_test_details),
                'sectiondata' => $section,
                'section_details' => $filteredSections,
                'total_questions' => $total_questions,
                // 'summery' => new StudentTestCompleteResource($student_test),
                'pagination' => $pagination,
                'teststatus' => $teststatus,
                'previous_year' => $prevYears,
                'section_info' => $section_info,
                'question_attempted_status' => $question_attempted_status,
                'instruction' => $student_test->test->test_instruction ?? "",
                'next_question_page' => $nextQuestionPage,
                'completed_master_name' => $completed_master_name,
                'completed_section_name' => $completed_section_name,
                'message' => 'Test started'
            ], 200);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage() . $ex->getLine(),
            ], 500);
        }
    }

public function paginations($data){
  return  $pagination = [
            'current_page' => $data->currentPage(),
            'last_page' => $data->lastPage(),
            'per_page' => $data->perPage(),
            'total' => $data->total(),
           
            'prev_page_url' => $data->previousPageUrl(),
            'next_page_url' => $data->nextPageUrl(),
            'first_page_url' => $data->url(1),
            'last_page_url' => $data->url($data->lastPage()),
        ];
}
     public function begintest(Request $request,$id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_package_test_exist = StudentPackageTest::where('id',$id)->first();
            if(isset($student_package_test_exist) && $student_package_test_exist->purchasing_type != "free_test")
            {
                $student_package_test = StudentPackageTest::where('id',$id)->whereHas('studentpackage', function ($query) {
                    $query->where('payment_status', 'paid');
                })->where('student_id',$student->id)->first();
                        if(!$student_package_test){
                            return response()->json([
                                'success'=>false,
                                'message'=>'You have Not access to access this'
                                ],422);
                        }
                        
                $attemptcheck = StudentTestAttempt::where('package_id', $student_package_test->studentpackage_id)->where('student_id',$student->id)
                                            ->where('purchase_type', $student_package_test->purchase_type)->where('test_id', $student_package_test->test_id)->latest()->first();
            }
            else
            {
                $student_package_test = StudentPackageTest::where('id',$id)->where('student_id',$student->id)->first();
                        if(!$student_package_test){
                            return response()->json([
                                'success'=>false,
                                'message'=>'You have Not access to access this'
                                ],422);
                        }
                        
                $attemptcheck = StudentTestAttempt::whereNull('package_id')
                    ->where('student_id', $student->id)
                    ->where('purchase_type', 'free_test')
                    ->where('test_id', $student_package_test->test_id)
                    ->latest()
                    ->first();
            }
            
            if ($attemptcheck) {

                // CASE 1: Reattempt NOT allowed
                if ($attemptcheck->re_attempt_allowed === 'no') {
            
                    
                    if ($attemptcheck->attempted_number == 0) {
                        $attemptcheck->increment('attempted_number');
                        $attemptcheck->refresh();
                        if($attemptcheck->purchase_type == "free_test" && $attemptcheck->attempted_number >= $attemptcheck->re_attempt_number)
                        {
                            $attemptcheck->is_free_limit_use = 1;
                            $attemptcheck->save();
                        }
                        
                    } else {
                        
                        return response()->json([
                            'success' => false,
                            'message' => 'Reattempt not allowed'
                        ], 403);
                    }
            
                }
                
            
                // CASE 2: Reattempt allowed
                if ($attemptcheck->re_attempt_allowed === 'yes') {
            
                    // Limit reach ho chuki hai
                    if ($attemptcheck->attempted_number >= $attemptcheck->re_attempt_number) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Reattempt limit reached'
                        ], 403);
                    }
            
                    
                    $attemptcheck->increment('attempted_number');
                    $attemptcheck->refresh();
                    if($attemptcheck->purchase_type == "free_test" && $attemptcheck->attempted_number >= $attemptcheck->re_attempt_number)
                    {
                        $attemptcheck->is_free_limit_use = 1;
                        $attemptcheck->save();
                    }
                }
            }
            
            
             $student_test = StudentTest::where('student_package_test_id', $student_package_test->id)
            ->where('student_id', $student->id)
            ->where('test_status', '!=', 'submitted')
            ->latest()
            ->first();
            
            if ($student_test && $student_test->test_status == 'not_started') {
                $student_test->update([  
                    'start_time' => now(),
                    'attempt_number' => (int) $student_test->attempt_number + 1,
                    'test_status' => 'started'
                ]);
            } elseif ($student_test && $student_test->test_status == 'started') {
                if ($student_test->re_attempt_allowed == 'no') {
                    return response()->json([
                        'success' => true,
                        'message' => 'Reattempt Not Allowed'
                    ], 200);
                } else { 
                    if ($student_test->re_attempt_number > $student_test->attempt_number) {
                        $student_test->update([
                            'start_time' => now(),
                            'attempt_number' => (int) $student_test->attempt_number + 1,
                            'test_status' => 'started'
                        ]);
                    } else {
                        return response()->json([
                            'success' => true,
                            'message' => 'Reattempt limit reached'
                        ], 200);
                    }
                }   
                
                
                
            } 
            
            $test_uuid = Str::uuid();
            $next_test_code = 1;
            $test_code = "ST".str_pad($next_test_code,5,'0',STR_PAD_LEFT);
            $student_test_code = StudentTestCode::first();
            if($student_test_code) { 
                $previous_test_code = $student_test_code->test_code;
                $next_test_code = (int)$previous_test_code + 1; 
                $test_code = "ST".str_pad($next_test_code,5,'0',STR_PAD_LEFT);
            }
            if(in_array($student_package_test->purchase_type,['single_paper','prev_single_paper'])) {
                $student_package = Studentpackage::where('id',$student_package_test->studentpackage_id)->where('student_id',$student->id)->firstOrFail();
                $studentTest = array(
                    'student_id' => $student->id,
                    'studentpackage_id' => $student_package_test->studentpackage_id,
                    'studentpackagedetail_id' => Null,
                    'student_package_test_id' => $student_package_test->id,
                    'test_uuid' => $test_uuid,
                    'test_code' => $test_code,
                    'test_language' => $student_package_test->test_language,
                    'purchase_type' => $student_package_test->purchase_type,
                    'paper_type' => $student_package_test->paper_type,
                    'previous_year' => $student_package_test->previous_year,
                    'exam_type' => $student_package_test->exam_type,
                    'year' => $student_package_test->year,
                    'competitive_commission_id' => $student_package_test->competitive_commission_id,
                    'exam_category_id' => $student_package_test->exam_category_id,
                    'competitive_topic_ids' => $student_package_test->competitive_topic_ids,
                    'board_id' => $student_package_test->board_id,
                    'grade_id' => $student_package_test->grade_id,
                    'university_id' => $student_package_test->university_id,
                    'course_id' => $student_package_test->course_id,
                    'semester_id' => $student_package_test->semester_id,
                    'questioncategory' => $student_package_test->questioncategory,
                    'subject_id' => $student_package_test->subject_id,
                    'testpackage_id' => $student_package_test->testpackage_id,
                    'test_series_id' => $student_package_test->test_series_id,
                    'test_id' => $student_package_test->test_id,
                    'name' => $student_package_test->name,
                    'duration' => $student_package_test->duration,
                    'test_level_id' => $student_package_test->test_level_id,
                    'total_questions' => $student_package_test->total_questions,
                    'total_marks' => $student_package_test->total_marks,
                    'test_instruction_id' => $student_package_test->test_instruction_id,
                    'result_date_time' => $student_package_test->result_date_time,
                    'test_solution_url' => $student_package_test->test_solution_url,
                    'test_result_system' => $student_package_test->test_result_system,
                    'testmode' => $student_package_test->testmode,
                    'cost' => $student_package_test->cost,
                    'discount' => $student_package_test->discount,
                    'cost_after_discount' => $student_package_test->cost_after_discount,
                    'pdf_cost' => $student_package_test->pdf_cost,
                    'pdf' => $student_package_test->pdf,
                    'security_mode' => $student_package_test->security_mode ?? "no",
                    'question_shuffling' => $student_package_test->question_shuffling ?? "no",
                    
                    're_attempt_allowed' => $student_package_test->re_attempt_number > 0 ? "yes" : "no",
                    're_attempt_number' => $student_package_test->re_attempt_number ?? 0,
                    
                    
                    'calculator_allowed' => $student_package_test->calculator_allowed ?? "no",
                    'equation_from_browser' => $student_package_test->equation_from_browser ?? "no",
                    'has_negative_marks' => $student_package_test->has_negative_marks ?? "no",
                    'question_type_mcq' => $student_package_test->question_type_mcq ?? "no",
                    'number_of_questions_mcq' => $student_package_test->number_of_questions_mcq,
                    'positive_marks_per_question_mcq' => $student_package_test->positive_marks_per_question_mcq,
                    'negative_marks_per_question_mcq' => $student_package_test->negative_marks_per_question_mcq,
                    'question_type_mca' => $student_package_test->question_type_mca,
                    'number_of_questions_mca' => $student_package_test->number_of_questions_mca,
                    'positive_marks_per_question_mca' => $student_package_test->positive_marks_per_question_mca,
                    'negative_marks_per_question_mca' => $student_package_test->negative_marks_per_question_mca,
                    'question_type_digit_numeric' => $student_package_test->question_type_digit_numeric ?? "no",
                    'number_of_questions_digit_numeric' => $student_package_test->number_of_questions_digit_numeric,
                    'positive_marks_per_question_digit_numeric' => $student_package_test->positive_marks_per_question_digit_numeric,
                    'negative_marks_per_question_digit_numeric' => $student_package_test->negative_marks_per_question_digit_numeric ,
                    'question_type_passage' => $student_package_test->question_type_passage ?? "no",
                    'number_of_questions_passage' => $student_package_test->number_of_questions_passage,
                    'positive_marks_per_question_passage' => $student_package_test->positive_marks_per_question_passage,
                    'negative_marks_per_question_passage' => $student_package_test->negative_marks_per_question_passage,
                    'question_type_reasoning' => $student_package_test->question_type_reasoning ?? "no",
                    'number_of_questions_reasoning' => $student_package_test->number_of_questions_reasoning,
                    'positive_marks_per_question_reasoning' => $student_package_test->positive_marks_per_question_reasoning,
                    'negative_marks_per_question_reasoning' => $student_package_test->negative_marks_per_question_reasoning,
                    'question_type_true_false' => $student_package_test->question_type_true_false ?? "no",
                    'number_of_questions_true_false' => $student_package_test->number_of_questions_true_false,
                    'positive_marks_per_question_true_false' => $student_package_test->positive_marks_per_question_true_false,
                    'negative_marks_per_question_true_false' => $student_package_test->negative_marks_per_question_true_false,
                    'question_type_fill_in_the_blank' => $student_package_test->question_type_fill_in_the_blank,
                    'number_of_questions_fill_in_the_blank' => $student_package_test->number_of_questions_fill_in_the_blank,
                    'positive_marks_per_question_fill_in_the_blank' => $student_package_test->positive_marks_per_question_fill_in_the_blank,
                    'negative_marks_per_question_fill_in_the_blank' => $student_package_test->negative_marks_per_question_fill_in_the_blank,
                    'purchase_type' => $student_package_test->purchase_type,
                    'is_previous' => Null,
                    'attempt_number' => 0,
                );
            } elseif($student_package_test->purchase_type == 'free_test') {
                $studentTest = array(
                    'student_id' => $student->id,
                    'studentpackage_id' => Null,
                    'studentpackagedetail_id' => Null,
                    'student_package_test_id' => $student_package_test->id,
                    'test_uuid' => $test_uuid,
                    'test_code' => $test_code,
                    'test_language' => $student_package_test->test_language,
                    'purchase_type' => $student_package_test->purchase_type,
                    'paper_type' => $student_package_test->paper_type,
                    'previous_year' => $student_package_test->previous_year,
                    'exam_type' => $student_package_test->exam_type,
                    'year' => $student_package_test->year,
                    'competitive_commission_id' => $student_package_test->competitive_commission_id,
                    'exam_category_id' => $student_package_test->exam_category_id,
                    'competitive_topic_ids' => $student_package_test->competitive_topic_ids,
                    'board_id' => $student_package_test->board_id,
                    'grade_id' => $student_package_test->grade_id,
                    'university_id' => $student_package_test->university_id,
                    'course_id' => $student_package_test->course_id,
                    'semester_id' => $student_package_test->semester_id,
                    'questioncategory' => $student_package_test->questioncategory,
                    'subject_id' => $student_package_test->subject_id,
                    'testpackage_id' => $student_package_test->testpackage_id,
                    'test_series_id' => $student_package_test->test_series_id,
                    'test_id' => $student_package_test->test_id,
                    'name' => $student_package_test->name,
                    'duration' => $student_package_test->duration,
                    'test_level_id' => $student_package_test->test_level_id,
                    'total_questions' => $student_package_test->total_questions,
                    'total_marks' => $student_package_test->total_marks,
                    'test_instruction_id' => $student_package_test->test_instruction_id,
                    'result_date_time' => $student_package_test->result_date_time,
                    'test_solution_url' => $student_package_test->test_solution_url,
                    'test_result_system' => $student_package_test->test_result_system,
                    'testmode' => $student_package_test->testmode,
                    'cost' => $student_package_test->cost,
                    'discount' => $student_package_test->discount,
                    'cost_after_discount' => $student_package_test->cost_after_discount,
                    'pdf_cost' => $student_package_test->pdf_cost,
                    'pdf' => $student_package_test->pdf,
                    'security_mode' => $student_package_test->security_mode,
                    'question_shuffling' => $student_package_test->question_shuffling,
                    
                    're_attempt_allowed' => $student_package_test->re_attempt_number > 0 ? "yes" : "no",
                    're_attempt_number' => $student_package_test->re_attempt_number ?? 0,
                    
                    
                    
                    'calculator_allowed' => $student_package_test->calculator_allowed,
                    'equation_from_browser' => $student_package_test->equation_from_browser,
                    'has_negative_marks' => $student_package_test->has_negative_marks,
                    'question_type_mcq' => $student_package_test->question_type_mcq,
                    'number_of_questions_mcq' => $student_package_test->number_of_questions_mcq,
                    'positive_marks_per_question_mcq' => $student_package_test->positive_marks_per_question_mcq,
                    'negative_marks_per_question_mcq' => $student_package_test->negative_marks_per_question_mcq,
                    'question_type_mca' => $student_package_test->question_type_mca,
                    'number_of_questions_mca' => $student_package_test->number_of_questions_mca,
                    'positive_marks_per_question_mca' => $student_package_test->positive_marks_per_question_mca,
                    'negative_marks_per_question_mca' => $student_package_test->negative_marks_per_question_mca,
                    'question_type_digit_numeric' => $student_package_test->question_type_digit_numeric,
                    'number_of_questions_digit_numeric' => $student_package_test->number_of_questions_digit_numeric,
                    'positive_marks_per_question_digit_numeric' => $student_package_test->positive_marks_per_question_digit_numeric,
                    'negative_marks_per_question_digit_numeric' => $student_package_test->negative_marks_per_question_digit_numeric,
                    'question_type_passage' => $student_package_test->question_type_passage,
                    'number_of_questions_passage' => $student_package_test->number_of_questions_passage,
                    'positive_marks_per_question_passage' => $student_package_test->positive_marks_per_question_passage,
                    'negative_marks_per_question_passage' => $student_package_test->negative_marks_per_question_passage,
                    'question_type_reasoning' => $student_package_test->question_type_reasoning,
                    'number_of_questions_reasoning' => $student_package_test->number_of_questions_reasoning,
                    'positive_marks_per_question_reasoning' => $student_package_test->positive_marks_per_question_reasoning,
                    'negative_marks_per_question_reasoning' => $student_package_test->negative_marks_per_question_reasoning,
                    'question_type_true_false' => $student_package_test->question_type_true_false,
                    'number_of_questions_true_false' => $student_package_test->number_of_questions_true_false,
                    'positive_marks_per_question_true_false' => $student_package_test->positive_marks_per_question_true_false,
                    'negative_marks_per_question_true_false' => $student_package_test->negative_marks_per_question_true_false,
                    'question_type_fill_in_the_blank' => $student_package_test->question_type_fill_in_the_blank,
                    'number_of_questions_fill_in_the_blank' => $student_package_test->number_of_questions_fill_in_the_blank,
                    'positive_marks_per_question_fill_in_the_blank' => $student_package_test->positive_marks_per_question_fill_in_the_blank,
                    'negative_marks_per_question_fill_in_the_blank' => $student_package_test->negative_marks_per_question_fill_in_the_blank,
                    'purchase_type' => $student_package_test->purchase_type,
                    'is_previous' => Null,
                    'attempt_number' => 0,
                );
            } else {
                $student_package = Studentpackage::where('id',$student_package_test->studentpackage_id)->where('student_id',$student->id)->firstOrFail();
                $student_package_detail = Studentpackagedetail::where('id',$student_package_test->studentpackagedetail_id)->where('student_id',$student->id)->firstOrFail();
                $studentTest = array(
                    'student_id' => $student->id,
                    'studentpackage_id' => $student_package_test->studentpackage_id,
                    'studentpackagedetail_id' => Null,
                    'student_package_test_id' => $student_package_test->id,
                    'test_uuid' => $test_uuid,
                    'test_code' => $test_code,
                    'test_language' => $student_package_test->test_language,
                    'purchase_type' => $student_package_test->purchase_type,
                    'paper_type' => $student_package_test->paper_type,
                    'previous_year' => $student_package_test->previous_year,
                    'exam_type' => $student_package_test->exam_type,
                    'year' => $student_package_test->year,
                    'competitive_commission_id' => $student_package_test->competitive_commission_id,
                    'exam_category_id' => $student_package_test->exam_category_id,
                    'competitive_topic_ids' => $student_package_test->competitive_topic_ids,
                    'board_id' => $student_package_test->board_id,
                    'grade_id' => $student_package_test->grade_id,
                    'university_id' => $student_package_test->university_id,
                    'course_id' => $student_package_test->course_id,
                    'semester_id' => $student_package_test->semester_id,
                    'questioncategory' => $student_package_test->questioncategory,
                    'subject_id' => $student_package_test->subject_id,
                    'testpackage_id' => $student_package_test->testpackage_id,
                    'test_series_id' => $student_package_test->test_series_id,
                    'test_id' => $student_package_test->test_id,
                    'name' => $student_package_test->name,
                    'duration' => $student_package_test->duration,
                    'test_level_id' => $student_package_test->test_level_id,
                    'total_questions' => $student_package_test->total_questions,
                    'total_marks' => $student_package_test->total_marks,
                    'test_instruction_id' => $student_package_test->test_instruction_id,
                    'result_date_time' => $student_package_test->result_date_time,
                    'test_solution_url' => $student_package_test->test_solution_url,
                    'test_result_system' => $student_package_test->test_result_system,
                    'testmode' => $student_package_test->testmode,
                    'cost' => $student_package_test->cost,
                    'discount' => $student_package_test->discount,
                    'cost_after_discount' => $student_package_test->cost_after_discount,
                    'pdf_cost' => $student_package_test->pdf_cost,
                    'pdf' => $student_package_test->pdf,
                    'security_mode' => $student_package_test->security_mode ?? "no",
                    'question_shuffling' => $student_package_detail->reshuffle_allowed ?? "no",
                     're_attempt_allowed' => $student_package_test->re_attempt_number > 0 ? "yes" : "no",
                    're_attempt_number' => $student_package_test->re_attempt_number ?? 0,
                    'calculator_allowed' => $student_package_test->calculator_allowed ?? "no",
                    'equation_from_browser' => $student_package_test->equation_from_browser ?? "no",
                    'has_negative_marks' => $student_package_test->has_negative_marks ?? "no",
                    'question_type_mcq' => $student_package_test->question_type_mcq ?? "no",
                    'number_of_questions_mcq' => $student_package_test->number_of_questions_mcq,
                    'positive_marks_per_question_mcq' => $student_package_test->positive_marks_per_question_mcq,
                    'negative_marks_per_question_mcq' => $student_package_test->negative_marks_per_question_mcq,
                    'question_type_mca' => $student_package_test->question_type_mca,
                    'number_of_questions_mca' => $student_package_test->number_of_questions_mca,
                    'positive_marks_per_question_mca' => $student_package_test->positive_marks_per_question_mca,
                    'negative_marks_per_question_mca' => $student_package_test->negative_marks_per_question_mca,
                    'question_type_digit_numeric' => $student_package_test->question_type_digit_numeric,
                    'number_of_questions_digit_numeric' => $student_package_test->number_of_questions_digit_numeric,
                    'positive_marks_per_question_digit_numeric' => $student_package_test->positive_marks_per_question_digit_numeric,
                    'negative_marks_per_question_digit_numeric' => $student_package_test->negative_marks_per_question_digit_numeric,
                    'question_type_passage' => $student_package_test->question_type_passage,
                    'number_of_questions_passage' => $student_package_test->number_of_questions_passage,
                    'positive_marks_per_question_passage' => $student_package_test->positive_marks_per_question_passage,
                    'negative_marks_per_question_passage' => $student_package_test->negative_marks_per_question_passage,
                    'question_type_reasoning' => $student_package_test->question_type_reasoning,
                    'number_of_questions_reasoning' => $student_package_test->number_of_questions_reasoning,
                    'positive_marks_per_question_reasoning' => $student_package_test->positive_marks_per_question_reasoning,
                    'negative_marks_per_question_reasoning' => $student_package_test->negative_marks_per_question_reasoning,
                    'question_type_true_false' => $student_package_test->question_type_true_false,
                    'number_of_questions_true_false' => $student_package_test->number_of_questions_true_false,
                    'positive_marks_per_question_true_false' => $student_package_test->positive_marks_per_question_true_false,
                    'negative_marks_per_question_true_false' => $student_package_test->negative_marks_per_question_true_false,
                    'question_type_fill_in_the_blank' => $student_package_test->question_type_fill_in_the_blank,
                    'number_of_questions_fill_in_the_blank' => $student_package_test->number_of_questions_fill_in_the_blank,
                    'positive_marks_per_question_fill_in_the_blank' => $student_package_test->positive_marks_per_question_fill_in_the_blank,
                    'negative_marks_per_question_fill_in_the_blank' => $student_package_test->negative_marks_per_question_fill_in_the_blank,
                    'purchase_type' => $student_package_test->purchase_type,
                    'is_previous' => Null,
                    'attempt_number' => 0,
                    'section_details' => $student_package_test->section_details,
                    'has_section' => $student_package_test->has_section,
                );
            }
            $student_test = StudentTest::create($studentTest);
            $student_package_test_questions = StudentPackageTestQuestion::where('student_id',$student->id)
            // ->where('studentpackage_id',$student_package->id)
            ->where('student_package_test_id',$student_package_test->id)
            ->get();
            
            foreach($student_package_test_questions as $student_package_test_question) {
               $d = StudentTestDetail::create([
                    'student_test_id' => $student_test->id,
                    'exam_type' => $student_package_test_question->exam_type,
                    'competitive_commission_id' => $student_package_test_question->competitive_commission_id,
                    'exam_category_id' => $student_package_test_question->exam_category_id,
                    'competitive_topic_id' => $student_package_test_question->competitive_topic_id,
                    'board_id' => $student_package_test_question->board_id,
                    'grade_id' => $student_package_test_question->grade_id,
                    'university_id' => $student_package_test_question->university_id,
                    'course_id' => $student_package_test_question->course_id,
                    'semester_id' => $student_package_test_question->semester_id,
                    'subject_id' => $student_package_test_question->subject_id,
                    'topic_id' => $student_package_test_question->topic_id,
                    'test_level_id' => $student_package_test_question->test_level_id,
                    'haveinstruction' => $student_package_test_question->haveinstruction,
                    'haveoptione' => $student_package_test_question->haveoptione,
                    'havesolution' => $student_package_test_question->havesolution,
                    'havepassage' => $student_package_test_question->havepassage,
                    'questiontype' => $student_package_test_question->questiontype,
                    'questionlanguage' => $student_package_test_question->questionlanguage,
                    'instruction' => $student_package_test_question->instruction,
                    'question' => $student_package_test_question->question,
                    'passagecode' => $student_package_test_question->passagecode,
                    'column1option' => $student_package_test_question->column1option,
                    'column2option' => $student_package_test_question->column2option,
                    'answer' => $student_package_test_question->answer,
                    'answera' => $student_package_test_question->answera,
                    'answerb' => $student_package_test_question->answerb,
                    'answerc' => $student_package_test_question->answerc,
                    'answerd' => $student_package_test_question->answerd,
                    'answere' => $student_package_test_question->answere,
                    'optiona' => $student_package_test_question->optiona,
                    'optionb' => $student_package_test_question->optionb,
                    'optionc' => $student_package_test_question->optionc,
                    'optiond' => $student_package_test_question->optiond,
                    'optione' => $student_package_test_question->optione,
                    'solution' => $student_package_test_question->solution,
                    'passagequestiontype' => $student_package_test_question->passagequestiontype,
                    'has_year' => $student_package_test_question->has_year,
                    'answer_format' => $student_package_test_question->answer_format,
                    'year' => $student_package_test_question->year,
                    'marks' => 0,
                    "question_id"=>$student_package_test_question->question_id,
                    "max_marks"=>$student_package_test_question->positive_mark ?? NULL,
                    "max_negative_marks"=>$student_package_test_question->negative_mark > 0 ? $student_package_test_question->negative_mark : NULL,
                ]);
                if($student_package_test_question->passagequestiontype=="multiple_choice"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
                    $totalmarks = $d->max_marks ?? $student_test->positive_marks_per_question_passage;
                    $totalsubques = count($details);
                    if ($totalsubques > 0) {
                        $marks_per_question_passage = round($totalmarks / $totalsubques, 2);
                    } else {
                        $marks_per_question_passage = null; 
                    }
                    
                    
                    //dd($student_package_test_question->id);
                    foreach($details as $detail){
                    StudentTestDetailQuestion::create([
                    "studenttestdetail_id"=> $d->id,
                    "question"=>$detail->question,
                    "answer"=>$detail->answer,
                    "optiona"=>$detail->optiona,
                    "optionb"=>$detail->optionb,
                    "optionc"=>$detail->optionc,
                    "optiond"=>$detail->optiond,
                    "marks"=>0,
                    "question_id"=>$detail->question_id,
                    "max_marks"=>$marks_per_question_passage ?? NULL,
                    ]);
                    }
                    
                }
                if($student_package_test_question->passagequestiontype=="true_false"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
                    
                    $totalmarks = $d->max_marks ?? $student_test->positive_marks_per_question_passage;
                    $totalsubques = count($details);
                    if ($totalsubques > 0) {
                        $marks_per_question_passage = round($totalmarks / $totalsubques, 2);
                    } else {
                        $marks_per_question_passage = null; 
                    }
                    
                    
                    foreach($details as $detail){
                    StudentTestDetailQuestion::create([
                    "studenttestdetail_id"=> $d->id,
                    "question"=>$detail->question,
                    "answer"=>$detail->answer,
                    "optiona"=>$detail->optiona,
                    "optionb"=>$detail->optionb,
                    "optionc"=>$detail->optionc,
                    "optiond"=>$detail->optiond,
                    "marks"=>0,
                    "question_id"=>$detail->question_id,
                    "max_marks"=>$marks_per_question_passage ?? NULL,
                    ]);
                    }
                    
                }
                if($student_package_test_question->passagequestiontype=="reasoning_subjective"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
                    
                    $totalmarks = $d->max_marks ?? $student_test->positive_marks_per_question_passage;
                    $totalsubques = count($details);
                   if ($totalsubques > 0) {
                        $marks_per_question_passage = round($totalmarks / $totalsubques, 2);
                    } else {
                        $marks_per_question_passage = null; 
                    }
                    
                    foreach($details as $detail){
                    StudentTestDetailQuestion::create([
                    "studenttestdetail_id"=> $d->id,
                    "question"=>$detail->question,
                    "answer"=>$detail->answer,
                    "optiona"=>$detail->optiona,
                    "optionb"=>$detail->optionb,
                    "optionc"=>$detail->optionc,
                    "optiond"=>$detail->optiond,
                    "marks"=>0,
                    "question_id"=>$detail->question_id,
                    "max_marks"=>$marks_per_question_passage ?? NULL,
                    ]);
                    }
                    
                }
                
                                            
            } 
            StudentTestCode::updateOrCreate(['id' => 1],['test_code' => $next_test_code]);
            $student_package_test->test_attempt_number = (int)$student_package_test->test_attempt_number + 1;
            $student_package_test->save();
            
            if ($student_package_test->re_attempt_number !== null && $student_package_test->test_attempt_number >= $student_package_test->re_attempt_number) {
            
                $pacquestionIds = StudentPackageTestQuestion::where('student_package_test_id', $student_package_test->id)->where('student_id',$student->id)
                ->pluck('id');
                
                StudentPackageTestQuestionDetail::whereIn('student_package_test_question_id', $pacquestionIds)
                ->delete();
                 StudentPackageTestQuestion::where('student_id',$student->id)
                    ->where('student_package_test_id',$student_package_test->id)
                    ->delete();
            }
            
            DB::commit();
            return response()->json([
                'success'=>true,
                'test_uuid'=>$test_uuid,
                ]);
            
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
        }
    }
    public function nextquestion(Request $request,$student_test_id,$student_test_detail_id)
    {
        try {
            
            $student = Student::findOrFail(Auth::user()->id);
            $student_test = StudentTest::where('id',$student_test_id)->where('student_id',$student->id)->firstOrFail();
            $student_test_detail = StudentTestDetail::where('student_test_id',$student_test->id)->where('id',$student_test_detail_id)->firstOrFail();
            $test = $student_test->test;
            $prevYears = $test->previous_year ?: "";
           
            $teststatus = StudentTestDetail::where('student_test_id', $student_test->id)
            ->get(['id', 'status', 'question_id']);
            $attemptArr = [];
            
            if (isset($teststatus) && count($teststatus) > 0) {
                foreach ($teststatus as $attTest) {
                    if ($attTest->status == 'attempted') {
                        $attemptArr[] = $attTest->question_id;
                    }
                }
            }
            
        // Initialize variables
        $hasSectionnew = null;
        $sectionDetails = null;

        // First, check student_test itself
        if ($student_test) {
        
            if (!empty($student_test->has_section)) {
                $hasSectionnew = $student_test->has_section;
            }
        
            if (!empty($student_test->section_details)) {
                $sectionDetails = json_decode($student_test->section_details);
            }
        
            // If any value is null, fall back to the test table
            if (($hasSectionnew === null || $sectionDetails === null) && isset($student_test->test)) {
                $testnew = $student_test->test;
        
                if ($hasSectionnew === null) {
                    $hasSectionnew = $testnew->has_section;
                }
        
                if ($sectionDetails === null) {
                    $sectionDetails = !empty($testnew->section_details) ? json_decode($testnew->section_details) : null;
                }
            }
        }
        
        if ($hasSectionnew == "yes" && $sectionDetails) {

            if ($sectionDetails && count($sectionDetails) > 0) {
                foreach ($sectionDetails as $sectionDetail) {
                    $attemptedCount = 0;
                    $attemptedMasterCount = 0;
                    $completedMasterCount = 0;
                    $current_master_status = 'Pending';
                    $questionBelongsToThisSection = false;
                    $currentMasterKey = null;

                    // SECTION WITH MASTER QUESTIONS
                    if ($sectionDetail->section_has_master_question === "yes" && !empty($sectionDetail->section_question_details)) {
                        
                        // Step 1: Identify which master this question belongs to
                        foreach ($sectionDetail->section_question_details as $index => $masterDetail) {
                            if (in_array($student_test_detail->question_id, $masterDetail->master_question_question_ids)) {
                                $questionBelongsToThisSection = true;
                                $currentMasterKey = $index;
                            }
                        }

                        // Step 2: Count attempted/complete masters (excluding current)
                        foreach ($sectionDetail->section_question_details as $index => $masterDetail) {
                            $matched = array_intersect($attemptArr, $masterDetail->master_question_question_ids);
                            $attemptedCount = count($matched);

                            if ($index != $currentMasterKey) {
                                if ($attemptedCount > 0) {
                                    $attemptedMasterCount++;
                                }
                                if ($attemptedCount >= $masterDetail->master_question_questions_to_attempt) {
                                    $completedMasterCount++;
                                }
                            } else {
                                $current_master_status = ($attemptedCount == $masterDetail->master_question_questions_to_attempt)
                                    ? 'Completed'
                                    : ($attemptedCount > 0 ? 'Under Attempt' : 'Pending');
                            }
                        }

                        // Step 3: Required masters to attempt
                        $requiredMasters = $sectionDetail->section_questions_to_attempt ?? count($sectionDetail->section_question_details);
                        $section_attempt_status = ($attemptedMasterCount >= $requiredMasters) ? 'Completed' : 'Pending';
                    }

                    // SECTION WITHOUT MASTER QUESTIONS
                    else {
                        if (isset($sectionDetail->section_question_ids) && in_array($student_test_detail->question_id, $sectionDetail->section_question_ids)) {
                            $questionBelongsToThisSection = true;
                        }

                        $matchedSection = array_intersect($attemptArr, $sectionDetail->section_question_ids ?? []);
                        $attemptedCount = count($matchedSection);

                        $requiredQuestions = $sectionDetail->section_questions_to_attempt ?? count($sectionDetail->section_question_ids ?? []);
                        $section_attempt_status = ($attemptedCount >= $requiredQuestions) ? 'Completed' : 'Pending';
                    }

                    //  FINAL DECISION POINT: Should this question be skipped?
                    if ($questionBelongsToThisSection) {

                        // 1. Section level check (max masters already attempted)
                        if ($section_attempt_status === 'Completed') {
                            $student_test_detail->update([
                                'answer_given' => null,
                                'status' => 'not_attempted',
                                'end_time' => now(),
                            ]);

                            return response()->json([
                                'success' => true,
                                'status' => 'not_attempted',
                                'previous_year'=>$prevYears
                            ]);
                        }

                        // 2. Master-level check: too many questions already attempted in current master
                        if ($sectionDetail->section_has_master_question === "yes" && isset($currentMasterKey)) {
                            $currentMasterDetail = $sectionDetail->section_question_details[$currentMasterKey] ?? null;

                            if ($currentMasterDetail) {
                                $matchedInCurrentMaster = array_intersect($attemptArr, $currentMasterDetail->master_question_question_ids);
                                $attemptedInCurrentMaster = count($matchedInCurrentMaster);
                                $allowedInCurrentMaster = $currentMasterDetail->master_question_questions_to_attempt;

                                // If current question is not already attempted and limit is reached
                                if (
                                    $attemptedInCurrentMaster >= $allowedInCurrentMaster &&
                                    !in_array($student_test_detail->question_id, $matchedInCurrentMaster)
                                ) {
                                    $student_test_detail->update([
                                        'answer_given' => null,
                                        'status' => 'not_attempted',
                                        'end_time' => now(),
                                    ]);

                                    return response()->json([
                                        'success' => true,
                                        'status' => 'not_attempted',
                                        'previous_year'=>$prevYears
                                    ]);
                                }
                            }
                        }

                        
                        break;
                    }
                }
            }
        }

            
         
            
            if($request->questiontype=='multiple_choice') {
                $status = 'not_attempted';
                if($request->filled('singleanswer')) {
                    
                    if ($request->singleanswer == 'null' || $request->singleanswer == '') {
                        $answer_given=Null;
                        $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                        ]);
                    }
                    else
                    {
                        $answer_given=$request->singleanswer;
                        $student_test_detail->update([ 
                            'answer_given'=>$answer_given,
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    }
                    
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                    ]);
                }
               return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]); 
                
            } elseif($request->questiontype=='multiple_answer') {
                $status = 'not_attempted';
                if($request->filled('multipleanswer')) {
                    $multAns = json_decode($request->multipleanswer, true);

                    if (empty($multAns)) {
                        $answer_given=NULL;
                        $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                        ]);
                    }
                    else
                    {
                        $answer_given=$request->multipleanswer;
                        $student_test_detail->update([ 
                            'answer_given'=>$answer_given,
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    }
                    
                } else {
                    $answer_given=NULL;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                    ]);
                }
                return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]);
            } elseif($request->questiontype=='digit_numeric') {
                $status = 'not_attempted';
                if($request->filled('digitnumericanswer')) {
                    
                    if ($request->digitnumericanswer == 'null' || $request->digitnumericanswer == '') {
                        $answer_given=Null;
                        $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                        ]);
                    }
                    else
                    {
                        $answer_given=$request->digitnumericanswer;
                        $student_test_detail->update([ 
                            'answer_given'=>$answer_given,
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    }
                    
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                    ]);
                }
                return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]);
                    
                    
                   
            } elseif($request->questiontype == 'true_false') {
                $status = 'not_attempted';
                
                if($request->filled('truefalseanswer')) {
                   
                    if ($request->truefalseanswer == 'null' || $request->truefalseanswer == '') {
                        $answer_given=Null;
                        $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                        ]);
                    }
                    else
                    {
                        $answer_given=$request->truefalseanswer;
                        $student_test_detail->update([ 
                            'answer_given'=>$answer_given,
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    }
                    
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                    ]);
                }
                return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]);
            } elseif($request->questiontype == 'reasoning_subjective') {
                $status = 'not_attempted';
                if($request->filled('reasoningsubjectiveanswer_text') || $request->hasFile('reasoningsubjectiveanswer_audio_file') || $request->hasFile('reasoningsubjectiveanswer_video_file') || $request->hasFile('reasoningsubjectiveanswer_document_file') || $request->hasFile('reasoningsubjectiveanswer_image_file')) {
                    $answer_given=$request->reasoningsubjectiveanswer_text;
                    $answerData= array(
                        'answer_given'=>$answer_given,
                        'reasoningsubjectivenote'=>$request->reasoningsubjectivenote,
                        'status'=>'attempted',
                        'end_time' => now(),
                    );
                    if($request->hasFile('reasoningsubjectiveanswer_audio_file')) {
                        $answerData['audio_answer_given'] = $request->reasoningsubjectiveanswer_audio_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    if($request->hasFile('reasoningsubjectiveanswer_video_file')) {
                        $answerData['video_answer_given'] = $request->reasoningsubjectiveanswer_video_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    if($request->hasFile('reasoningsubjectiveanswer_document_file')) {
                        $answerData['document_answer_given'] = $request->reasoningsubjectiveanswer_document_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    if($request->hasFile('reasoningsubjectiveanswer_image_file')) {
                        $answerData['image_answer_given'] = $request->reasoningsubjectiveanswer_image_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    $student_test_detail->update($answerData);
                    $status = 'attempted';

                }elseif($student_test_detail->audio_answer_given || $student_test_detail->video_answer_given || $student_test_detail->document_answer_given || $student_test_detail->image_answer_given){
                    $status = 'attempted';
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                    ]);
                }
                return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]);
            } elseif($request->questiontype == 'passage') {
                $status = 'not_attempted';
                if($student_test_detail->passagequestiontype=='true_false') {
                    $passagetruefalseanswer=json_decode($request->passagetruefalseanswer);
                    
                    
                    if(!empty($passagetruefalseanswer)){
                        foreach($passagetruefalseanswer as $passagetruefalse) {
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagetruefalse->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $answergivenString = ((bool) $passagetruefalse->answergiven) ? 'true' : 'false';

                            $student_test_detail_question->update([
                                'answergiven'=>$answergivenString
                            ]);
                            
                        }
                        $student_test_detail->update([
                            //'answer_given'=>$passagetruefalseanswer,
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    } else {
                        $student_test_detail->update([
                            'status'=>'not_attempted',
                            'end_time' => now(),
                        ]);
                    }
                } elseif($student_test_detail->passagequestiontype=='multiple_choice') {
                    $passagemultipleanswer=json_decode($request->passagemultipleanswer);
                    
                    $passagemultipleanswerArray=array();
                    if(!empty($passagemultipleanswer)) {
                        foreach($passagemultipleanswer as $passagemultiple) {
                           
                            if(isset($passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id])) {
                                // $passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id]=implode(',',Arr::sort(array_merge(array($passagemultiple->answergiven),explode(',',$passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id]))));
                                // print_r($passagemultipleanswerArray);
                                $passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id]=implode(',',Arr::prepend(Arr::sort(explode(',',$passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id])),$passagemultiple->answergiven));
                            } else {
                                // print_r("hello");
                                $passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id]=implode(',',array($passagemultiple->answergiven));
                            }
                        }
                        
                        if(isset($passagemultipleanswerArray) && count($passagemultipleanswerArray)>0){
                            
                            foreach($passagemultipleanswerArray as $index=>$passagemultipleansweritem){
                                
                                $student_test_detail_question=StudentTestDetailQuestion::where('id',$index)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                                
                                $student_test_detail_question->update([
                                    'answergiven'=>$passagemultipleansweritem
                                ]);
                                
                            }
                            StudentTestDetailQuestion::where('studenttestdetail_id',$student_test_detail->id)->whereNotIn('id',array_keys($passagemultipleanswerArray))->update([
                                'answergiven'=>Null
                            ]);
                        }
                        
                        $student_test_detail->update([
                            //'answer_given'=>$passagemultipleanswerArray,
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    } else {
                        StudentTestDetailQuestion::where('studenttestdetail_id',$student_test_detail->id)->update([
                            'answergiven'=>Null
                        ]);
                    }
                } elseif($student_test_detail->passagequestiontype=='reasoning_subjective') {
                    $passagereasoningsubjectiveanswer=json_decode($request->passagereasoningsubjectiveanswer);
                    if(!empty($passagereasoningsubjectiveanswer)) {
                        foreach($passagereasoningsubjectiveanswer as $passagereasoningsubjective) {
                            if($passagereasoningsubjective->subjectiveanswertype !="" && $passagereasoningsubjective->subjectiveanswertype == "file")
                            {
                                $fileupload = 'file_'.$passagereasoningsubjective->studenttestdetailquestion_id;
                                if($request->hasFile($fileupload)) {
                                    $answergivensub = $request->file($fileupload)
                        ->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                                }
                                $answer_format = 'file';
                                 
                            }
                            else
                            {
                                 $answergivensub = $passagereasoningsubjective->answergiven;
                                 $answer_format = 'text';
                            }
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagereasoningsubjective->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $student_test_detail_question->update([
                                'answergiven'=>$answergivensub,
                                 'answer_format'=>$answer_format
                            ]);
                            
                            
                        }
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    }
                }
                return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]);
            } elseif($request->questiontype == 'practical_assignment') {
                $status = 'not_attempted';
                if($request->has('practicalassignmentanswer') && isset($request->practicalassignmentanswer)){
                    $answergiven=$request->practicalassignmentanswer->store('studenttestpractical');
                    $student_test_detail->update([
                        'answergiven'=>$answergiven,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
                    $status = 'attempted';
                } else {
                    if(isset($student_test_detail->answergiven) && Storage::exists($student_test_detail->answergiven)) {
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                    } else {
                        $answer_given=Null;
                        $student_test_detail->update([
                            'answer_given'=>$answer_given,
                            'status'=>'not_attempted',
                            'end_time' => now(),
                        ]);
                    }
                }
                return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]);
            }elseif($request->questiontype == 'fill_in_the_blank'){
                
                $status = 'not_attempted';
                if($request->filled('fillintheblankanswer')) {
                    $multAns = json_decode($request->fillintheblankanswer, true);

                    if (empty($multAns)) {
                        $answer_given=NULL;
                        $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                        ]);
                    }
                    
                    else
                    {
                        $answer_given=$request->fillintheblankanswer;
                        $student_test_detail->update([ 
                            'answer_given'=>$answer_given,
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                        $status = 'attempted';
                    }
                    
                } else {
                    $answer_given=NULL;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                    ]);
                }
                return response()->json([
                    'success' => true,
                    'status' => $status,
                    'previous_year'=>$prevYears
                ]);
                
                
                
            } else {
                return response()->json([
                    'success' => false,
                    'msgText' => 'Unexpected Question Type !',
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        }
        
    }
    public function submittest(Request $request,$student_test_id,$student_test_detail_id)
    {
        DB::beginTransaction();
        try{
            
            $student = Student::findOrFail(Auth::user()->id);
            $student_test = StudentTest::where('id',$student_test_id)->where('student_id',$student->id)->firstOrFail();
            
            
            $endtime = $request->end_time; // h:i:s format
            
            if(isset($request->end_time) && $request->end_time !="")
            {
                if (Carbon::parse($request->end_time)->toTimeString() === '00:00:00') {
                   $enddatetime = Carbon::createFromFormat('Y-m-d H:i:s', $student_test->start_time);
                }
                else
                {
                    $datetime = Carbon::parse($student_test->start_time);
                    list($h, $m, $s) = explode(':', $request->end_time);
                    $enddatetime = $datetime->addHours($h)->addMinutes($m)->addSeconds($s);
                    
                }
                
            }
            else
            {
                $enddatetime = now();
            }
            
            
            
            $student_test_detail = StudentTestDetail::where('student_test_id',$student_test->id)->where('id',$student_test_detail_id)->firstOrFail();
            if($request->questiontype=='multiple_choice') {
                if($request->filled('singleanswer')) {
                    $answer_given=$request->singleanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => $enddatetime,
                    ]);
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => $enddatetime,
                    ]);
                }
            }elseif($request->questiontype == 'fill_in_the_blank'){
                $status = 'not_attempted';
                if($request->fillintheblankanswer) {
                    $answer_given=$request->fillintheblankanswer;
                    $answerData= array(
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => $enddatetime,
                    );
                    $student_test_detail->update($answerData);
                    $status = 'attempted';

                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => $enddatetime,
                    ]);
                }
                // return response()->json([
                //     'success' => true,
                //     'status' => $status,
                // ]);
            }elseif($request->questiontype=='multiple_answer') {
                if($request->filled('multipleanswer')) {
                    $answer_given=$request->multipleanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => $enddatetime,
                    ]);
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => $enddatetime,
                    ]);
                }
            } elseif($request->questiontype=='digit_numeric') {
                if($request->filled('digitnumericanswer')) {
                    $answer_given=$request->digitnumericanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => $enddatetime,
                    ]);
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => $enddatetime,
                    ]);
                }
            } elseif($request->questiontype == 'true_false') {
                if($request->filled('truefalseanswer')) {
                    $answer_given=$request->truefalseanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => $enddatetime,
                    ]);
                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => $enddatetime,
                    ]);
                }
            } elseif($request->questiontype == 'reasoning_subjective') {
                $status = 'not_attempted';
                if($request->filled('reasoningsubjectiveanswer_text') || $request->hasFile('reasoningsubjectiveanswer_audio_file') || $request->hasFile('reasoningsubjectiveanswer_video_file') || $request->hasFile('reasoningsubjectiveanswer_document_file') || $request->hasFile('reasoningsubjectiveanswer_image_file')) {
                    $answer_given=$request->reasoningsubjectiveanswer_text;
                    $answerData= array(
                        'answer_given'=>$answer_given,
                        'reasoningsubjectivenote'=>$request->reasoningsubjectivenote,
                        'status'=>'attempted',
                        'end_time' => $enddatetime,
                    );
                    if($request->hasFile('reasoningsubjectiveanswer_audio_file')) {
                        $answerData['audio_answer_given'] = $request->reasoningsubjectiveanswer_audio_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    if($request->hasFile('reasoningsubjectiveanswer_video_file')) {
                        $answerData['video_answer_given'] = $request->reasoningsubjectiveanswer_video_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    if($request->hasFile('reasoningsubjectiveanswer_document_file')) {
                        $answerData['document_answer_given'] = $request->reasoningsubjectiveanswer_document_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    if($request->hasFile('reasoningsubjectiveanswer_image_file')) {
                        $answerData['image_answer_given'] = $request->reasoningsubjectiveanswer_image_file->store('student-test/'.$student->registration_number.'/'.$student_test->test_uuid);
                    }
                    $student_test_detail->update($answerData);
                    $status = 'attempted';

                }elseif($student_test_detail->audio_answer_given || $student_test_detail->video_answer_given || $student_test_detail->document_answer_given || $student_test_detail->image_answer_given){
                    $status = 'attempted';
                }else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => $enddatetime,
                    ]);
                }
            } elseif($request->questiontype == 'passage') {
                if($student_test_detail->passagequestiontype=='true_false') {
                    $passagetruefalseanswer=json_decode($request->passagetruefalseanswer);
                    if(!empty($passagetruefalseanswer)){
                        foreach($passagetruefalseanswer as $passagetruefalse) {
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagetruefalse->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $student_test_detail_question->update([
                                'answergiven'=>$passagetruefalse->answergiven
                            ]);
                        }
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => $enddatetime,
                        ]);
                    }
                } elseif($student_test_detail->passagequestiontype=='multiple_choice') {
                    $passagemultipleanswer=json_decode($request->passagemultipleanswer);
                    $passagemultipleanswerArray=array();
                    if(!empty($passagemultipleanswer)) {
                        foreach($passagemultipleanswer as $passagemultiple) {
                            if(isset($passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id])) {
                                $passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id]=implode(',',Arr::prepend(explode(',',$passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id]),$passagemultiple->answergiven));
                            } else {
                                $passagemultipleanswerArray[$passagemultiple->studenttestdetailquestion_id]=implode(',',array($passagemultiple->answergiven));
                            }
                        }
                        if(isset($passagemultipleanswerArray) && count($passagemultipleanswerArray)>0){
                            foreach($passagemultipleanswerArray as $index=>$passagemultipleansweritem){
                                $student_test_detail_question=StudentTestDetailQuestion::where('id',$index)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                                $student_test_detail_question->update([
                                    'answergiven'=>$passagemultipleansweritem
                                ]);
                            }
                            StudentTestDetailQuestion::where('studenttestdetail_id',$student_test_detail->id)->whereNotIn('id',array_keys($passagemultipleanswerArray))->update([
                                'answergiven'=>Null
                            ]);
                        }
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => $enddatetime,
                        ]);
                    } else {
                        StudentTestDetailQuestion::where('studenttestdetail_id',$student_test_detail->id)->update([
                            'answergiven'=>Null
                        ]);
                    }
                } elseif($student_test_detail->passagequestiontype=='reasoning_subjective') {
                    $passagereasoningsubjectiveanswer=json_decode($request->passagereasoningsubjectiveanswer);
                    if(!empty($passagereasoningsubjectiveanswer)){
                        foreach($passagereasoningsubjectiveanswer as $passagereasoningsubjective) {
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagereasoningsubjective->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $student_test_detail_question->update([
                                'answergiven'=>$passagereasoningsubjective->answergiven
                            ]);
                        }
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => $enddatetime,
                        ]);
                    }
                }
            } elseif($request->questiontype == 'practical_assignment') {
                if($request->has('practicalassignmentanswer') && isset($request->practicalassignmentanswer)){
                    $answer_given=$request->practicalassignmentanswer->store('studenttestpractical');
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => $enddatetime,
                    ]);
                } else {
                    if(isset($student_test_detail->answer_given) && Storage::exists($student_test_detail->answer_given)) {
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => $enddatetime,
                        ]);
                    } else {
                        $answer_given=Null;
                        $student_test_detail->update([
                            'answer_given'=>$answer_given,
                            'status'=>'not_attempted',
                            'end_time' => $enddatetime,
                        ]);
                    }
                }
            } else {
                return response()->json([
                    'success' => false,
                    'msgText' => 'Unexpected Question Type !',
                ]);
            }
            $data = array(
                'student_id' => $student->id,
                'studentpackage_id' => $student_test->studentpackage_id,
                'studentpackagedetail_id' => $student_test->studentpackagedetail_id,
                'student_package_test_id' => $student_test->student_package_test_id,
                'student_test_id' => $student_test->id,
                'total_questions' => $student_test->total_questions,
                'total_marks' => $student_test->total_marks,
                'total_attempted' => StudentTestDetail::where('student_test_id',$student_test->id)->Attempted()->count(),
                'total_not_attempted' => StudentTestDetail::where('student_test_id',$student_test->id)->Notattempted()->count(),
                'number_of_questions_mcq' => $student_test->number_of_questions_mcq,
                'total_attempted_mcq' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','multiple_choice')->Attempted()->count(),
                'total_not_attempted_mcq' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','multiple_choice')->Notattempted()->count(),
                'number_of_questions_mca' => $student_test->number_of_questions_mca,
                'total_attempted_mca' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','multiple_answer')->Attempted()->count(),
                'total_not_attempted_mca' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','multiple_answer')->Notattempted()->count(),

                'number_of_questions_digit_numeric' => $student_test->number_of_questions_digit_numeric,
                'total_attempted_digit_numeric' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','digit_numeric')->Attempted()->count(),
                'total_not_attempted_digit_numeric' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','digit_numeric')->Notattempted()->count(),

                'number_of_questions_passage' => $student_test->number_of_questions_passage,
                'total_attempted_passage' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','passage')->Attempted()->count(),
                'total_not_attempted_passage' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','passage')->Notattempted()->count(),

                'number_of_questions_reasoning' => $student_test->number_of_questions_reasoning,
                'total_attempted_reasoning' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','reasoning_subjective')->Attempted()->count(),
                'total_not_attempted_reasoning' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','reasoning_subjective')->Notattempted()->count(),

                'number_of_questions_true_false' => $student_test->number_of_questions_true_false,
                'total_attempted_true_false' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','true_false')->Attempted()->count(),
                'total_not_attempted_true_false' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','true_false')->Notattempted()->count(),
                'number_of_questions_fill_in_the_blank' => $student_test->number_of_questions_fill_in_the_blank,
                'total_attempted_fill_in_the_blank' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','fill_in_the_blank')->Attempted()->count(),
                'total_not_attempted_fill_in_the_blank' => StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','fill_in_the_blank')->Notattempted()->count(),
            );
            $total_correct = 0;
            $total_correct_marks = 0;
            $total_incorrect = 0;
            $total_incorrect_marks = 0;

            $total_correct_mcq = 0;
            $total_correct_marks_mcq = 0;
            $total_incorrect_mcq = 0;
            $total_incorrect_marks_mcq = 0;

            $total_correct_mca = 0;
            $total_correct_marks_mca = 0;
            $total_incorrect_mca = 0;
            $total_incorrect_marks_mca = 0;

            $total_correct_digit_numeric = 0;
            $total_correct_marks_digit_numeric = 0;
            $total_incorrect_digit_numeric = 0;
            $total_incorrect_marks_digit_numeric = 0;

            $total_correct_true_false = 0;
            $total_correct_marks_true_false = 0;
            $total_incorrect_true_false = 0;
            $total_incorrect_marks_true_false = 0;

            $total_correct_passage = 0;
            $total_correct_marks_passage = 0;
            $total_incorrect_passage = 0;
            $total_incorrect_marks_passage = 0;

            $total_correct_reasoning = 0;
            $total_correct_marks_reasoning = 0;
            $total_incorrect_reasoning = 0;
            $total_incorrect_marks_reasoning = 0;
            
            $total_correct_fill_in_the_blank = 0;
            $total_correct_marks_fill_in_the_blank = 0;
            $total_incorrect_fill_in_the_blank = 0;
            $total_incorrect_marks_fill_in_the_blank = 0;

            $student_test_detail_rows=StudentTestDetail::where('student_test_id',$student_test->id)->where('status','attempted')->get();
            if (isset($student_test_detail_rows) && count($student_test_detail_rows)>0) {
                foreach($student_test_detail_rows as $student_test_detail_row) {
                    if($student_test_detail_row->questiontype=='multiple_choice') {
                        if($student_test_detail_row->answer==$student_test_detail_row->answer_given) {
                            $total_correct += 1;
                            //$total_correct_marks += $student_test->positive_marks_per_question_mcq;
                            $total_correct_marks += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_mcq;
                            $total_correct_mcq += 1;
                            $total_correct_marks_mcq += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_mcq;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks' => $student_test_detail_row->max_marks ??  $student_test->positive_marks_per_question_mcq,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            $total_incorrect += 1;
                            $total_incorrect_marks += $student_test_detail_row->max_negative_marks ?? $student_test->negative_marks_per_question_mcq;
                            $total_incorrect_mcq += 1;
                            $total_incorrect_marks_mcq += $student_test_detail_row->max_negative_marks ??  $student_test->negative_marks_per_question_mcq;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => $student_test_detail_row->status == 'not_attempted' ? 'not_attempted' : 'incorrect',
                            ]);
                        }
                    } elseif($student_test_detail_row->questiontype=='multiple_answer') {
                        $arrayval = json_decode($student_test_detail_row->answer_given, true);
                        $arr2 = explode(',', $student_test_detail_row->answer);
                        sort($arrayval);
                        sort($arr2);
                        
                        //if($student_test_detail_row->answer==$student_test_detail_row->answer_given) {
                        if($arrayval == $arr2) {
                            $total_correct += 1;
                            $total_correct_marks += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_mca;
                            $total_correct_mca += 1;
                            $total_correct_marks_mca += $student_test_detail_row->max_marks ??  $student_test->positive_marks_per_question_mca;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks'=>$student_test_detail_row->max_marks ??  $student_test->positive_marks_per_question_mca,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            $total_incorrect += 1;
                            $total_incorrect_marks +=  $student_test_detail_row->max_negative_marks ??  $student_test->negative_marks_per_question_mca;
                            $total_incorrect_mca += 1;
                            $total_incorrect_marks_mca += $student_test_detail_row->max_negative_marks ??  $student_test->negative_marks_per_question_mca;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => $student_test_detail_row->status == 'not_attempted' ? 'not_attempted' : 'incorrect',
                            ]);
                        }
                    } elseif($student_test_detail_row->questiontype=='fill_in_the_blank') {
                        $arrayval = json_decode($student_test_detail_row->answer_given, true);
                        $arrayval = array_map(function($v) {
                            return $v === null ? "" : $v;
                        }, $arrayval);
                        
                        $answer_given_string = implode(",", $arrayval);
                        $answer_given_string = str_replace(' ', '', $answer_given_string);
                        $correct_answer = str_replace(' ', '', $student_test_detail_row->answer);
                        
                        if (strcasecmp($correct_answer, $answer_given_string) == 0) {
                        //if(strcasecmp(str_replace(' ', '', $student_test_detail_row->answer),$answer_given_string) == 0) {
                            $total_correct += 1;
                            $total_correct_marks += $student_test_detail_row->max_marks ??  $student_test->positive_marks_per_question_fill_in_the_blank;
                            $total_correct_fill_in_the_blank += 1;
                            $total_correct_marks_fill_in_the_blank += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_fill_in_the_blank;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks'=>$student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_fill_in_the_blank,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            $total_incorrect += 1;
                            $total_incorrect_marks += $student_test_detail_row->max_negative_marks ?? $student_test->negative_marks_per_question_fill_in_the_blank;
                            $total_incorrect_fill_in_the_blank += 1;
                            $total_incorrect_marks_fill_in_the_blank += $student_test_detail_row->max_negative_marks ??  $student_test->negative_marks_per_question_fill_in_the_blank;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => $student_test_detail_row->status == 'not_attempted' ? 'not_attempted' : 'incorrect',
                            ]);
                        }
                    } elseif($student_test_detail_row->questiontype=='reasoning_subjective') {
                            
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => 'pending',
                            ]);
                        // if(strcasecmp($student_test_detail_row->answer,$student_test_detail_row->answer_given) == 0) {
                        //     $total_correct += 1;
                        //     $total_correct_marks += $student_test->positive_marks_per_question_reasoning;
                        //     $total_correct_mcq += 1;
                        //     $total_correct_marks_mcq += $student_test->positive_marks_per_question_reasoning;
                        //     StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                        //         'marks'=>$student_test->positive_marks_per_question_reasoning,
                        //         'answer_status' => 'correct',
                        //     ]);
                        // } else {
                        //     $total_incorrect += 1;
                        //     $total_incorrect_marks += $student_test->negative_marks_per_question_reasoning;
                        //     $total_incorrect_mcq += 1;
                        //     $total_incorrect_marks_mcq += $student_test->negative_marks_per_question_reasoning;
                        //     StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                        //         'answer_status' => 'incorrect',
                        //     ]);
                        // }
                    } elseif($student_test_detail_row->questiontype=='digit_numeric') {
                        $answer=explode('|',$student_test_detail_row->answer);
                        if(count($answer)>1) {
                            if($answer[0]<=$student_test_detail_row->answer_given && $answer[1]>=$student_test_detail_row->answer_given) {
                                $total_correct += 1;
                                $total_correct_marks += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_digit_numeric;
                                $total_correct_digit_numeric += 1;
                                $total_correct_marks_digit_numeric += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'marks'=>$student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_digit_numeric,
                                    'answer_status' => 'correct',
                                ]);
                            } else {
                                $total_incorrect += 1;
                                $total_incorrect_marks += $student_test_detail_row->max_negative_marks ?? $student_test->negative_marks_per_question_digit_numeric;
                                $total_incorrect_digit_numeric += 1;
                                $total_incorrect_marks_digit_numeric += $student_test_detail_row->max_negative_marks ??  $student_test->negative_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'answer_status' => $student_test_detail_row->status == 'not_attempted' ? 'not_attempted' : 'incorrect',
                                ]);
                            }
                        } else {
                            if($student_test_detail_row->answer==$student_test_detail_row->answer_given) {
                                $total_correct += 1;
                                $total_correct_marks += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_digit_numeric;
                                $total_correct_digit_numeric += 1;
                                $total_correct_marks_digit_numeric += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'marks'=>$student_test_detail_row->max_marks ??  $student_test->positive_marks_per_question_digit_numeric,
                                    'answer_status' => 'correct',
                                ]);
                            } else {
                                $total_incorrect += 1;
                                $total_incorrect_marks += $student_test_detail_row->max_negative_marks ?? $student_test->negative_marks_per_question_digit_numeric;
                                $total_incorrect_digit_numeric += 1;
                                $total_incorrect_marks_digit_numeric += $student_test_detail_row->max_negative_marks ?? $student_test->negative_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'answer_status' => $student_test_detail_row->status == 'not_attempted' ? 'not_attempted' : 'incorrect',
                                ]);
                            }
                        }
                    }// ----------------------------------------------------------------------
// Developer Note (Added on 21-Nov-2025):
// TRUE/FALSE answer comparison was failing earlier because `answer_given`
// was stored as a plain string ("true"/"false"). The old logic always assumed JSON, so
// json_decode("false") returned boolean FALSE, causing wrong comparisons.
// 
// Fix implemented:
// - Detect whether `answer_given` is JSON or a direct string.
// - If JSON, extract answer from decoded array.
// - If not JSON, use the raw string value.
// This ensures correct evaluation for both storage formats.
//
// ----------------------------------------------------------------------

elseif ($student_test_detail_row->questiontype == 'true_false') {

    $answergivenval = "";
    $raw = $student_test_detail_row->answer_given;

    if (!empty($raw)) {

        // Attempt JSON decode (for cases like [{"answer":"TRUE"}])
        $decoded = json_decode($raw, true);

        if (is_array($decoded) && isset($decoded[0]['answer'])) {
            $answergivenval = $decoded[0]['answer'];
        } else {
            // If not JSON, the answer is stored directly as "true" or "false"
            $answergivenval = $raw;
        }
    }

    $correctAnswer = strtolower(trim($student_test_detail_row->answer));
    $givenAnswer   = strtolower(trim($answergivenval));

    if ($givenAnswer === $correctAnswer) {

        $total_correct += 1;
        $total_correct_marks += $student_test_detail_row->max_marks ??  $student_test->positive_marks_per_question_true_false;
        $total_correct_true_false += 1;
        $total_correct_marks_true_false += $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_true_false;

        StudentTestDetail::where('id',$student_test_detail_row->id)->update([
            'marks'=>$student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_true_false,
            'answer_status' => 'correct',
        ]);

    } else {

        $total_incorrect += 1;
        $total_incorrect_marks += $student_test_detail_row->max_negative_marks ??  $student_test->negative_marks_per_question_true_false;
        $total_incorrect_true_false += 1;
        $total_incorrect_marks_true_false += $student_test_detail_row->max_negative_marks ??  $student_test->negative_marks_per_question_true_false;

        StudentTestDetail::where('id',$student_test_detail_row->id)->update([
            'answer_status' => $student_test_detail_row->status == 'not_attempted' ? 'not_attempted' : 'incorrect',
        ]);
    }
}

                     elseif($student_test_detail_row->questiontype=='passage') {
                        $total_passage_questions = count($student_test_detail_row->student_test_detail_questions);
                        $marks_per_question = $student_test_detail_row->max_marks ?? $student_test->positive_marks_per_question_passage;
                        $negative_marks_per_question = $student_test_detail_row->max_negative_marks ?? $student_test->negative_marks_per_question_passage;
                        $marks_per_question_passage = round($marks_per_question/$total_passage_questions,2);
                        $negative_marks_per_question_passage = round($negative_marks_per_question/$total_passage_questions,2);
                        
                        if($student_test_detail_row->passagequestiontype=='true_false') {
                            if(isset($student_test_detail_row->student_test_detail_questions) && count($student_test_detail_row->student_test_detail_questions)>0) {
                                foreach($student_test_detail_row->student_test_detail_questions as $student_test_detail_question) {
                                    if(strtolower($student_test_detail_question->answer) == strtolower($student_test_detail_question->answergiven)) {

                                        $total_correct_marks += $marks_per_question_passage;

                                        StudentTestDetailQuestion::where('id',$student_test_detail_question->id)->update([
                                            'marks' => $marks_per_question_passage,
                                        ]);
                                    } else {
                                        $total_incorrect_marks += $negative_marks_per_question_passage;
                                    }
                                }
                            }
                        } elseif ($student_test_detail_row->passagequestiontype=='multiple_choice') {
                            if(isset($student_test_detail_row->student_test_detail_questions) && count($student_test_detail_row->student_test_detail_questions)>0) {
                                foreach($student_test_detail_row->student_test_detail_questions as $student_test_detail_question) {
                                    if($student_test_detail_question->answer==$student_test_detail_question->answergiven) {

                                        $total_correct_marks += $marks_per_question_passage;

                                        StudentTestDetailQuestion::where('id',$student_test_detail_question->id)->update([
                                            'marks' => $marks_per_question_passage,
                                        ]);
                                    } else {
                                        $total_incorrect_marks += $negative_marks_per_question_passage;
                                    }
                                }
                            }
                        } elseif ($student_test_detail_row->passagequestiontype=='reasoning_subjective') {
                            if(isset($student_test_detail_row->student_test_detail_questions) && count($student_test_detail_row->student_test_detail_questions)>0) {
                                foreach($student_test_detail_row->student_test_detail_questions as $student_test_detail_question) {
                                    if($student_test_detail_question->answer==$student_test_detail_question->answergiven) {

                                        //$total_correct_marks += $marks_per_question_passage;

                                        // StudentTestDetailQuestion::where('id',$student_test_detail_question->id)->update([
                                        //     'marks' => $marks_per_question_passage,
                                        // ]);
                                    } else {
                                       // $total_incorrect_marks += $negative_marks_per_question_passage;
                                    }
                                }
                            }
 
 
                        } 
                        $total_passage_marks = StudentTestDetailQuestion::where('studenttestdetail_id',$student_test_detail_row->id)->get()->SUM('marks');
                        if($total_passage_marks > $marks_per_question) {
                            $total_correct += 1;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks' => $marks_per_question,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            if($total_passage_marks == 0) {
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'marks' => $total_passage_marks,
                                    'answer_status' => $student_test_detail_row->status == 'not_attempted' ? 'not_attempted' : 'incorrect',
                                ]);
                            } else {
                                if($total_passage_marks == $marks_per_question) {
                                    StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                        'marks' => $total_passage_marks,
                                        'answer_status' => 'correct',
                                    ]);
                                } else {
                                    StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                        'marks' => $total_passage_marks,
                                        'answer_status' => 'partially_correct',
                                    ]);
                                }
                            }
                        }
                    }
                }
            } 
            // $total_positive_marks_obtained = StudentTestDetail::where('student_test_id',$student_test->id)->get()->SUM('marks');
            $data['total_marks_obtained'] = $total_correct_marks;
            $data['total_marks_deducted'] = $total_incorrect_marks;
            $data['total_correct'] = $total_correct;
            $data['total_incorrect'] = $total_incorrect;

            $data['total_correct_mcq'] = $total_correct_mcq;
            $data['total_incorrect_mcq'] = $total_incorrect_mcq;
            $data['total_marks_obtained_mcq'] = $total_correct_marks_mcq;

            $data['total_correct_mca'] = $total_correct_mca;
            $data['total_incorrect_mca'] = $total_incorrect_mca;
            $data['total_marks_obtained_mca'] = $total_correct_marks_mca;

            $data['total_correct_digit_numeric'] = $total_correct_digit_numeric;
            $data['total_incorrect_digit_numeric'] = $total_incorrect_digit_numeric;
            $data['total_marks_obtained_digit_numeric'] = $total_correct_marks_digit_numeric;

            $data['total_correct_true_false'] = $total_correct_true_false;
            $data['total_incorrect_true_false'] = $total_incorrect_true_false;
            $data['total_marks_obtained_true_false'] = $total_correct_marks_true_false;

            $data['total_correct_passage'] = $total_correct_passage;
            $data['total_incorrect_passage'] = $total_incorrect_passage;
            $data['total_marks_obtained_passage'] = $total_correct_marks_passage;

            $data['total_correct_reasoning'] = $total_correct_reasoning;
            $data['total_incorrect_reasoning'] = $total_incorrect_reasoning;
            $data['total_marks_obtained_reasoning'] = $total_correct_marks_reasoning;

            $data['total_correct_fill_in_the_blank'] = $total_correct_fill_in_the_blank;
            $data['total_incorrect_fill_in_the_blank'] = $total_incorrect_fill_in_the_blank;
            $data['total_marks_obtained_fill_in_the_blank'] = $total_correct_marks_fill_in_the_blank;
            if($student_test->has_negative_marks=='yes') {
                $data['total_final_marks'] = $total_correct_marks - $total_incorrect_marks ;
                $data['percentage_obtained'] = round((($total_correct_marks - $total_incorrect_marks)/$student_test->total_marks)*100,2) ;

            } else {
                $data['total_final_marks'] = $total_correct_marks;
                $data['percentage_obtained'] = round(($total_correct_marks/$student_test->total_marks)*100,2) ;
            }
            
            $student_test_detail_passage=StudentTestDetail::where('student_test_id',$student_test->id)->where('questiontype','passage')->where('passagequestiontype','reasoning_subjective')->get();
            
            if(($student_test->number_of_questions_passage > 0 && count($student_test_detail_passage) > 0) || $student_test->number_of_questions_reasoning > 0) {
                $result_status = 'pending';
                $manual_check_required = 'yes';
                $result_check_status = Null;
                $result_generated_date = Null;
            } else {
                $result_status = 'generated';
                $manual_check_required = 'no';
                $result_check_status = 'Auto Generated';
                $result_generated_date = now();
            }
            StudentTestResult::create($data);
            $start_time = Carbon::createFromFormat('Y-m-d H:i:s', $student_test->start_time);
            $end_time = Carbon::createFromFormat('Y-m-d H:i:s', $enddatetime);

            $diff_in_minutes = $start_time->diffInMinutes($end_time);
            StudentTest::where('id',$student_test->id)->where('student_id',$student->id)->update([
                'end_time' => $enddatetime,
                'total_time' => $diff_in_minutes,
                'test_status' => 'submitted',
                'result_status' => $result_status,
                'manual_check_required' => $manual_check_required,
                'result_check_status' => $result_check_status,
                'result_generated_date' => $result_generated_date,
            ]);
            // die("123");
            DB::commit();
            return response()->json([
                'success' => true,
                'test_code' => $student_test->test_code,
                'test_uuid' => $student_test->test_uuid,
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
           
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        }
    } 
     public function thankYouResult($test_uuid)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail(['test_code','result_status','result_check_status']);
            return response()->json([
                'success' => true,
                'data' => $student_test,
            ]);
        } catch (\Exception $ex) {
              return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        }
    }
    
     public function studentResult($test_uuid)
    {
        try{
            
            $student = Student::findOrFail(Auth::user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->first();
            if(!$student_test){
                return response()->json([
                'success' => false,
                'message' => 'Not Found',
            ]);
            }
             return response()->json([
                'success' => true,
                'data' => new StudentResultResource($student_test),
                 'testsolution' => new StudentTestSolutionResource($student_test),
            ]);
        } catch (\Exception $ex) {
             return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        }
    }
    public function testSolution($test_uuid)
    { 
        try{
            $student = Student::findOrFail(Auth::user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->first();
            return response()->json([
                'success' => true,
                'data' => new StudentTestSolutionResource($student_test),
            ]);
        } catch (\Exception $ex) { 
             return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        } 
    }
    public function activepaymentmode(){
        $data = [
            'razorpay'=>'active',
            'ccavenue'=>'block',
            'cashfree'=>'active',
            'wallet'=>'active',
            ];
        return response()->json([
            'data'=>$data,
            'message'=>'Get Successfully', 
            ]);
    }
    public function activevideocallmethod(){
        $data = PermissionSetting::all(['name','agora','zoom']);
        return response()->json([
            'data'=>$data,
            'message'=>'Get Successfully',
            ]);
    }
    
    public function submitTeacherOnCall(Request $request)
    {
       
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'package_id' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $teacher_on_call_package = TeacherOnCallPackage::findOrFail($request->package_id);
                $student = Student::findOrFail(Auth::user()->id);
                $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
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
                        $cgst_percentage = $gst_setting->cgst ?? 0;
                        $sgst_percentage = $gst_setting->sgst  ?? 0;
                        $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                        $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                        $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                        $total_gst_amount = $sgst_amount + $cgst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] = isset($gst_setting) ? 'CGST + SGST' : null;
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
                        $igst_percentage = $gst_setting->igst  ?? 0;
                        $total_gst_percentage = $igst_percentage;
                        $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                        $total_gst_amount = $igst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] =isset($gst_setting) ? 'IGST' : null;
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
    public function teacherOnCallPaymentSummary($order_number)
    {
        try {

            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('order_number',$order_number)->first(['name','description','cost_after_discount','cost','id','total_minutes']);
            return response()->json([
            'data'=>$student_teacher_on_call_package,
            'message'=>'Get Successfully',
            ]);
        } catch (\Exception $ex) {
        return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage().'-'.$ex->getLine(),
            ]);
        }
    }
    public function deleteTeacherOnCallCart($order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $student_teacher_on_call_package->delete();
            return response()->json([
                'success' => true,
                'message' => 'Deleted Succesffully',
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 400,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    
    public function applyCouponTeacherOnCallPackage(Request $request,$order_number)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'coupon_code' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->first();
                $coupon = Coupon::where('coupon_for','teacher_on_call')->where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();
                if($coupon) {
                    $student = Student::findOrFail(Auth::user()->id);
                    $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                    $admin = User::where('id',2)->firstOrFail();
                    $subtotal = $student_teacher_on_call_package->cost_after_discount;
                    if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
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
                                $cgst_percentage = $gst_setting->cgst  ?? 0;
                                $sgst_percentage = $gst_setting->sgst  ?? 0;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                                $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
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
                                $igst_percentage = $gst_setting->igst  ?? 0;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                                $total_gst_amount = $igst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type =isset($gst_setting) ? 'IGST' : null;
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
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->first();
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
    public function submitPaymentTeacherOnCallPackage(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'payment_method' => 'required',
            'order_number' => 'required',
            'online_payment_mode' => 'required_if:payment_method,online',
            'coupon_code' => 'nullable',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::user()->id);
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$request->order_number)->where('student_id',$student->id)->first();
                $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                $admin = User::where('id',2)->firstOrFail();
                $coupon = Coupon::where('coupon_for','teacher_on_call')->where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();

                $payment_method = $request->payment_method;
                $transaction_number = generate_transaction_number('WALL');
                $pay_transaction_number = Str::uuid();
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
                    'pay_transaction_number' => $pay_transaction_number,
                );
                if($coupon) {
                    $subtotal = $student_teacher_on_call_package->cost_after_discount;
                    if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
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
                                $cgst_percentage = $gst_setting->cgst  ?? 0;
                                $sgst_percentage = $gst_setting->sgst  ?? 0;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                                $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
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
                                $igst_percentage = $gst_setting->igst  ?? 0;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                                $total_gst_amount = $igst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type =isset($gst_setting) ? 'IGST' : null;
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
                            'transaction_detail' => '-',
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
                        $data['transaction_number'] = $transaction_number;
                        $data['pay_transaction_number'] = $pay_transaction_number;
                        $data['transaction_detail'] = 'Transaction Details Here';
                        $data['order_activation_date'] = now();
                        $data['order_payment_date'] = now();
                    }
                } else if ($payment_method == 'online') {
                    $data['online_payment_mode'] = $request->online_payment_mode;
                    $data['payment_status'] = 'failed';
                    $data['order_status'] = 'pending';
                    $data['payment_approved'] = 'no';
                    $data['transaction_detail'] = Null;
                    $data['order_activation_date'] = Null;
                    $data['order_payment_date'] = Null;
                    $data['transaction_number'] = generate_transaction_number('ONL');
                    $data['pay_transaction_number'] = $pay_transaction_number;
                }
                $student_teacher_on_call_package->update($data);
                if($payment_method == 'wallet') {
                    
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'payment_method' => 'wallet',
                        'transaction_number' => $transaction_number,
                    ]);
                } else {
                    if($request->online_payment_mode == 'razorpay') {
                        $api_key = ApiKey::where('id',4)->firstOrFail();
                        $displayAmount = $order_cost_after_gst * 100;
                        $paymentOption = array(
                            'receipt' => $student_teacher_on_call_package->order_number,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'notes'=> array('key1'=> 'value3','key2'=> 'value2')
                        );
                        $api = new Api($api_key->client_key,$api_key->secret_key);
                        $paymentData = $api->order->create($paymentOption);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $student_teacher_on_call_package->order_number,
                            'payment_method' => 'razorpay',
                            'key' => $api_key->client_key,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'name' => 'ExamToaster',
                            'logo' => '',
                            "prefill"=>[
                                "name" => $student->name,
                                "email" => $student->email,
                                "contact" => $student->contact,
                            ],
                            "theme"=>[
                                "color"=>"#F37254"
                            ],
                            "order_id"=>$paymentData['id'],
                        ]);
                    }elseif($request->online_payment_mode == 'ccavenue'){
                        $working_key= env('CC_AVENUE_WORKING_KEY');
                    	$access_code= env('CC_AVENUE_ACCESS_CODE');
                    	$merchant_data='';
                    	$amount = round($order_cost_after_gst,2);
                    	$requestData1 = array(
                                "tid" => now(),
                                "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                                "order_id" => $student_teacher_on_call_package->order_number,
                                "amount" => $amount, 
                                "currency" => "INR",
                                "redirect_url" => url('/api/v1/submit-online-payment-teacher-on-call-package/'.$student_teacher_on_call_package->id),
                                "cancel_url" => url('/api/v1/submit-online-payment-teacher-on-call-package/'.$student_teacher_on_call_package->id),
                                "language" => "En"
                            );
                    	foreach ($requestData1 as $key => $value){
                    		$merchant_data.=$key.'='.$value.'&';
                    	}
                    	$encrypted_data=$this->encrypt($merchant_data,$working_key); // Method for encrypting the data.
                        $production_url='https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest='.$encrypted_data.'&access_code='.$access_code;
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'payment_method' => 'ccavenue',
                            'payment_url' => $production_url
                        ]);
                        
                        
                    }elseif($request->online_payment_mode == 'cashfree'){ 
                        $curl = curl_init();
                        $api_key = ApiKey::where('id',7)->firstOrFail();
                        $amount = round($order_cost_after_gst,2);
                    $orderdata = [
                       "order_amount" => $amount, 
                       "order_currency" => "INR",  
                       "customer_details" => [
                             "customer_id" => $student->registration_number, 
                             "customer_name" => $student->name, 
                             "customer_email" => $student->email, 
                             "customer_phone" => $student->contact ?? "7607770184" 
                          ], 
                       "order_meta" => [
                                "return_url" => url('/api/v1/submit-order-online-payment-cashfree-teacher-package-on-call?order_id='.$student_teacher_on_call_package->order_number)
                             ] 
                    ]; 
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                 
                curl_close($curl);
                $student_teacher_on_call_package->update(['pay_transaction_number'=>json_decode($response)->order_id,'transaction_detail'=>$response,'transaction_number'=>generate_transaction_number('CASF')]);
                  DB::commit();
                  $datar = json_decode($response,true);
                 return response()->json([
                            'success' => true,
                            'order_number' => $student_teacher_on_call_package->order_number,
                            'payment_method' => 'cashfree',
                            'data' => ['payment_session_id'=>$datar['payment_session_id'],'order_id'=>$datar['order_id']],
                        ]);
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'online_payment_mode' => [
                                    'Mode not available',
                                ],
                            ],
                        ]);
                    }
                }
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage().$ex->getLine(),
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
    public function submitOnlinePaymentTeacherOnCallPackage(Request $request)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $order_id = $request->order_number;
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$request->order_number)->where('student_id',$student->id)->firstOrFail();
            if($request->has('razorpay_payment_id')) {
                $razorpay_payment_id = $request->razorpay_payment_id;
                $razorpay_order_id = $request->razorpay_order_id;
                $razorpay_signature = $request->razorpay_signature;
                $pay_transaction_number = $razorpay_order_id;
                $transaction_number = generate_transaction_number('RAZP');
                $payment_detail = array(
                    'razorpay_payment_id' => $razorpay_payment_id,
                    'razorpay_order_id' => $razorpay_order_id,
                    'razorpay_signature' => $razorpay_signature
                );
                $student_teacher_on_call_package->update([
                    'payment_status' => 'paid',
                    'order_status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
                    'pay_transaction_number' => $pay_transaction_number,
                    'transaction_detail' => json_encode($payment_detail),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'transaction_number' => $transaction_number,
                ]);
            } elseif($request->has('encResp')){
                    $workingKey=env("CC_AVENUE_WORKING_KEY");		
                	$encResponse=$request->encResp;			
                	$rcvdString=$this->decrypt($encResponse,$workingKey);			
                	$order_status="";
                	$decryptValues=explode('&', $rcvdString);
                	
                	$dataSize=sizeof($decryptValues);
                    $order_id = "";
                	$tracking_id = "";
                	$message = "";
                	for($i = 0; $i < $dataSize; $i++) 
                	{
                		$information=explode('=',$decryptValues[$i]);
                		if($i==3)	$order_status=$information[1];
                		if($i==8)	$message=$information[1];
                		if($i==0)	$order_id = $information[1];
                		if($i==1)	$tracking_id = $information[1];
                	}
                
                    
                	if($order_status==="Success")
                	{
                	    $student_teacher_on_call_package->update([
                                'payment_status' => 'paid',
                                'order_status' => 'active',
                                'payment_approved' => 'yes',
                                'transaction_number' => generate_transaction_number('CC'),
                                'pay_transaction_number' => $tracking_id,
                                'transaction_detail' => json_encode($decryptValues),
                                'order_activation_date' => now(),
                                'order_payment_date' => now()
                            ]);
                        
                        DB::commit();
                        
                        return redirect('https://theexamtime.com/success/'.$order_id);
                	 		
                	}
                	else if($order_status==="Aborted")
                	{

                	     
                	      return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$student_teacher_on_call_package->id);	
                	}
                	else if($order_status==="Failure")
                	{
                	    return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$student_teacher_on_call_package->id);
                	}
                	else
                	{
                	    return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$student_teacher_on_call_package->id);
                	
                	}
            }
        } catch(\Exception $ex) {
            DB::rollback();
        }
    }
     public function submitOrderOnlinePaymentTeacherOnCallPackagecashfree(Request $request)   {
        DB::beginTransaction();
        try {
            $api_key = ApiKey::where('id',7)->firstOrFail();
            // $student = Student::findOrFail(Auth::user()->id);
            if($request->has('order_id')) {
                 $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$request->order_id)->firstOrFail();
                 $student = Student::findOrFail($student_teacher_on_call_package->student_id);
                 $curl = curl_init();
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/'.$student_teacher_on_call_package->pay_transaction_number,
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'GET',
                  CURLOPT_HTTPHEADER => array(
                    'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $response1 = json_decode($response);
                if($response1->order_status == "PAID"){
                    $student_teacher_on_call_package->update([
                    'online_payment_mode' => 'cashfree',
                    'payment_status' => 'paid',
                    'order_status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $student_teacher_on_call_package->transaction_number,
                    'pay_transaction_number' => $student_teacher_on_call_package->pay_transaction_number,
                    'transaction_detail' => json_encode($response1),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                
                   
                DB::commit();
                return redirect('https://theexamtime.com/success/'.$request->order_id);
                // return response()->json([
                //     'success' => true,
                //     'order_number' => $student_package->order_number
                // ],200);
                }else{
                    return redirect('https://theexamtime.com/success/'.$request->order_id);
                    return response()->json([
                    'success' => false,
                    'data' => ['payment_session_id'=>$response1->payment_session_id,'order_id'=>$response1->order_id,'order_status'=>$response1->order_status],
                    'message' => 'Something went wrong!'
                ],200);
                }
                 
            }else{ 
                return response()->json([
                    'success' => false
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
            DB::rollback();
        }
    } 
    
    public function submitPaymentTeacherOnCallPackageextraminute(Request $request)
     {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
              'payment_method' => 'required',
             'order_number' => 'required',
             'minute' => 'required|integer',
             'online_payment_mode' => 'required_if:payment_method,online',
        ]);
        if($validator->passes()) {
            try {
                $student = Student::findOrFail(Auth::user()->id);
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$request->order_number)->where('student_id',$student->id)->first();
                //  $teacher_on_call_package = TeacherOnCallPackage::findOrFail($student_teacher_on_call_package->teacher_on_call_package_id);
                $teachers =  Teacher::where('id',$student_teacher_on_call_package->teacher_id)->first();
       $cost_after_coupon_discount = $teachers->remuneration_amount_for_counseling_student * $request->minute;
                $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                $admin = User::where('id',2)->firstOrFail();
                while(true) {
                    $order_number='TCP-'.random_int(1000000, 9999999);
                    if (!StudentTeacherOnCallPackageExtraMinute::where('order_number',$order_number)->exists()) {
                        break;
                    }
                }
                $data = array (
                    'student_id' => $student->id,
                    'student_teacher_on_call_package_id' => $student_teacher_on_call_package->id,
                    // 'teacher_on_call_package_id' => $teacher_on_call_package->id,
                    'order_number' => $order_number,
                    // 'package_code' => $teacher_on_call_package->package_code,
                    'language' => $student_teacher_on_call_package->language,
                    'exam_type' => $student_teacher_on_call_package->exam_type,
                    'exam_category_id' => $student_teacher_on_call_package->exam_category_id,
                    'board_id' => $student_teacher_on_call_package->board_id,
                    'grade_id' => $student_teacher_on_call_package->grade_id,
                    'university_id' => $student_teacher_on_call_package->university_id,
                    'course_id' => $student_teacher_on_call_package->course_id,
                    'semester_id' => $student_teacher_on_call_package->semester_id,
                    'name' => $student_teacher_on_call_package->name,
                    'total_minutes' => $request->minute,
                    'total_minutes_used' => 0,
                    'total_minutes_remaining' => $request->minute,
                    'description' => $student_teacher_on_call_package->description,
                    'has_live_chat' => $student_teacher_on_call_package->has_live_chat,
                    'has_live_streaming' => $student_teacher_on_call_package->has_live_streaming,
                    'gst_enabled' => $student_teacher_on_call_package->gst_enabled,
                    'cost_per_minute' => $student_teacher_on_call_package->cost_per_minute,
                    'cost' => $teachers->remuneration_amount_for_counseling_student * $request->minute,
                    'discount' => 0,
                    'cost_after_discount' => $teachers->remuneration_amount_for_counseling_student * $request->minute,
                    'coupon_code' => Null,
                    'coupon_discount' => 0,
                    'order_cost_after_coupon_discount' => $teachers->remuneration_amount_for_counseling_student * $request->minute,
                    'order_status' => 'pending',
                    'payment_status' => 'pending',
                );
                if(true) {
                    $order_cost_after_coupon_discount = $teachers->remuneration_amount_for_counseling_student * $request->minute;
                    if($student->state_id == $admin->state_id) {
                        $cgst_percentage = $gst_setting->cgst  ?? 0;
                        $sgst_percentage = $gst_setting->sgst  ?? 0;
                        $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                        $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                        $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                        $total_gst_amount = $sgst_amount + $cgst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] = isset($gst_setting) ? 'CGST + SGST' : null;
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
                        $igst_percentage = $gst_setting->igst  ?? 0;
                        $total_gst_percentage = $igst_percentage;
                        $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                        $total_gst_amount = $igst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] =isset($gst_setting) ? 'IGST' : null;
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
                    $data['order_cost_after_gst'] = $teachers->remuneration_amount_for_counseling_student * $request->minute;
                }
                $pay_transaction_number = Str::uuid();
                $transaction_number = generate_transaction_number('WALL');
                $student_teacher_on_call_package_extra = StudentTeacherOnCallPackageExtraMinute::create($data);
                $payment_method = $request->payment_method;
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
                            'transaction_detail' => '-',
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
                        $data['transaction_number'] = $transaction_number;
                        $data['pay_transaction_number'] = $pay_transaction_number;
                    }
                } else if ($payment_method == 'online') {
                    $data['online_payment_mode'] = $request->online_payment_mode;
                    $data['payment_status'] = 'failed';
                    $data['order_status'] = 'pending';
                    $data['payment_approved'] = 'no';
                    $data['transaction_detail'] = Null;
                    $data['order_activation_date'] = Null;
                    $data['order_payment_date'] = Null;
                    $data['transaction_number'] = generate_transaction_number('ONL');
                    $data['pay_transaction_number'] = $pay_transaction_number;
                }
                 if($payment_method == 'wallet') {
                    $student_teacher_on_call_package_extra->update($data);
                    $student_teacher_on_call_package->update([
                        'total_minutes'=>$student_teacher_on_call_package_extra->total_minutes + $student_teacher_on_call_package->total_minutes,
                        'total_minutes_remaining'=>$student_teacher_on_call_package_extra->total_minutes_remaining + $student_teacher_on_call_package->total_minutes_remaining,
                        ]);
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'payment_method' => 'wallet',
                        'transaction_number' => $transaction_number,
                    ]);
                } else {
                   $order_cost_after_gst =  $data['order_cost_after_gst'];
                    if($request->online_payment_mode == 'razorpay') {
                        $api_key = ApiKey::where('id',4)->firstOrFail();
                        $displayAmount = $order_cost_after_gst * 100;
                        $paymentOption = array(
                            'receipt' => $student_teacher_on_call_package_extra->order_number,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'notes'=> array('key1'=> 'value3','key2'=> 'value2')
                        );
                        $api = new Api($api_key->client_key,$api_key->secret_key);
                        $paymentData = $api->order->create($paymentOption);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $student_teacher_on_call_package_extra->order_number,
                            'payment_method' => 'razorpay',
                            'key' => $api_key->client_key,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'name' => 'ExamToaster',
                            'logo' => '',
                            "prefill"=>[
                                "name" => $student->name,
                                "email" => $student->email,
                                "contact" => $student->contact,
                            ],
                            "theme"=>[
                                "color"=>"#F37254"
                            ],
                            "order_id"=>$paymentData['id'],
                        ]);
                    }elseif($request->online_payment_mode == 'ccavenue'){
                        $working_key= env('CC_AVENUE_WORKING_KEY');
                    	$access_code= env('CC_AVENUE_ACCESS_CODE');
                    	$merchant_data='';
                    	$amount = round($order_cost_after_gst,2);
                    	$requestData1 = array(
                                "tid" => now(),
                                "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                                "order_id" => $student_teacher_on_call_package_extra->order_number,
                                "amount" => $amount, 
                                "currency" => "INR",
                                "redirect_url" => url('/api/v1/submit-online-payment-teacher-on-call-package-extra/'.$student_teacher_on_call_package_extra->id),
                                "cancel_url" => url('/api/v1/submit-online-payment-teacher-on-call-package-extra/'.$student_teacher_on_call_package_extra->id),
                                "language" => "En"
                            );
                    	foreach ($requestData1 as $key => $value){
                    		$merchant_data.=$key.'='.$value.'&';
                    	}
                    	$encrypted_data=$this->encrypt($merchant_data,$working_key); // Method for encrypting the data.
                        $production_url='https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest='.$encrypted_data.'&access_code='.$access_code;
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'payment_method' => 'ccavenue',
                            'payment_url' => $production_url
                        ]);
                        
                        
                    }elseif($request->online_payment_mode == 'cashfree'){ 
                        $api_key = ApiKey::where('id',7)->firstOrFail();
                        $curl = curl_init();
                        $amount = round($data['order_cost_after_gst'],2);
                       
                    $orderdata = [
                       "order_amount" => $amount, 
                       "order_currency" => "INR",  
                       "customer_details" => [
                             "customer_id" => $student->registration_number, 
                             "customer_name" => $student->name, 
                             "customer_email" => $student->email, 
                             "customer_phone" => $student->contact ?? "7607770184" 
                          ], 
                       "order_meta" => ["return_url" => url(
    '/api/v1/submit-order-online-payment-cashfree-teacher-package-on-call-extra-minute'
) . '?order_id=' . $student_teacher_on_call_package_extra->order_number
] 
                    ]; 
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                    'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                curl_close($curl);
                $student_teacher_on_call_package_extra->update(['pay_transaction_number'=>json_decode($response)->order_id,'transaction_detail'=>$response,'transaction_number'=>generate_transaction_number('CASF')]);
                  DB::commit();
                  $datar = json_decode($response,true);
                  
                 return response()->json([
                            'success' => true,
                            'order_number' => $student_teacher_on_call_package_extra->order_number,
                            'payment_method' => 'cashfree',
                            'data' => ['payment_session_id'=>$datar['payment_session_id'],'order_id'=>$datar['order_id']],
                        ]);
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'online_payment_mode' => [
                                    'Mode not available',
                                ],
                            ],
                        ]);
                    }
                }
                // return response()->json([
                //     'success' => true,
                //     'order_number' => $student_teacher_on_call_package->order_number,
                // ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."_".$ex->getLine(),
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
    
    public function getextraminutepriceteacheroncall(Request $request) {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
             'order_number' => 'required',
             'minute' => 'required|integer',
        ]);
        if($validator->passes()) {
            try {
                $student = Student::findOrFail(Auth::user()->id);
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$request->order_number)->where('student_id',$student->id)->first();
                //  $teacher_on_call_package = TeacherOnCallPackage::findOrFail($student_teacher_on_call_package->teacher_on_call_package_id);
                $teachers =  Teacher::where('id',$student_teacher_on_call_package->teacher_id)->first();
                $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                $admin = User::where('id',2)->firstOrFail();
                while(true) {
                    $order_number='TCP-'.random_int(1000000, 9999999);
                    if (!StudentTeacherOnCallPackageExtraMinute::where('order_number',$order_number)->exists()) {
                        break;
                    }
                }
                
                if(true) {
                    $order_cost_after_coupon_discount = $teachers->remuneration_amount_for_counseling_student * $request->minute;
                    if($student->state_id == $admin->state_id) {
                        $cgst_percentage = $gst_setting->cgst  ?? 0;
                        $sgst_percentage = $gst_setting->sgst  ?? 0;
                        $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                        $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                        $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                        $total_gst_amount = $sgst_amount + $cgst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] = isset($gst_setting) ? 'CGST + SGST' : null;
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
                        $igst_percentage = $gst_setting->igst  ?? 0;
                        $total_gst_percentage = $igst_percentage;
                        $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                        $total_gst_amount = $igst_amount;
                        $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                        $data['gst_type'] =isset($gst_setting) ? 'IGST' : null;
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
                    $data['order_cost_after_gst'] = $teachers->remuneration_amount_for_counseling_student * $request->minute;
                }
                $data['total_minute'] = $request->minute;
                $data['cost_per_minute'] =$teachers->remuneration_amount_for_counseling_student;
                 
                return response()->json([
                    'success' => true,
                    'data' => $data,
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."_".$ex->getLine(),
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
    public function submitOnlinePaymentTeacherOnCallPackageextraminute(Request $request)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $order_id = $request->order_number;
            $student_teacher_on_call_package_extra = StudentTeacherOnCallPackageExtraMinute::where('order_number',$request->order_number)->where('student_id',$student->id)->where('payment_status','pending')->first();
            if(!$student_teacher_on_call_package_extra){
                return response()->json([
                'success'=>false,
                'code' => 422,
                'message'=>'payment is not be pending',
            ]);
            }
            if($request->has('razorpay_payment_id')) {
                $razorpay_payment_id = $request->razorpay_payment_id;
                $razorpay_order_id = $request->razorpay_order_id;
                $razorpay_signature = $request->razorpay_signature;
                $pay_transaction_number = $razorpay_order_id;
                $transaction_number = generate_transaction_number('RAZP');
                $payment_detail = array(
                    'razorpay_payment_id' => $razorpay_payment_id,
                    'razorpay_order_id' => $razorpay_order_id,
                    'razorpay_signature' => $razorpay_signature
                );
                $student_teacher_on_call_package_extra->update([
                    'payment_status' => 'paid',
                    'order_status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
                    'pay_transaction_number' => $pay_transaction_number,
                    'transaction_detail' => json_encode($payment_detail),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
             $student_teacher_on_call_package =   StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_package_extra->student_teacher_on_call_package_id)->first();
                 $student_teacher_on_call_package->update([
                        'total_minutes'=>$student_teacher_on_call_package_extra->total_minutes + $student_teacher_on_call_package->total_minutes,
                        'total_minutes_remaining'=>$student_teacher_on_call_package_extra->total_minutes_remaining + $student_teacher_on_call_package->total_minutes_remaining,
                        ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'transaction_number' => $transaction_number,
                ]);
            } elseif($request->has('encResp')){
                    $workingKey=env("CC_AVENUE_WORKING_KEY");		
                	$encResponse=$request->encResp;			
                	$rcvdString=$this->decrypt($encResponse,$workingKey);			
                	$order_status="";
                	$decryptValues=explode('&', $rcvdString);
                	
                	$dataSize=sizeof($decryptValues);
                    $order_id = "";
                	$tracking_id = "";
                	$message = "";
                	for($i = 0; $i < $dataSize; $i++) 
                	{
                		$information=explode('=',$decryptValues[$i]);
                		if($i==3)	$order_status=$information[1];
                		if($i==8)	$message=$information[1];
                		if($i==0)	$order_id = $information[1];
                		if($i==1)	$tracking_id = $information[1];
                	}
                
                    
                	if($order_status==="Success")
                	{
                	    $student_teacher_on_call_package->update([
                                'payment_status' => 'paid',
                                'order_status' => 'active',
                                'payment_approved' => 'yes',
                                'transaction_number' => generate_transaction_number('CC'),
                                'pay_transaction_number' => $tracking_id,
                                'transaction_detail' => json_encode($decryptValues),
                                'order_activation_date' => now(),
                                'order_payment_date' => now()
                            ]);
                         $student_teacher_on_call_package =   StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_package_extra->student_teacher_on_call_package_id)->first();
                        $student_teacher_on_call_package->update([
                        'total_minutes'=>$student_teacher_on_call_package_extra->total_minutes + $student_teacher_on_call_package->total_minutes,
                        'total_minutes_remaining'=>$student_teacher_on_call_package_extra->total_minutes_remaining + $student_teacher_on_call_package->total_minutes_remaining,
                        ]);
                        DB::commit();
                        
                        return redirect('https://theexamtime.com/success/'.$order_id);
                	 		
                	}
                	else if($order_status==="Aborted")
                	{

                	     
                	      return redirect('https://theexamtime.com/success/'.$order_id);	
                	}
                	else if($order_status==="Failure")
                	{
                	    return redirect('https://theexamtime.com/success/'.$order_id);
                	}
                	else
                	{
                	    return redirect('https://theexamtime.com/success/'.$order_id);
                	
                	}
            }
        } catch(\Exception $ex) {
            DB::rollback();
        }
    }
     public function submitOrderOnlinePaymentTeacherOnCallPackagecashfreeextraminute(Request $request)   {
        DB::beginTransaction();
        try {
            $api_key = ApiKey::where('id',7)->firstOrFail();
            // $student = Student::findOrFail(Auth::user()->id);
            if($request->has('order_id')) {
                 $student_teacher_on_call_package_extra = StudentTeacherOnCallPackageExtraMinute::where('order_number',$request->order_id)->firstOrFail();
                 
                 $student = Student::findOrFail($student_teacher_on_call_package_extra->student_id);
                 $curl = curl_init();
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/'.$student_teacher_on_call_package_extra->pay_transaction_number,
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'GET',
                  CURLOPT_HTTPHEADER => array(
                    'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $response1 = json_decode($response);
                if($response1->order_status == "PAID"){
                    $student_teacher_on_call_package_extra->update([
                    'online_payment_mode' => 'cashfree',
                    'payment_status' => 'paid',
                    'order_status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $student_teacher_on_call_package_extra->transaction_number,
                     'pay_transaction_number' => $student_teacher_on_call_package_extra->pay_transaction_number,
                    'transaction_detail' => json_encode($response1),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                  $student_teacher_on_call_package =   StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_package_extra->student_teacher_on_call_package_id)->first();
                        $student_teacher_on_call_package->update([
                        'total_minutes'=>$student_teacher_on_call_package_extra->total_minutes + $student_teacher_on_call_package->total_minutes,
                        'total_minutes_remaining'=>$student_teacher_on_call_package_extra->total_minutes_remaining + $student_teacher_on_call_package->total_minutes_remaining,
                        ]);
                   
                DB::commit();
                $live_stream = StudentTeacherOnCallLiveStreaming::where('student_teacher_on_call_package_id',$student_teacher_on_call_package->id)
                ->where('student_id',$student->id)
                ->where('teacher_id',$student_teacher_on_call_package->teacher_id)
                ->latest()
                ->first();
                // dd($live_stream);
                return redirect('https://theexamtime.com/startVideoCall/'.$live_stream->live_stream_order_number . '/' .$live_stream->teacher_id .'/' .$student_teacher_on_call_package->order_number);
                // return redirect('https://theexamtime.com/success/'.$request->order_id);
                // return response()->json([
                //     'success' => true,
                //     'order_number' => $student_package->order_number
                // ],200);
                }else{
                    return redirect('https://theexamtime.com/success/'.$request->order_id);
                    return response()->json([
                    'success' => false,
                    'data' => ['payment_session_id'=>$response1->payment_session_id,'order_id'=>$response1->order_id,'order_status'=>$response1->order_status],
                    'message' => 'Something went wrong!'
                ],200);
                }
                 
            }else{ 
                return response()->json([
                    'success' => false
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
            DB::rollback();
        }
    } 
    public function studentPackageTeachers($order_number) 
    {
        try {  
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $student_teacher_on_call_packages = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->get();
            // $teachers = Teacher::whereHas('teacher_live_counselling_details',function(Builder $query) use($student_teacher_on_call_package){
            //     if($student_teacher_on_call_package->exam_type == 'course_wise') {
            //         $query->where('university_id',$student_teacher_on_call_package->university_id)->where('course_id',$student_teacher_on_call_package->course_id)->where('semester_id',$student_teacher_on_call_package->semester_id);
            //     }
            //     if($student_teacher_on_call_package->exam_type == 'board_wise') {
            //         $query->where('board_id',$student_teacher_on_call_package->board_id)->where('grade_id',$student_teacher_on_call_package->grade_id);
            //     }
            //     if($student_teacher_on_call_package->exam_type == 'category_wise') {
            //         $query->where('exam_category_id',$student_teacher_on_call_package->exam_category_id);
            //     }
            // })->where('status','active')->get();
            // foreach($teachers as $teacher) { 
                
            //     $student_teacher_on_call_live_streaming_minutes = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('teacher_id',$teacher->id)->where('student_teacher_on_call_package_id',$student_teacher_on_call_package->id)->get()->SUM('total_in_minutes');
            //     $teacher->total_in_minutes = $student_teacher_on_call_live_streaming_minutes;
            //     if($student_teacher_on_call_package->exam_type == 'course_wise') {
            //         $teacher_live_counselling_subject_ids = TeacherLiveCounsellingDetail::where('university_id',$student_teacher_on_call_package->university_id)->where('course_id',$student_teacher_on_call_package->course_id)->where('semester_id',$student_teacher_on_call_package->semester_id)->where('teacher_id',$teacher->id)->pluck('subject_id')->toArray();
            //     } elseif($student_teacher_on_call_package->exam_type == 'board_wise') {
            //         $teacher_live_counselling_subject_ids = TeacherLiveCounsellingDetail::where('board_id',$student_teacher_on_call_package->board_id)->where('grade_id',$student_teacher_on_call_package->grade_id)->where('teacher_id',$teacher->id)->pluck('subject_id')->toArray();
            //     } elseif($student_teacher_on_call_package->exam_type == 'category_wise') {
            //         $teacher_live_counselling_subject_ids = TeacherLiveCounsellingDetail::where('exam_category_id',$student_teacher_on_call_package->exam_category_id)->where('teacher_id',$teacher->id)->pluck('subject_id')->toArray();
            //     }
                 
            //     $subject_names = Subject::whereIn('id',$teacher_live_counselling_subject_ids)->pluck('name')->toArray();
            //     $teacher->subject_name = implode(',',$subject_names);
            //     $teacher_on_call_rating = TeacherOnCallReview::where('teacher_id',$teacher->id)->get()->AVG('teacher_rating');
            //     $teacher->rating = $teacher_on_call_rating;
            // }   
             $addonminute = StudentTeacherOnCallPackageExtraMinute::where('student_teacher_on_call_package_id',$student_teacher_on_call_package->id)->where('payment_status','paid')->get();
             $d1 = \App\Http\Resources\TeacherOnCallPackageResource::collection($student_teacher_on_call_packages);
             $d2 = \App\Http\Resources\TeacherOnCallPackageExtraResource::collection($addonminute);
             $datar = $d1->merge($d2);
            $teachers = Teacher::where('id',$student_teacher_on_call_package->teacher_id)->get();
            // dd($student_teacher_on_call_package->toArray());
            return response()->json([
                'data' => new TeacheronCallOrderResource($student_teacher_on_call_package),
                'data1' => $datar,
                'teachers' => TeacherResource::collection($teachers),
                'total_minutes' => $student_teacher_on_call_package->total_minutes_remaining,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
        }
    }
    
    public function teacheroncallorders(){ 
         $student = Student::findOrFail(Auth::user()->id);
         $student_orders = StudentTeacherOnCallPackage::where('student_id',$student->id)->orderBy('id','desc')->where('payment_status','paid')->where('payment_approved','yes')->get();
         $this->createInvoiceUrl($student, $student_orders, 'teacher-on-call');
           return response()->json([
                'data' => TeacheronCallOrderResource::collection($student_orders),
            ]);
    }
    
      public function teacherOnCallHistory($order_number)
    {
        try {
            

            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('student_id',$student->id)->where('student_teacher_on_call_package_id',$student_teacher_on_call_package->id)->get();
            return response()->json([
                'success' => true,
                'data' => TeacherOnCallHistoryResorce::collection($student_teacher_on_call_live_streamings),
            ]);
        } catch (\Exception $ex) {
                 return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
        }
    }
    
     public function teacherOnCallHistoryDetail($live_stream_order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();

            $student_teacher_on_call_live_streaming_messages= StudentTeacherOnCallLiveStreamingMessage::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            $student_teacher_on_call_live_streaming_message_files= StudentTeacherOnCallLiveStreamingMessage::whereNotNull('attachment')->where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
                return response()->json([
                'success' => true,
                'data' => $student_teacher_on_call_live_streaming_messages,
                'datafiles' => $student_teacher_on_call_live_streaming_message_files,
            ]);
            
        } catch (\Exception $ex) {
             return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ],400);
        }
    }
     public function placeCall(Request $request,$order_number)
    { 
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'teacher' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
        try { 
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->first();
            $teacher = Teacher::where('id',$request->teacher)->where('teacher_on_call_status','online')->where('call_status','available')->first();
            if(!$teacher){
                return response()->json([
                'success' => false,
                'message' => 'Not available teacher',
            ],422);
            }
            $live_stream_order_number = Str::uuid();
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::create([
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'student_teacher_on_call_package_id' => $student_teacher_on_call_package->id,
                'live_stream_order_number' => $live_stream_order_number,
                'start_time' => Null,
                'end_time' => Null,
                'total_time' => Null,
                'call_status' => 'not_answered',
                'teacher_remuneration_type' => $teacher->remuneration_type_for_counseling,
                'teacher_remuneration_amount' => $teacher->remuneration_amount_for_counseling,
                'teacher_remuneration_amount_payable' => 0,
                'teacher_payment_status' => 'pending',
            ]);
            $teacher->update([
                'call_status' => 'busy',
            ]);
            $student_teacher_on_call_review = TeacherOnCallReview::create([
                'student_teacher_on_call_live_streaming_id' => $student_teacher_on_call_live_streaming->id,
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
            ]);
            broadcast(new TeacherLiveClassStatusUpdate($teacher));
            broadcast(new MakeAgoraCall($student_teacher_on_call_live_streaming))->toOthers();
            return response()->json([
                'success' => true,
                'live_stream_order_number' => $live_stream_order_number,
            ]);
        }  catch (\Exception $ex) {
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
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->first();
            if(!$student_teacher_on_call_live_streaming){
                return response()->json([
                'success' => false,
                'message' => 'Invalid id',
            ],404);
            }
            if($student_teacher_on_call_live_streaming->call_status != "answered"){
                return response()->json([
                'success' => false,
                'call_status' => $student_teacher_on_call_live_streaming->call_status,
                'message' => 'Teacher '.$student_teacher_on_call_live_streaming->call_status,
            ],422);
            }
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->first();
            if(!$teacher){
                return response()->json([
                'success' => false,
                'message' => 'Not available teacher',
            ],422);
            }
            // Send Event to teacher
          if (is_null($student_teacher_on_call_live_streaming->start_time)) {
    $student_teacher_on_call_live_streaming->update([
        'start_time' => now(),
    ]);
}

            // broadcast(new MakeAgoraCall($student_teacher_on_call_live_streaming))->toOthers();
            $type = 1;
             $method = PermissionSetting::where('id',1)->first();
            if($method->agora == "yes"){
               $types = "agora";  
            }else{
                 $types = "zoom";  
            }
            $data = [];
            $data['room_uuid'] = $student_teacher_on_call_live_streaming->room_uuid;
             $data['id'] = $student_teacher_on_call_live_streaming->id;
            $data['teacher_uid'] = $student_teacher_on_call_live_streaming->teacher_uid;
            $data['teacher_screen_share_uid'] = $student_teacher_on_call_live_streaming->teacher_screen_share_uid;
            if($types == "zoom" && $student_teacher_on_call_live_streaming->call_status == 'answered') {
                if($student_teacher_on_call_live_streaming->room_uuid != ""){
                    try{
                        $meeting = $this->getmeeting($student_teacher_on_call_live_streaming->room_uuid);
                       $data['meeting_id'] = $meeting['id'];
                        $data['token'] = $this->generatetoken();
                        $data['signature'] = $this->generateSignature($meeting['id'],$type);
                        $data['password'] = $meeting['password'];
                    }catch(\Exception $ex){
                        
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
    
//   public function endVideoCall($live_stream_order_number)
// {
//     DB::beginTransaction();

//     try {

//         $student = Student::findOrFail(Auth::user()->id);

//         $liveCall = StudentTeacherOnCallLiveStreaming::where('student_id', $student->id)
//             ->where('live_stream_order_number', $live_stream_order_number)
//             ->lockForUpdate()
//             ->firstOrFail();

//         if ($liveCall->call_status === 'completed') {
//             DB::commit();
//             return response()->json(['success' => true]);
//         }

//         $package = StudentTeacherOnCallPackage::where('id', $liveCall->student_teacher_on_call_package_id)
//             ->where('student_id', $student->id)
//             ->lockForUpdate()
//             ->firstOrFail();

//         $teacher = Teacher::findOrFail($liveCall->teacher_id);

//         /*
//         |--------------------------------------------------------------------------
//         | Calculate Duration (30 sec rounding)
//         |--------------------------------------------------------------------------
//         */

//         $startTime = Carbon::parse($liveCall->start_time);
//         $endTime   = now();

//         $totalSeconds = $endTime->diffInSeconds($startTime);

//         $minutes = intdiv($totalSeconds, 60);
//         $seconds = $totalSeconds % 60;

//         $totalMinutes = ($seconds > 30)
//             ? $minutes + 1
//             : max(1, $minutes);

//         /*
//         |--------------------------------------------------------------------------
//         | Deduct Used Minutes
//         |--------------------------------------------------------------------------
//         */

//         $availableMinutes = $package->total_minutes_remaining;
//         $deductMinutes = min($totalMinutes, $availableMinutes);

//         $remainingAfterCall = $availableMinutes - $deductMinutes;

//         /*
//         |--------------------------------------------------------------------------
//         | Teacher Payment
//         |--------------------------------------------------------------------------
//         */

//         if ($liveCall->teacher_remuneration_type === 'per_minute') {
//             $teacherPay = $deductMinutes * $liveCall->teacher_remuneration_amount;
//         } else {
//             $teacherPay = ($deductMinutes / 60) * $liveCall->teacher_remuneration_amount;
//         }

//         /*
//         |--------------------------------------------------------------------------
//         | Convert Remaining Minutes To Wallet
//         |--------------------------------------------------------------------------
//         */

//         $refundAmount = 0;
//         if ($remainingAfterCall > 0) {

//             $refundAmount = round(
//                 $remainingAfterCall * $package->cost_per_minute,
//                 2
//             );


//             $walletBefore = $student->wallet_balance ?? 0;
//             $walletAfter  = $walletBefore + $refundAmount;

//             // Update wallet balance
//             $student->wallet_amount = $walletAfter;
//             $student->save();

//             // Insert wallet history
//             StudentWalletHistory::create([
//                 'student_id' => $student->id,
//                 'amount' => $refundAmount,
//                 'wallet_amount_before_transaction' => $walletBefore,
//                 'wallet_amount_after_transaction' => $walletAfter,
//                 'transaction_type' => 'credit',
//                 'wallet_order_number' => $package->order_number,
//                 'wallet_payment_date' => now(),
//                 'remark' => 'Refund of remaining minutes after call end',
//                 'transaction_status' => 'success',
//                 'transaction_approved' => 'yes',
//             ]);
           
//         }

//         /*
//         |--------------------------------------------------------------------------
//         | Update Live Call
//         |--------------------------------------------------------------------------
//         */

//         $liveCall->update([
//     'end_time' => $endTime,
//     'total_in_seconds' => $totalSeconds,
//     'total_in_minutes' => $deductMinutes,
//     'remaining_minutes' => $remainingAfterCall,
//     'teacher_remuneration_amount_payable' => round($teacherPay, 2),
//     'call_status' => 'completed',
// ]);

//         /*
//         |--------------------------------------------------------------------------
//         | Update Package (Set Remaining = 0 Because Refunded)
//         |--------------------------------------------------------------------------
//         */

//       $package->update([
//     'total_minutes_used' => $package->total_minutes_used + $deductMinutes,
//     'total_minutes_remaining' => $remainingAfterCall,
// ]);


//         /*
//         |--------------------------------------------------------------------------
//         | Update Teacher Status
//         |--------------------------------------------------------------------------
//         */

//         $teacher->update([
//             'call_status' => 'available',
//         ]);

//         broadcast(new TeacherLiveClassStatusUpdate($teacher));
// broadcast(new VideoCallEnded($liveCall));


//         DB::commit();

//         return response()->json([
//             'success' => true,
//             'refund_amount' => $refundAmount,
//             'student_teacher_on_call_package' =>
//                 new StudentTeacherOnCallPackageResource($package),
//             'student_teacher_on_call_live_streaming' =>
//                 new StudentTeacherOnCallLiveStreamingResource($liveCall),
//         ]);

//     } catch (\Exception $ex) {

//         DB::rollback();

//         return response()->json([
//             'success' => false,
//             'msgText' => $ex->getMessage(),
//         ]);
//     }
// }

  public function endVideoCall($live_stream_order_number)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            if($student_teacher_on_call_live_streaming->call_status != 'completed') {
                                $startTime = Carbon::parse($student_teacher_on_call_live_streaming->start_time);
                $endTime = now();
    $total_in_seconds = $endTime->diffInSeconds($startTime);

$minutes = intdiv($total_in_seconds, 60);
$seconds = $total_in_seconds % 60;

if ($seconds > 30) {
    $total_in_minutes = $minutes + 1;
} else {
    $total_in_minutes = max(1, $minutes);
}

if ($student_teacher_on_call_live_streaming->teacher_remuneration_type === 'per_minute') {

    $teacher_remuneration_amount_payable =
        $total_in_minutes * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;

} else {

    $teacher_remuneration_amount_payable =
        ($total_in_minutes / 60) * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
}
                $student_teacher_on_call_live_streaming->update([
                    'end_time' => $endTime,
                    'total_in_seconds' => $total_in_seconds,
                    'total_in_minutes' => $total_in_minutes,
                    'remaining_minutes' => $student_teacher_on_call_package->total_minutes_remaining - $total_in_minutes,
                    'teacher_remuneration_amount_payable' => round($teacher_remuneration_amount_payable,2),
                    'call_status' => 'completed',
                ]);
                $student_teacher_on_call_package->update([
                    'total_minutes_used' => $student_teacher_on_call_package->total_minutes_used + $total_in_minutes ,
                    'total_minutes_remaining' => $student_teacher_on_call_package->total_minutes_remaining - $total_in_minutes,
                ]);
                $teacher->update([
                    'call_status' => 'available',
                ]);
                broadcast(new TeacherLiveClassStatusUpdate($teacher));
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'student_teacher_on_call_package' => new StudentTeacherOnCallPackageResource($student_teacher_on_call_package),
                'student_teacher_on_call_live_streaming' => new StudentTeacherOnCallLiveStreamingResource($student_teacher_on_call_live_streaming),
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    
    public function getCallCurrentTime($live_stream_order_number)
    {
        
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $liveStream = StudentTeacherOnCallLiveStreaming::where('student_id', $student->id)
                        ->where('live_stream_order_number', $live_stream_order_number)
                        ->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$liveStream->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $studentQuery = $student_teacher_on_call_package->student_query;
$studentImage = $student_teacher_on_call_package->image
    ? asset('storage/' . $student_teacher_on_call_package->image)
    : null;

            
            
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $total_gst_percentage = null;
            $gst_type = null;
            
            if($gst_setting)
            {
                    $admin = User::where('id',2)->firstOrFail();
                if($student->state_id == $admin->state_id) {
                    $cgst_percentage = $gst_setting->cgst  ?? 0;
                    $sgst_percentage = $gst_setting->sgst  ?? 0;
                    $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                    $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
                } else {
                    $igst_percentage = $gst_setting->igst  ?? 0;
                    $total_gst_percentage = $igst_percentage;
                   $gst_type =isset($gst_setting) ? 'IGST' : null;
                }
            }
            
            
            $package = array(
                'cost_per_minute' => $student_teacher_on_call_package->cost_per_minute,
                'gst_in_percent' => $total_gst_percentage,
                'type'=> $gst_type
                
                );
            
                $callStatusArr = [
                    'not_answered' => 'Not Answered',
                    'rejected'     => 'Rejected',
                    'completed'    => 'Completed',
                    'answered'     => 'Answered',
                ];
        
                // Not answered or rejected
                if (in_array($liveStream->call_status, ['not_answered', 'rejected'])) {
                    return response()->json([
                        'success'      => true,
                        'call_minutes' => 0,
                        'call_status'  => $callStatusArr[$liveStream->call_status],
                        'cost_details' => $package
                    ]);
                }
        
                // Completed call
                if ($liveStream->call_status === 'completed') {
                    $minutes = round($liveStream->total_in_seconds / 60, 2);
                    
                    return response()->json([
                        'success'      => true,
                        'call_minutes' => gmdate('i:s', $liveStream->total_in_seconds),
                        'remaining_call_minutes' => $student_teacher_on_call_package->total_minutes_remaining,
                        'call_status'  => $callStatusArr[$liveStream->call_status],
                        'cost_details' => $package,
                        'student_query' => $studentQuery,
    'student_image' => $studentImage,
                    ]);
                }
        
                // Ongoing call
                $startTime = Carbon::parse($liveStream->start_time);
                $endTime = now();
                $total_in_seconds = $endTime->diffInSeconds($startTime);
                $minutes = round($total_in_seconds / 60, 2);
                
                return response()->json([
                    'success'      => true,
                    'call_minutes' => gmdate('i:s', $total_in_seconds),
                    'remaining_call_minutes' => $student_teacher_on_call_package->total_minutes - $minutes,
                    'call_status'  => $callStatusArr[$liveStream->call_status],
                    'cost_details' => $package,
                    'student_query' => $studentQuery,
    'student_image' => $studentImage,
                    
                ]);
        
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    
    public function liveStreamMessages($live_stream_order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->first();
            $live_stream_messages = StudentTeacherOnCallLiveStreamingMessage::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
           
            return response()->json([
                'success' => true,
                'live_stream_messages' => StudentTeacherOnCallLiveStreamingMessageResource::collection($live_stream_messages),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function addLiveStreamMessage(Request $request,$live_stream_order_number)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'message' => 'required',
            'attachment' => 'nullable|image:mimes,jpg,png,svg,jpeg',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::user()->id);
                $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->first();
                $data = array(
                    'student_teacher_on_call_live_streaming_id' => $student_teacher_on_call_live_streaming->id,
                    'student_id' => $student->id,
                    'teacher_id' => Null,
                    'student_name' => $student->name,
                    'teacher_name' => Null,
                    'message_by' => 'student',
                    'message' => $request->message,
                );
                if($request->hasFile('attachment')) {
                    $data['attachment'] = $request->attachment->store('live-stream/'.$student_teacher_on_call_live_streaming->live_stream_order_number.'/messages');
                }
                $live_stream_message = StudentTeacherOnCallLiveStreamingMessage::create($data);
                broadcast(new LiveStreamMessage($live_stream_message))->toOthers();
                DB::commit();
                return response()->json([
                    'success' => true,
                    'live_stream_message' => new StudentTeacherOnCallLiveStreamingMessageResource($live_stream_message),
                ]);
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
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
    public function liveStream($live_stream_order_number)
    { 
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            return response()->json([
            'success' => true, 
            'data' => $student_teacher_on_call_live_streaming,
            'message' => "GEt successfully!",
        ],200);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ],400);
        }
    }
    
    public function liveclasspackagedetail($slug) 
    { 
        $live_class_package = LiveClassPackage::where('slug',$slug)->first();
        
        if(!$live_class_package){
            return response()->json([
            'success' => false,
            'data' => '',
            'message' => "Not Found",
        ],404);
        }
        $student = Student::findOrFail(Auth::user()->id);
            $package_cost_after_discount = $live_class_package->cost_after_discount;
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst  ?? 0;
                $sgst_percentage = $gst_setting->sgst  ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                $igst_percentage = $gst_setting->igst  ?? 0;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type =isset($gst_setting) ? 'IGST' : null;
            }
            $live_class_package->total_gst_percentage = round($total_gst_percentage,2);
            $live_class_package->total_gst_amount = round($total_gst_amount,2);
            $live_class_package->final_amount = round($final_amount,2);
            $live_class_package->gst_type = $gst_type;
        return response()->json([
            'success' => true,
            'data' => $live_class_package,
            'message' => "GET Successfully",
        ],200);
    }
    
    
      public function submitOrderliveclass(Request $request)
    {
      
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'package_id' => 'required',
            'payment_method' => 'required',
            'online_payment_mode' => 'required_if:payment_method,online',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $live_class_package = LiveClassPackage::findOrFail($request->package_id);
            $student_carts = StudentCart::where('student_id', $student->id)->get();
            $package_cost_after_discount = $live_class_package->cost_after_discount;

            $coupon = null;
            $coupon_discount = 0;
            $coupon_code = null;

            if (!empty($request->coupon_code)) {

                $coupon = Coupon::where('coupon_code', $request->coupon_code)
                ->whereIn('coupon_for', ['live_classes','all'])
                    ->where('number_of_use_remaining', '>', 0)
                    ->where('status', 'active')
                    ->whereDate('active_from', '<=', now())
                    ->whereDate('active_till', '>=', now())
                    ->first();

                if ($coupon) {

                    if (
                        $package_cost_after_discount > $coupon->subtotal_range_begin
                        && $package_cost_after_discount < $coupon->subtotal_range_end
                    ) {

                        if ($coupon->discount_type == 'percentage') {

                            $discount = ($package_cost_after_discount * $coupon->discount) / 100;

                            $coupon_discount = ($discount < $coupon->max_discount)
                                ? $discount
                                : $coupon->max_discount;

                        } else {
                            $coupon_discount = $coupon->discount;
                        }

                        $coupon_code = $coupon->coupon_code;

                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'coupon_code' => ['Subtotal Not applicable']
                            ]
                        ]);
                    }

                } else {
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'coupon_code' => ['Enter Valid Coupon']
                        ]
                    ]);
                }
            }

            $order_cost_after_coupon_discount = $package_cost_after_discount - $coupon_discount;
    

            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $admin = User::where('id', 2)->firstOrFail();
            if ($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst ?? 0;
                $sgst_percentage = $gst_setting->sgst ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage / 100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage / 100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $order_cost_after_coupon_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                $igst_percentage = $gst_setting->igst ?? 0;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage / 100);
                $total_gst_amount = $igst_amount;
                $final_amount = $order_cost_after_coupon_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'IGST' : null;
            }

            $currentDate = date("Y-m-d"); // Get the current date in the "YYYY-MM-DD" format
            $futureDate = date('Y-m-d', strtotime('+' . $live_class_package->duration . ' months', strtotime($currentDate))); // Calculate the date 30 days in the future  

            $pay_transaction_number = Str::uuid();
            $transaction_number = generate_transaction_number('WALL');
            if ($request->payment_method == "wallet") {
                if ($student->wallet_amount < $final_amount) {
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'payment_method' => [
                                'Not Enough Balance in Wallet',
                            ],
                        ],
                    ]);
                }
                $data1 = array(
                    'student_id' => $student->id,
                    'amount' => $final_amount,
                    'wallet_amount_before_transaction' => $student->wallet_amount,
                    'wallet_amount_after_transaction' => $student->wallet_amount - $final_amount,
                    'transaction_type' => 'debit',
                    'payment_method' => $request->payment_method,
                    'transaction_number' => $transaction_number,
                    'transaction_detail' => '-',
                    'remark' => 'Purchase using Wallet',
                    'transaction_status' => 'success',
                    'transaction_approved' => 'yes',
                );
                StudentWalletHistory::create($data1);
                $student->update([
                    'wallet_amount' => $student->wallet_amount - $final_amount,
                ]);

                $paymentstatus = "paid";
                $status = "active";
            }
            if ($request->payment_method == "online") {
                $paymentstatus = "failed";
                $status = "pending";
            }
            $order_cost_after_gst = $final_amount;
            $order_number = "ORD" . rand(1000000, 99999999);
            
            $existingDemoOrder = LiveClassMembershipStudent::where('student_id', $student->id)
    ->where('package_id', $live_class_package->id)
    ->where('is_demo', 1)
    // ->where('status', 'active')
    ->first();

if ($existingDemoOrder) {

    // ✅ ONLY update required fields (NO data loss)
    $existingDemoOrder->update([
        'order_number' => $order_number,

        // 💰 payment fields
        'package_price' => $live_class_package->cost_after_discount,
        'total_amount_paid' => $final_amount,
        'payment_method' => $request->payment_method,
        'online_payment_mode' => $request->online_payment_mode,
        'payment_status' => $paymentstatus,
        'status' => $status,

        // 🧾 tax & discount
        'total_gst' => $total_gst_amount,
        'gst_type' => $gst_type,
        'coupon_discount' => $coupon_discount,
        'coupon_code' => $coupon_code,
        'order_cost_after_coupon_discount' => round($order_cost_after_coupon_discount, 2),

        // 🔢 transaction
        'transaction_number' => $transaction_number,
        'pay_transaction_number' => $pay_transaction_number,

        // 📅 validity (extend from today)
        'validity_till' => $futureDate,

        // 🔥 IMPORTANT
        'is_demo' => 0,
    ]);

    $data = $existingDemoOrder;

} else {

    // ✅ NORMAL CREATE (no demo exists)
    $data = LiveClassMembershipStudent::create([
        'student_id' => Auth::user()->id,
        'package_id' => $live_class_package->id,
        'order_number' => $order_number,

        'package_title' => $live_class_package->name,
        'package_price' => $live_class_package->cost_after_discount,
        'total_amount_paid' => $final_amount,

        'validity_till' => $futureDate,
        'total_gst' => $total_gst_amount,
        'gst_type' => $gst_type,

        'discount_ammount' => 0,
        'transaction_number' => $transaction_number,
        'pay_transaction_number' => $pay_transaction_number,

        'payment_method' => $request->payment_method,
        'online_payment_mode' => $request->online_payment_mode,
        'payment_status' => $paymentstatus,
        'status' => $status,

        // ✅ KEEP ALL META (same as your code)
        'exam_type' => $live_class_package->exam_type,
        'exam_category_id' => $live_class_package->exam_category_id,
        'exam_subcategory_id' => $live_class_package->exam_subcategory_id,
        'competitive_commission_id' => $live_class_package->competitive_commission_id,
        'competitive_topic_ids' => $live_class_package->competitive_topic_ids,
        'board_id' => $live_class_package->board_id,
        'grade_id' => $live_class_package->grade_id,
        'university_id' => $live_class_package->university_id,
        'course_id' => $live_class_package->course_id,
        'semester_id' => $live_class_package->semester_id,
        'total_hour' => $live_class_package->total_hour,
        'no_of_classes' => $live_class_package->no_of_classes,
        'duration' => $live_class_package->duration,

        'coupon_discount' => $coupon_discount,
        'coupon_code' => $coupon_code,
        'order_cost_after_coupon_discount' => round($order_cost_after_coupon_discount, 2),

        'is_demo' => 0,
    ]);
}
          

            if ($request->payment_method == "wallet") {

                if ($coupon && $coupon->number_of_use_remaining > 0) {
                    $coupon->increment('number_used');
                    $coupon->decrement('number_of_use_remaining');
                }


                return response()->json([
                    'success' => true,
                    'payment_method' => $request->payment_method,
                    'order_number' => $data->order_number,
                    'package_id' => $live_class_package->id ?? null,
                ]);
            }
            if ($request->payment_method == "online") {
                if ($request->online_payment_mode == 'razorpay') {
                    $api_key = ApiKey::where('id', 4)->firstOrFail();
                    $displayAmount = round($order_cost_after_gst, 2) * 100;
                    $paymentOption = array(
                        'receipt' => $order_number,
                        'amount' => $displayAmount,
                        'currency' => 'INR',
                        'notes' => array('key1' => 'value3', 'key2' => 'value2')
                    );
                    $api = new Api($api_key->client_key, $api_key->secret_key);
                    $paymentData = $api->order->create($paymentOption);
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'order_number' => $order_number,
                        'package_id' => $live_class_package->id ?? null,
                        'payment_method' => 'razorpay',
                        'key' => $api_key->client_key,
                        'amount' => $displayAmount,
                        'currency' => 'INR',
                        'name' => 'ExamToaster',
                        'logo' => '',
                        "prefill" => [
                            "name" => $student->name,
                            "email" => $student->email,
                            "contact" => $student->contact,
                        ],
                        "theme" => [
                            "color" => "#F37254"
                        ],
                        "order_id" => $paymentData['id'],
                    ]);
                } elseif ($request->online_payment_mode == 'cashfree') {
                    $api_key = ApiKey::where('id', 7)->firstOrFail();
                    $curl = curl_init();
                    $amount = round($order_cost_after_gst, 2);
                    $orderdata = [
                        "order_amount" => $amount,
                        "order_currency" => "INR",
                        "customer_details" => [
                            "customer_id" => $student->registration_number,
                            "customer_name" => $student->name,
                            "customer_email" => $student->email,
                            "customer_phone" => $student->contact ?? "7607770184"
                        ],
                        "order_meta" => [
                            "return_url" => url('/api/v1/submit-order-online-payment-cashfree-live-class?order_id=' . $order_number)
                        ]
                    ];
                              
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'POST',
                        CURLOPT_POSTFIELDS => json_encode($orderdata),
                        CURLOPT_HTTPHEADER => array(
                            'X-Client-Secret: ' . $api_key->secret_key,
                            'X-Client-Id: ' . $api_key->client_key,
                            'x-api-version: 2023-08-01',
                            'Content-Type: application/json',
                            'Accept: application/json'
                        ),
                    ));

                    $response = curl_exec($curl);

                    curl_close($curl);
                    $datar = json_decode($response, true);
                   
                    
                    $data->update(['pay_transaction_number' => json_decode($response)->order_id, 'transaction_detail' => $response, 'transaction_number' => generate_transaction_number('CASF')]);
                    return response()->json([
                        'success' => true,
                        'order_number' => $order_number,
                        'package_id' => $live_class_package->id ?? null,
                        'payment_method' => 'cashfree',
                        'data' => ['payment_session_id' => $datar['payment_session_id'], 'order_id' => $datar['order_id']],
                    ]);
                } elseif ($request->online_payment_mode == 'ccavenue') {
                    $working_key = env('CC_AVENUE_WORKING_KEY');
                    $access_code = env('CC_AVENUE_ACCESS_CODE');
                    $merchant_data = '';
                    $amount = round($order_cost_after_gst, 2);
                    $requestData1 = array(
                        "tid" => now(),
                        "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                        "order_id" => $order_number,
                        "amount" => $amount,
                        "currency" => "INR",
                        "redirect_url" => url('/submit-order-online-payment-membership'),
                        "cancel_url" => url('/submit-order-online-payment-membership'),
                        "language" => "En"
                    );
                    foreach ($requestData1 as $key => $value) {
                        $merchant_data .= $key . '=' . $value . '&';
                    }
                    $encrypted_data = $this->encrypt($merchant_data, $working_key); // Method for encrypting the data.
                    $production_url = 'https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest=' . $encrypted_data . '&access_code=' . $access_code;
                    return response()->json([
                        'success' => true,
                        'order_number' => $order_number,
                        'package_id' => $live_class_package->id ?? null,
                        'payment_method' => 'ccavenue',
                        'payment_url' => $production_url
                    ]);


                } else {
                    DB::rollback();
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'online_payment_mode' => [
                                'Method not available',
                            ],
                        ],
                    ]);
                }

            }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 400,
                'msgText' => $ex->getMessage() . "-" . $ex->getLine(),
            ]);
        }

    }
    
    public function joinDemoLiveClass(Request $request)
{
    DB::beginTransaction();

    try {

        // ✅ Validation
        $validator = Validator::make($request->all(), [
            'package_id' => 'required|exists:live_class_packages,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }

        // ✅ Get student & package
        $student = Student::findOrFail(Auth::user()->id);
        $package = LiveClassPackage::findOrFail($request->package_id);

        // ✅ Check if already purchased (avoid giving demo to paid users)
        $alreadyPurchased = LiveClassMembershipStudent::where('student_id', $student->id)
            ->where('package_id', $package->id)
            ->where('status', 'active')
            ->where('is_demo', 0)
            ->exists();

        if ($alreadyPurchased) {
            return response()->json([
                'success' => false,
                'message' => 'You already purchased this package',
            ]);
        }

        // ✅ Prevent multiple demo usage
        $existingDemo = LiveClassMembershipStudent::where('student_id', $student->id)
            ->where('package_id', $package->id)
            ->where('is_demo', 1)
            ->first();

        if ($existingDemo) {
            return response()->json([
                'success' => false,
                'message' => 'Demo already used for this class',
            ]);
        }

        // ✅ Demo validity (example: 1 day OR 1 class)
        $currentDate = date("Y-m-d");
        $validity = date('Y-m-d', strtotime('+1 day', strtotime($currentDate)));

        // ✅ Generate order
        $order_number = "DEMO" . rand(1000000, 9999999);

        // ✅ Create demo entry
        $data = LiveClassMembershipStudent::create([
            'student_id' => $student->id,
            'package_id' => $package->id,
            'order_number' => $order_number,

            'package_title' => $package->name,
            'package_price' => 0,
            'total_amount_paid' => 0,

            'validity_till' => $validity,

            'total_gst' => 0,
            'gst_type' => null,

            'discount_ammount' => 0,
            'coupon_discount' => 0,
            'coupon_code' => null,
            'order_cost_after_coupon_discount' => 0,

            'transaction_number' => null,
            'pay_transaction_number' => null,

            'payment_method' => 'demo',
            'online_payment_mode' => null,
            'payment_status' => 'demo',

            'status' => 'active',
           'is_demo' => 1,
   'demo_limit' => $package->demo_class_limit,


            // ✅ Copy package meta (same as purchase API)
            'exam_type' => $package->exam_type,
            'exam_category_id' => $package->exam_category_id,
            'exam_subcategory_id' => $package->exam_subcategory_id,
            'competitive_commission_id' => $package->competitive_commission_id,
            'competitive_topic_ids' => $package->competitive_topic_ids,
            'board_id' => $package->board_id,
            'grade_id' => $package->grade_id,
            'university_id' => $package->university_id,
            'course_id' => $package->course_id,
            'semester_id' => $package->semester_id,

            'total_hour' => $package->total_hour,
            'no_of_classes' => $package->no_of_classes,
            'duration' => 1, // demo duration (override)
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Demo access granted successfully',
            'order_number' => $data->order_number,
            'package_id' => $package->id,
            'validity_till' => $validity,
            'is_demo' => true,
        ]);

    } catch (\Exception $ex) {

        DB::rollback();

        return response()->json([
            'success' => false,
            'code' => 400,
            'msgText' => $ex->getMessage() . ' - ' . $ex->getLine(),
        ]);
    }
}
    
     public function submitOrderOnlinePaymentliveclass(Request $request){
      DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $order_id = $request->order_number;
            if($request->has('razorpay_payment_id')) {
                $package = LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = $request->online_payment_mode;
             
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $pay_transaction_number = $razorpay_order_id;
                    $transaction_number = generate_transaction_number('RAZP');
                    $payment_detail = array(
                        'razorpay_payment_id' => $razorpay_payment_id,
                        'razorpay_order_id' => $razorpay_order_id,
                        'razorpay_signature' => $razorpay_signature
                    );
                    $package->update([
                    'online_payment_mode' => 'razorpay',
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
                    'pay_transaction_number' => $pay_transaction_number,
                    'transaction_detail' => json_encode($payment_detail),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'order_number' => $package->order_number
                ]);
                
            } elseif($request->has('encResp')){
                    $workingKey=env("CC_AVENUE_WORKING_KEY");		
                	$encResponse=$request->encResp;			
                	$rcvdString=$this->decrypt($encResponse,$workingKey);			
                	$order_status="";
                	$decryptValues=explode('&', $rcvdString);
                	
                	$dataSize=sizeof($decryptValues);
                    $order_id = "";
                	$tracking_id = "";
                	$message = "";
                	for($i = 0; $i < $dataSize; $i++) 
                	{
                		$information=explode('=',$decryptValues[$i]);
                		if($i==3)	$order_status=$information[1];
                		if($i==8)	$message=$information[1];
                		if($i==0)	$order_id = $information[1];
                		if($i==1)	$tracking_id = $information[1];
                	}
                
                    
                	if($order_status==="Success")
                	{
                	    $package = LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'status' => 'active',
                            'payment_approved' => 'yes',
                            'pay_transaction_number' => $tracking_id,
                            'transaction_number' => generate_transaction_number('CC'),
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        DB::commit();
                	   		return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$package->id);
                	}
                	else if($order_status==="Aborted")
                	{
                return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$package->id);
                	     
                	    	
                	}
                	else if($order_status==="Failure")
                	{
                	   return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$package->id);
                	}
                	else
                	{
                	   return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$package->id);
                	
                	}
            }
        } catch (\Exception $ex) {
            DB::rollback();
          return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ]);  
        }  
    }
    
     public function teacherOnCallInvoice($order_number)
    {
        try {
            
            $admin = User::where('id',2)->firstOrFail();
            $student = Student::findOrFail(Auth::user()->id);
            $student_package = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $data = [
                'student_package'=>$student_package,
                'admin'=>$admin,
                'student'=>$student,
                ];
            return response()->json([
                'success'=>true,
                'data'=> new InvoiceTeacherOnCallResorce($data),
                'message'=>'Get Successfully!'
                ]);
        } catch (\Exception $ex) {

        }
    }
    public function submitteacheroncallLiveStreamFeedback(Request $request,$live_stream_order_number)
    {
         $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'teacher_rating' => 'nullable|max:255',
            'teacher_review'=>'required|numeric|min:1|max:5',
        ]);
        
        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student_teacher_on_call_live_streaming->student_id)->firstOrFail();
            $teacher_on_call_review = TeacherOnCallReview::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->firstOrFail();
            $teacher_on_call_review->update([
                'teacher_rating' => $request->rating,
                'teacher_review' => $request->review,
            ]);
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Thanks for feedback!',
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    
      public function submitOrderOnlinePaymentcashfreeliveclass(Request $request)
    {
        DB::beginTransaction();
        try {

            // $student = Student::findOrFail(Auth::user()->id);
            if ($request->has('order_id')) {
                $package = LiveClassMembershipStudent::where('order_number', $request->order_id)->firstOrFail();
                $student = Student::findOrFail($package->student_id);
                $api_key = ApiKey::where('id', 7)->firstOrFail();
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/' . $package->pay_transaction_number,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    CURLOPT_HTTPHEADER => array(
                        'X-Client-Secret: ' . $api_key->secret_key,
                        'X-Client-Id: ' . $api_key->client_key,
                        'x-api-version: 2023-08-01',
                        'Content-Type: application/json',
                        'Accept: application/json'
                    ),
                ));

                $response = curl_exec($curl);

                curl_close($curl);
                $response1 = json_decode($response, true);
                if ($response1 && $response1['order_status'] == "PAID") {

                    $package->update([
                        'online_payment_mode' => 'cashfree',
                        'payment_status' => 'paid',
                        'status' => 'active',
                        'payment_approved' => 'yes',
                        'transaction_number' => $package->transaction_number,
                        'pay_transaction_number' => $package->pay_transaction_number,
                        'transaction_detail' => json_encode($response1),
                        'order_activation_date' => now(),
                        'order_payment_date' => now()
                    ]);


                    if ($package->coupon_discount > 0 && !empty($package->coupon_code)) {

                        $coupon = Coupon::where('coupon_code', $package->coupon_code)->first();

                        if ($coupon && $coupon->number_of_use_remaining > 0) {
                            $coupon->increment('number_used');
                            $coupon->decrement('number_of_use_remaining');
                        }
                    }

                    DB::commit();
                    return redirect()->to(
                        'https://theexamtime.com/thank-you/' . $request->order_id . '/' . $package->id . '?type=live_class'
                    );
                    // return response()->json([
                    //     'success' => true,
                    //     'order_number' => $student_package->order_number
                    // ],200);
                } else {
                    return redirect()->to(
                        'https://theexamtime.com/thank-you/' . $request->order_id . '/' . $package->id . '?type=live_class'
                    );
                    return response()->json([
                        'success' => false,
                        'data' => ['payment_session_id' => $response1['payment_session_id'], 'order_id' => $response1['order_id'], 'order_status' => $response1['order_status']],
                        'message' => 'Something went wrong!'
                    ], 200);
                }

            } else {
                return response()->json([
                    'success' => false
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage() . $ex->getLine(),
            ]);
            DB::rollback();
        }
    }

    
    public function liveclassorders()
{ 
    $student = Student::findOrFail(Auth::user()->id);

    $student_orders = LiveClassMembershipStudent::where('student_id', $student->id)
        ->where(function ($q) {
            $q->where(function ($q2) {
                $q2->where('payment_status', 'paid')
                   ->orwhere('payment_approved', 'yes');
            })
            ->orWhere('is_demo', 1); // ✅ include demo
        })
        ->orderBy('id', 'desc')
        ->get();

    $this->createInvoiceUrl($student, $student_orders, 'live-classes');

    return response()->json([
        'success' => true,
        'data' => LiveClassOrderResource::collection($student_orders),
        'message' => 'Get Successfully!'
    ]);
}
    
    public function invoiceliveclass($order_number)
    {
        try {
           
            $student = Student::findOrFail(Auth::user()->id);
            $student_package = LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->first();
            $admin = User::where('id',2)->first();
            $data = [
                'student_package'=>$student_package,
                'admin'=>$admin,
                'student'=>$student,
                ];
            return response()->json([
                'success'=>true,
                'data'=> new InvoiceLiveClassResorce($data),
                'message'=>'Get Successfully!'
                ]);
        } catch (\Exception $ex) {

        }
    }
    
    public function liveclassroom($order_number)
    { 
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_orders = LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->where('status','active')->first();
            if(!$student_orders){
                return $this->notFound();
            }
            
            $schedules = LiveClassScheduleMain::where('package_id',$student_orders->package_id)->latest()->where('status','active')->get();
            return response()->json([
                'success'=>true,
                'data' => LiveClassRoomResource::collection($schedules),
                'message'=>'Get Successfully!'
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ]);  
        }
    } 
    
    public function bookedliveclassroom($order_number)
{
    try {

        $student = Student::findOrFail(Auth::user()->id);

        // verify student order
        $studentOrder = LiveClassMembershipStudent::where([
            'student_id' => $student->id,
            'order_number' => $order_number,
            'status' => 'active'
        ])->first();
        
        if (!$studentOrder) {
            return $this->notFound();
        }

        // get classroom booking
        $booking = StudentLiveClassBooking::where('student_id', $student->id)
            ->whereHas('studentorder', function ($q) use ($order_number) {
                $q->where('order_number', $order_number);
            })
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'No classroom booked'
            ]);
        }

        // classroom main
       $scheduleMain = LiveClassScheduleMain::where('id', $booking->class_id)
    ->where('status', 'active')
    ->first();

if (!$scheduleMain) {
    return response()->json([
        'success' => false,
        'message' => 'Classroom not found or inactive'
    ]);
}

        // sessions of classroom
        $sessions = LiveClassSchedule::where('schedule_id', $scheduleMain->id)
            ->where('status', 'active')
            ->orderBy('date')
            ->get();

 $package = LiveClassPackage::where('id', $studentOrder->package_id)
        ->first();
        
        return response()->json([
            'success' => true,
            'data' => new LiveClassRoomResource($scheduleMain),
            'schedules' => LiveClassOrdeScheduleResource::collection($sessions),
            'is_demo' => $studentOrder->is_demo == 1,
            'package_slug' => $package->slug,
            'message' => 'Get Successfully!'
        ]);

    } catch (\Exception $ex) {

        return response()->json([
            'success' => false,
            'code' => 400,
            'msgText' => $ex->getMessage() . "-" . $ex->getLine(),
        ]);
    }
}

public function submitLiveClassAssignment(Request $request, $live_stream_id)
{
    try {

        $student = Auth::user();

        // ✅ Validate file
        $request->validate([
            'assignment' => 'required|file|max:20480|mimes:pdf,doc,docx,jpg,png'
        ]);

        // ✅ Get class
        $class = LiveClassSchedule::where('live_stream_order_number', $live_stream_id)
            ->firstOrFail();

        // ✅ Verify attendance
        $scheduleStudent = StudentLiveClassScheduleBooking::where('live_class_id', $class->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$scheduleStudent) {
            return response()->json([
                'success' => false,
                'message' => 'You did not attend this class.'
            ]);
        }

        // ✅ Allow submission only after class ends
        $classEnd = Carbon::parse($class->date . ' ' . $class->end_time);

        if (now()->lt($classEnd)) {
            return response()->json([
                'success' => false,
                'message' => 'Assignment submission allowed after class ends.'
            ]);
        }

        // ✅ Upload file to storage
        $filePath = null;

        if ($request->hasFile('assignment')) {

            // delete old submission if exists
            $oldSubmission = LiveClassAssignmentSubmission::where([
                'live_class_id' => $class->id,
                'student_id' => $student->id
            ])->first();

            if ($oldSubmission && $oldSubmission->file) {
                Storage::disk('public')->delete($oldSubmission->file);
            }

            // store file
            $filePath = $request->file('assignment')
                ->store('student-assignments', 'public');
        }

        // ✅ Save submission
        LiveClassAssignmentSubmission::updateOrCreate(
            [
                'live_class_id' => $class->id,
                'student_id' => $student->id
            ],
            [
                'file' => $filePath
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Assignment submitted successfully'
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong',
            'error' => $e->getMessage()
        ], 500);
    }
}

public function getLiveClassAssignments($order_number)
{
    try {

        $student = Auth::user();

        $order = LiveClassMembershipStudent::where([
            'student_id' => $student->id,
            'order_number' => $order_number
        ])->firstOrFail();

        $booking = StudentLiveClassBooking::where('student_id', $student->id)
            ->whereHas('studentorder', function ($q) use ($order_number) {
                $q->where('order_number', $order_number);
            })
            ->firstOrFail();

        $classes = LiveClassSchedule::with(['submissions' => function($q) use ($student){
                $q->where('student_id', $student->id);
            }])
            ->where('schedule_id', $booking->class_id)
            ->whereNotNull('assignment_file')
            ->orderBy('date')
            ->get();

        $data = $classes->map(function($class){

            $submission = $class->submissions->first();

            $start = strtotime($class->date.' '.$class->start_time);
            $end   = strtotime($class->date.' '.$class->end_time);
            $now   = now()->timestamp;

            if($now >= $start && $now <= $end){
                $status = 'Live';
            } elseif($now < $start){
                $status = 'Upcoming';
            } else {
                $status = 'Completed';
            }

            return [

                'live_class_id' => $class->id,
                'live_stream_order_number'=> $class->live_stream_order_number,
                'topic' => $class->topic_name,
                'day_name' => $class->day_name,
                'date' => date('d M Y', strtotime($class->date)),
                'start_time' => date('h:i A', strtotime($class->start_time)),
                'end_time' => date('h:i A', strtotime($class->end_time)),
                'session_status' => $status,

                'classroom_name' => $class->schedulemain->classroom_name ?? '',
                'teacher_name' => trim(($class->teacher->first_name ?? '').' '.($class->teacher->last_name ?? '')),

                // ✅ Teacher assignment path
                'teacher_assignment' => $class->assignment_file ?? null,

                'submitted' => $submission ? true : false,

                // ✅ Student submission path
                'student_file' => $submission
                    ? $submission->file
                    : null,

                'submitted_at' => $submission
                    ? $submission->created_at->format('d M Y h:i A')
                    : null,

                'remarks' => $submission->remarks ?? null,
                 'teacher_pdf' => $submission && $submission->teacher_pdf
        ? asset('storage/'.$submission->teacher_pdf)
        : null,
                
            ];
        });

        return response()->json([
            'success' => true,
            'assignments' => $data
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}


    
    public function bookliveclassroom(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $schedule = LiveClassScheduleMain::where('id',$request->class_id)->first();
            $schedulestudents = StudentLiveClassBooking::where('student_id',$student->id)->when($request->order_number, function ($query, $order_id) {
        $query->whereHas('studentorder', function ($query1) use ($order_id) {
            $query1->where('order_number', $order_id);
        });
    })->first();
        if($schedulestudents){
            return response()->json([
                'success' => false, 
                'message' => 'you already booked classroom!',
            ],422); 
        }
            // $schedulestudent = StudentLiveClassBooking::where('class_id',$request->class_id)->where('student_id',$student->id)->first();
            // if($schedulestudent){
            //     return response()->json([
            //     'success' => false, 
            //     'message' => 'Already You Booked this class room!',
            // ],422); 
            // }
           if(!$schedule){
                return response()->json([
                'success' => false, 
                'message' => 'No class room Found!',
            ],422); 
            }
            if($schedule->no_of_students_joined+1 > $schedule->no_of_students_allowed){
                return response()->json([
                'success' => false, 
                'message' => 'Maximum Join Limit Reached',
            ],422); 
            }
            
            $student_teacher_on_call_package = LiveClassMembershipStudent::where('order_number',$order_number)->where('package_id',$schedule->package_id)->where('status','active')->where('student_id',$student->id)->first();
            if(!$student_teacher_on_call_package){
                return  $this->notFound();
            }
            StudentLiveClassBooking::create([
                'class_id'=>$schedule->id,
                'order_id'=>$student_teacher_on_call_package->id,
                'student_id'=>$student->id,
                ]);
                $schedule->update(['no_of_students_joined'=>$schedule->no_of_students_joined +1]);
                    return response()->json([
                'success' => true,
                'message' => 'Booked Successfully!',
            ],201);
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ],400);
        }
    } 
    
    public function liveclassorderschedule($order_number)
    { 
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $student_orders = LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->where('status','active')->first();
            if(!$student_orders){
                return $this->notFound();
            }
            
            $schedules = LiveClassSchedule::where('package_id',$student_orders->package_id)->whereDate('date','>=',date('Y-m-d'))->where('status','active')->get();
            return response()->json([
                'success'=>true,
                'data' => LiveClassScheduleResource::collection($schedules),
                'message'=>'Get Successfully!'
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ]);  
        }
    } 
     public function liveclassscheduledate($order_number){
         $student = Student::findOrFail(Auth::user()->id);
$student_package = LiveClassMembershipStudent::where('student_id', $student->id)->where('order_number',$order_number)->pluck('package_id')->toArray();

$schedules = LiveClassSchedule::select('date', 'start_time', 'end_time')
    ->whereIn('package_id', $student_package)
    ->where('status','active')
    ->whereDate('date','>=',date('Y-m-d'))
    ->get();
   

// Initialize an empty array to hold the formatted schedules
$formattedSchedules = [];

// Loop through the schedules to organize by date
foreach ($schedules as $item) {
    // Check if the date already exists in the formattedSchedules
    if (!isset($formattedSchedules[$item->date])) {
        // If not, create a new entry for this date
        $formattedSchedules[$item->date] = [
            'date' => $item->date,
            'time' => [],
        ];
    }

    // Add the time slot to the date's entry
    $formattedSchedules[$item->date]['time'][] = [
        'startTime' => $item->start_time,
        'endTime' => $item->end_time,
    ];
}

// Reindex the formattedSchedules array to be a simple array
$formattedSchedules = array_values($formattedSchedules);
           return response()->json([
                'success'=>true,
                'data' => $formattedSchedules,
                'message'=>'Get Successfully!'
            ]);
    }
    
     public function bookliveclass(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $schedule = LiveClassSchedule::where('id',$request->schedule_id)->first();
            $schedulestudent = StudentLiveClassScheduleBooking::where('live_class_id',$request->schedule_id)->where('student_id',$student->id)->first();
            if($schedulestudent){
                return response()->json([
                'success' => false, 
                'message' => 'Already You Book this class!',
            ],422); 
            }
            if(!$schedule){
                
              return  $this->notFound();
            }
            if($schedule->no_of_students_allowed > $schedule->no_of_students_joined+1){
                return response()->json([
                'success' => false, 
                'message' => 'Maximum Join Limit Reached',
            ],422); 
            }
            
            $student_teacher_on_call_package = LiveClassMembershipStudent::where('order_number',$order_number)->where('package_id',$schedule->package_id)->where('status','active')->where('student_id',$student->id)->first();
            if(!$student_teacher_on_call_package){
                return  $this->notFound();
            }
            
            if(!$schedule){
                return response()->json([
                'success' => false, 
                'message' => 'No Schedule Found!',
            ],422); 
            }
            $start_time = Carbon::parse($schedule->start_time);
            $end_time = Carbon::parse($schedule->end_time);
            
            $diffInMinutes = $end_time->diffInMinutes($start_time);
            StudentLiveClassScheduleBooking::create([
                'live_class_id'=>$schedule->id,
                'booking_status'=>'booked',
                'status'=>'active',
                'orderd_id'=>$student_teacher_on_call_package->id,
                'student_id'=>$student->id,
                'package_id'=>$schedule->package_id,
                'total_live_class_time'=>$diffInMinutes,
                'teacher_id'=>$schedule->teacher_id,
                ]);
                $schedule->update(['no_of_students_joined'=>$schedule->no_of_students_joined +1]);
                    return response()->json([
                'success' => true,
                'message' => 'Booked Successfully!',
            ],201);
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ],400);
        }
    } 
    
     public function changebookliveclass(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $schedule = LiveClassSchedule::where('id',$request->schedule_id)->where('call_status','!=','completed')->first();
            $schedulestudent = StudentLiveClassScheduleBooking::where('live_class_id',$request->schedule_id)->where('student_id',$student->id)->first();
            $schedulestudentold = StudentLiveClassScheduleBooking::where('live_class_id',$request->schedule_old_id)->where('student_id',$student->id)->first();
            if($schedulestudent){
                return response()->json([
                'success' => false, 
                'message' => 'Already You Book this class!',
            ],422); 
            }
            if(!$schedule){
                
              return  $this->notFound();
            }
            if(!$schedulestudentold){
                
              return  $this->notFound();
            }
            
            if($schedule->no_of_students_allowed < $schedule->no_of_students_joined+1){
                return response()->json([
                'success' => false, 
                'message' => 'Maximum Join Limit Reached',
            ],422); 
            }
            
            $student_teacher_on_call_package = LiveClassMembershipStudent::where('order_number',$order_number)->where('package_id',$schedule->package_id)->where('status','active')->where('student_id',$student->id)->first();
            if(!$student_teacher_on_call_package){
                return  $this->notFound();
            }
            
            if(!$schedule){
                return response()->json([
                'success' => false, 
                'message' => 'No Schedule Found!',
            ],422); 
            }
            $start_time = Carbon::parse($schedule->start_time);
            $end_time = Carbon::parse($schedule->end_time);
            
            $diffInMinutes = $end_time->diffInMinutes($start_time);
            StudentLiveClassScheduleBooking::where('live_class_id',$request->schedule_old_id)->delete();
            StudentLiveClassScheduleBooking::create([
                'live_class_id'=>$schedule->id,
                // 'booking_status'=>'booked',
                'status'=>'active',
                'orderd_id'=>$student_teacher_on_call_package->id,
                'student_id'=>$student->id,
                'package_id'=>$schedule->package_id,
                'total_live_class_time'=>$diffInMinutes,
                'teacher_id'=>$schedule->teacher_id,
                ]);
                $schedule->update(['no_of_students_joined'=>$schedule->no_of_students_joined +1]);
                $schedulestudentold->update(['no_of_students_joined'=>$schedulestudentold->no_of_students_joined -11]);
                    return response()->json([
                'success' => true,
                'message' => 'Booked Successfully!',
            ],201);
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ],400);
        }
    }
    
     public function myliveclassscheduled(Request $request){ 
         $student = Student::findOrFail(Auth::user()->id);
    //      $student_orders = StudentLiveClassScheduleBooking::where('student_id',$student->id)->when($request->order_number, function ($query, $order_id) {
    //     $query->whereHas('studentorder', function ($query1) use ($order_id) {
    //         $query1->where('order_number', $order_id);
    //     });
    // })->pluck('package_id')->toArray(); 
         $schedulestudent = StudentLiveClassBooking::where('student_id',$student->id)->when($request->order_number, function ($query, $order_id) {
        $query->whereHas('studentorder', function ($query1) use ($order_id) {
            $query1->where('order_number', $order_id);
        });
    })->pluck('class_id')->toArray();
        $schedules = LiveClassSchedule::whereIn('schedule_id',$schedulestudent)->whereDate('date','>=',date('Y-m-d'))->where('status','active')->get();

           return response()->json([
                'success'=>true,
                'data' => LiveClassOrdeScheduleResource::collection($schedules),
                'message'=>'Get Successfully!'
            ]);
    }
    
    public function classhistory(){
        $student = Student::findOrFail(Auth::user()->id);
        $schedules = StudentLiveClassScheduleBooking::where('student_id',$student->id)->get();

           return response()->json([
                'success'=>true,
                'data' => LiveClassScheduleHistoryResource::collection($schedules),
                'message'=>'Get Successfully!'
            ]);
    }
    
    //  public function liveclassstartcall(Request $request,$order_number)
    // {
    //     try {
    //         $student = Student::findOrFail(Auth::user()->id);
    //         $schedulestudent = StudentLiveClassScheduleBooking::where('live_class_id',$request->schedule_id)->where('student_id',$student->id)->first();
    //         // if(!$schedulestudent){
    //         //     return response()->json([
    //         //     'success' => false, 
    //         //     'message' => 'Please Book first class then join!',
    //         // ],422); 
    //         // }
    //         $schedulestudentlive = StudentLiveClassBooking::where('student_id',$student->id)->when($request->order_number, function ($query, $order_id) {
    //     $query->whereHas('studentorder', function ($query1) use ($order_id) {
    //         $query1->where('order_number', $order_id);
    //     });
    // })->first();
    //         $schedule = LiveClassSchedule::where('id',$request->schedule_id)->where('schedule_id',$schedulestudentlive->class_id)->where('call_status','class on live')->first();
    //         $student_teacher_on_call_package = LiveClassMembershipStudent::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            
    //         if($schedule){
    //             if(true){
    //                  $ipAddress = $request->ip();
    //                  $location = "";
    //                   $response = Http::get("http://ipinfo.io/{$ipAddress}/json");
    //                   if ($response->successful()) {
    //                     $dataout = $response->json();
    //                     $location = $dataout['region']." , ".$dataout['city'] ?? '';
                        
    //                 }
    //                 if(!$schedulestudent){
    //                     $start_time = Carbon::parse($schedule->start_time);
    //                 $end_time = Carbon::parse($schedule->end_time);
                    
    //                 $diffInMinutes = $end_time->diffInMinutes($start_time);
    //                 StudentLiveClassScheduleBooking::updateOrCreate([
    //                     'student_id'=>$student->id,
    //                     'live_class_id'=>$schedule->id,
    //                     ],[
    //                     'student_id'=>$student->id,
    //                     'live_class_id'=>$schedule->id,
    //                     'teacher_id'=>$schedule->teacher_id,
    //                     'order_id'=>$student_teacher_on_call_package->id,
    //                     'package_id'=>$student_teacher_on_call_package->package_id,
    //                     'status'=>'active',
    //                     'join_at'=>date('H:i:s'),
    //                     'next_join_at'=>date('H:i:s'),
    //                     'total_time_joined'=>1,
    //                     'ip'=>($request->ip()),
    //                     'device_name'=>gethostbyaddr($ipAddress),
    //                     'location'=>$location,
    //                     'total_live_class_time'=>$diffInMinutes,
    //                     ]);
    //                 }else{
    //                     $schedulestudent->update([
    //                     'next_join_at'=>date('H:i:s'),
    //                     'total_time_joined'=>$schedulestudent->total_time_joined+1,
    //                     'ip'=>$request->ip(),
    //                     'device_name'=>gethostbyaddr($ipAddress),
    //                     // 'ip'=>$ipAddress,
    //                     // 'location'=>$location,
                        
    //                     ]);
    //                 }
                    
                    
    //                 // $schedule->update(['no_of_students_joined'=> $schedule->no_of_students_joined + 1]);
    //                  $type = 1;
    //          $method = PermissionSetting::where('id',2)->first();
            
    //         if($method->agora == "yes"){
    //           $types = "agora";  
    //         }else{
    //              $types = "zoom";  
    //         }
    //         $data = [];
    //         $data['room_uuid'] = $schedule->room_uuid;
    //          $data['id'] = $schedule->id;
    //         $data['teacher_uid'] = $schedule->teacher_uid;
    //         $data['teacher_screen_share_uid'] = $schedule->teacher_screen_share_uid;
            
    //         if($types == "zoom") {
               
    //                 try{
    //                     $meeting = $this->getmeeting($schedule->room_uuid);
    //                   $data['meeting_id'] = $meeting['id'];
    //                     $data['token'] = $this->generatetoken();
    //                     $data['signature'] = $this->generateSignature($meeting['id'],$type);
    //                       $data['password'] = $meeting['password'];
    //                 }catch(\Exception $ex){
                        
    //                 }
             

    //         }
    //         else
    //         {
    //             //dd($schedule->id);
    //             try {
    //                 $appID = env('AGORA_APP_ID');
    //                 $appCertificate = env('AGORA_APP_CERTIFICATE');
    //                 $channelName = (string)$schedule->id;
    //                 $user =  $student->name . mt_rand(1, 1000);
    //                 $role = RtcTokenBuilder::RoleSubscriber;
    //                 $expireTimeInSeconds = 3600;
    //                 $currentTimestamp = now()->getTimestamp();
    //                 $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;
    //                 $token = RtcTokenBuilder::buildTokenWithUserAccount($appID, $appCertificate, $channelName, $user, $role, $privilegeExpiredTs);
                    
    //                 $rtmtoken = AgoraRTM::generateToken($appID, $appCertificate, $user);
                    
    //                 $data['student_uid'] = $user;
    //                     $data['token'] = $token;
    //                     $data['rtm_token'] = $rtmtoken;
    //                     $data['app_id'] = $appID;
    //                     $data['app_certificate'] = $appCertificate;
                       
                    
    //             } catch (\Exception $ex) {
                    
    //             }
    //         }
    //             return response()->json([
    //             'success' => true,
    //             'type' => $types,
    //             'data' => $data,
    //             'live_stream_order_number' => $schedule->live_stream_order_number,
    //         ]);
                    
    //             }else{
    //                 return response()->json([
    //             'success' => false,
    //             'message' => 'Maximum limit reached to join!',
    //         ]);
    //             }
                
    //         }else{
    //             return response()->json([
    //             'success' => false,
    //             'message' => 'Class is Not Yet Started, Please Wait.',
    //         ]);
    //         }
            
    //     }  catch (\Exception $ex) {
    //         return response()->json([
    //             'success' => false,
    //             'msgText' => $ex->getMessage()."-".$ex->getLine(),
    //         ]);
    //     }
    // }
    
    public function liveclassstartcall(Request $request,$order_number)
{
    try {

        $student = Student::findOrFail(Auth::user()->id);

        $schedulestudent = StudentLiveClassScheduleBooking::where('live_class_id',$request->schedule_id)
            ->where('student_id',$student->id)
            ->first();

        // ✅ prevent crash if booking missing
        $schedulestudentlive = StudentLiveClassBooking::where('student_id',$student->id)
            ->when($request->order_number, function ($query, $order_id) {
                $query->whereHas('studentorder', function ($query1) use ($order_id) {
                    $query1->where('order_number', $order_id);
                });
            })->first();

        if(!$schedulestudentlive){
            return response()->json([
                'success' => false,
                'message' => 'Booking not found'
            ]);
        }

        $schedule = LiveClassSchedule::where('id',$request->schedule_id)
            ->where('schedule_id',$schedulestudentlive->class_id)
            ->where('call_status','class on live')
            ->first();

        if(!$schedule){
            return response()->json([
                'success' => false,
                'message' => 'Class is Not Yet Started, Please Wait.'
            ]);
        }

        $student_teacher_on_call_package = LiveClassMembershipStudent::where('order_number',$order_number)
            ->where('student_id',$student->id)
            ->firstOrFail();

        // 🌍 IP & Location
        $ipAddress = $request->ip();
        $location = "";

        try {
            $response = Http::timeout(2)->get("http://ipinfo.io/{$ipAddress}/json");
            if ($response->successful()) {
                $dataout = $response->json();
                $location = ($dataout['region'] ?? '') . ', ' . ($dataout['city'] ?? '');
            }
        } catch (\Exception $e) {}

        if(!$schedulestudent){

            $start_time = Carbon::parse($schedule->start_time);
            $end_time = Carbon::parse($schedule->end_time);
            $diffInMinutes = $end_time->diffInMinutes($start_time);

            StudentLiveClassScheduleBooking::updateOrCreate([
                'student_id'=>$student->id,
                'live_class_id'=>$schedule->id,
            ],[
                'student_id'=>$student->id,
                'live_class_id'=>$schedule->id,
                'teacher_id'=>$schedule->teacher_id,
                'order_id'=>$student_teacher_on_call_package->id,
                'package_id'=>$student_teacher_on_call_package->package_id,
                'status'=>'active',
                'join_at'=>date('H:i:s'),
                'next_join_at'=>date('H:i:s'),
                'total_time_joined'=>1,
                'ip'=>$ipAddress,
                'device_name'=>@gethostbyaddr($ipAddress),
                'location'=>$location,
                'total_live_class_time'=>$diffInMinutes,
            ]);

        } else {

            $schedulestudent->update([
                'next_join_at'=>date('H:i:s'),
                'total_time_joined'=>$schedulestudent->total_time_joined+1,
                'ip'=>$ipAddress,
                'device_name'=>@gethostbyaddr($ipAddress),
            ]);
        }

        $type = 1;
        $method = PermissionSetting::find(2);
        $types = ($method && $method->agora == "yes") ? "agora" : "zoom";

        $data = [];
        $data['room_uuid'] = $schedule->room_uuid;
        $data['id'] = $schedule->id;
        $data['teacher_uid'] = $schedule->teacher_uid;
        $data['teacher_screen_share_uid'] = $schedule->teacher_screen_share_uid;

        if($types == "zoom") {

            try{
                $meeting = $this->getmeeting($schedule->room_uuid);
                $data['meeting_id'] = $meeting['id'];
                $data['token'] = $this->generatetoken();
                $data['signature'] = $this->generateSignature($meeting['id'],$type);
                $data['password'] = $meeting['password'];
            }catch(\Exception $ex){}

        } else {

            try {
                $appID = env('AGORA_APP_ID');
                $appCertificate = env('AGORA_APP_CERTIFICATE');
                $channelName = (string)$schedule->id;

                // safer UID (no spaces)
                // $user = "student_".$student->id."_".mt_rand(1,999);
                $user =  $student->name . mt_rand(1, 1000);

                $role = RtcTokenBuilder::RolePublisher;
                $expireTimeInSeconds = 3600;
                $currentTimestamp = now()->getTimestamp();
                $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;

                $token = RtcTokenBuilder::buildTokenWithUserAccount(
                    $appID,
                    $appCertificate,
                    $channelName,
                    $user,
                    $role,
                    $privilegeExpiredTs
                );

                $rtmtoken = AgoraRTM::generateToken($appID, $appCertificate, $user);

                $data['student_uid'] = $user;
                $data['token'] = $token;
                $data['rtm_token'] = $rtmtoken;
                $data['app_id'] = $appID;
                $data['app_certificate'] = $appCertificate;

            } catch (\Exception $ex) {}
        }

        return response()->json([
            'success' => true,
            'type' => $types,
            'data' => $data,
            'live_stream_order_number' => $schedule->live_stream_order_number,
        ]);

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage()."-".$ex->getLine(),
        ]);
    }
}

   public function liveclassendcall($live_stream_id)
{
    try {

        $student = Student::findOrFail(Auth::user()->id);

        // safer than firstOrFail()
        $liveClass = LiveClassSchedule::where('live_stream_order_number', $live_stream_id)->first();

        if (!$liveClass) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found',
            ], 404);
        }

        $schedulestudent = StudentLiveClassScheduleBooking::where('live_class_id', $liveClass->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$schedulestudent) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance record not found',
            ], 404);
        }

        // ⏰ leave time
        $leaveat = now()->format('H:i:s');

        // ⏰ start time safety
        if (!$schedulestudent->next_join_at) {
            return response()->json([
                'success' => false,
                'message' => 'Join time missing',
            ]);
        }

        $start_time = Carbon::parse($schedulestudent->next_join_at);
        $end_time   = Carbon::parse($leaveat);

        // prevent negative values
       $seconds = max(0, $end_time->diffInSeconds($start_time));

$schedulestudent->update([
    'leave_at'   => $leaveat,
    'watch_time' => ($schedulestudent->watch_time ?? 0) + $seconds
]);


        return response()->json([
            'success' => true,
            'message' => 'Thanks for joining class!',
        ], 200);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

    
     public function interviewpackagedetail($slug)  
    { 
        $interview_package = InterviewPackage::where('slug',$slug)->first();
        if(!$interview_package){
            return response()->json([
            'success' => false,
            'data' => '',
            'message' => "Not Found",
        ],404);
        }
        $student = Student::findOrFail(Auth::user()->id);
            $package_cost_after_discount = $interview_package->cost_after_discount;
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst  ?? 0;
                $sgst_percentage = $gst_setting->sgst  ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                $igst_percentage = $gst_setting->igst  ?? 0;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type =isset($gst_setting) ? 'IGST' : null;
            }
            $interview_package->total_gst_percentage = round($total_gst_percentage,2);
            $interview_package->total_gst_amount = round($total_gst_amount,2);
            $interview_package->final_amount = round($final_amount,2);
            $interview_package->gst_type = $gst_type;
    
    $scheduleIds = InterviewScheduleDetailTeacher::where('package_id', $interview_package->id)
    ->pluck('id');
    
    $avg_rating = InterviewReview::whereIn('student_teacher_on_call_live_streaming_id', $scheduleIds)
    // ->where('is_approved', 1)
    ->avg('student_rating');

    // ✅ REAL COUNT
    $real_count = \App\InterviewMembershipStudent::where('package_id', $interview_package->id)
        ->where('payment_status', 'paid')
        ->distinct('student_id')
        ->count('student_id');

    // ✅ DISPLAY COUNT LOGIC
    $display_count = $interview_package->display_student_count > 0
        ? $interview_package->display_student_count + $real_count
        : $real_count;

    // ✅ ADD TO RESPONSE
    $interview_package->student_enrolled = $display_count;
    $interview_package->avg_rating = round($avg_rating ?? 0, 1);
    $interview_package->commission_name = optional($interview_package->competitive_commission)->name;
        return response()->json([
                'success'=>true,
                'data' => $interview_package, 
                'message'=>'Get Successfully!'
            ]);
    }
    
     public function submitOrderinterview(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'package_id' => 'required',
            'payment_method' => 'required',
            'online_payment_mode' => 'required_if:payment_method,online',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $live_class_package = InterviewPackage::findOrFail($request->package_id);
            $package_cost_after_discount = $live_class_package->cost_after_discount;

            $coupon = null;
            $coupon_discount = 0;
            $coupon_code = null;

            if (!empty($request->coupon_code)) {

                $coupon = Coupon::where('coupon_code', $request->coupon_code)
                ->whereIn('coupon_for', ['interviews','all'])
                    ->where('number_of_use_remaining', '>', 0)
                    ->where('status', 'active')
                    ->whereDate('active_from', '<=', now())
                    ->whereDate('active_till', '>=', now())
                    ->first();

                if ($coupon) {

                    if (
                        $package_cost_after_discount > $coupon->subtotal_range_begin
                        && $package_cost_after_discount < $coupon->subtotal_range_end
                    ) {

                        if ($coupon->discount_type == 'percentage') {

                            $discount = ($package_cost_after_discount * $coupon->discount) / 100;

                            $coupon_discount = ($discount < $coupon->max_discount)
                                ? $discount
                                : $coupon->max_discount;

                        } else {
                            $coupon_discount = $coupon->discount;
                        }

                        $coupon_code = $coupon->coupon_code;

                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'coupon_code' => ['Subtotal Not applicable']
                            ]
                        ]);
                    }

                } else {
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'coupon_code' => ['Enter Valid Coupon']
                        ]
                    ]);
                }
            }

            $order_cost_after_coupon_discount = $package_cost_after_discount - $coupon_discount;

            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $admin = User::where('id', 2)->firstOrFail();
            if ($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst ?? 0;
                $sgst_percentage = $gst_setting->sgst ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage / 100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage / 100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $order_cost_after_coupon_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                $igst_percentage = $gst_setting->igst ?? 0;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage / 100);
                $total_gst_amount = $igst_amount;
                $final_amount = $order_cost_after_coupon_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'IGST' : null;
            }

            $currentDate = date("Y-m-d"); // Get the current date in the "YYYY-MM-DD" format
            $futureDate = date('Y-m-d', strtotime('+' . $live_class_package->duration . ' months', strtotime($currentDate))); // Calculate the date 30 days in the future  
            $pay_transaction_number = Str::uuid();
            $transaction_number = generate_transaction_number('WALL');
            if ($request->payment_method == "wallet") {

                if ($student->wallet_amount < $final_amount) {
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'payment_method' => [
                                'Not Enough Balance in Wallet',
                            ],
                        ],
                    ]);
                }

                $data1 = array(
                    'student_id' => $student->id,
                    'amount' => $final_amount,
                    'wallet_amount_before_transaction' => $student->wallet_amount,
                    'wallet_amount_after_transaction' => $student->wallet_amount - $final_amount,
                    'transaction_type' => 'debit',
                    'payment_method' => $request->payment_method,
                    'transaction_number' => $transaction_number,
                    'transaction_detail' => '-',
                    'remark' => 'Purchase using Wallet',
                    'transaction_status' => 'success',
                    'transaction_approved' => 'yes',
                );
                StudentWalletHistory::create($data1);
                $student->update([
                    'wallet_amount' => $student->wallet_amount - $final_amount,
                ]);
                $paymentstatus = "paid";
                $status = "active";
            }
            if ($request->payment_method == "online") {
                $paymentstatus = "failed";
                $status = "pending";
            }
            $order_number = "ORD" . rand(1000000, 99999999);
            $order_cost_after_gst = $final_amount;
            $data = InterviewMembershipStudent::create([
                'student_id' => Auth::user()->id,
                'package_id' => $live_class_package->id,
                'no_of_interview' => $live_class_package->no_of_interview,
                'no_of_interview_pending' => $live_class_package->no_of_interview,
                'no_of_interview_completed' => 0,
                'order_number' => $order_number,
                'package_title' => $live_class_package->name,
                'package_price' => $live_class_package->cost_after_discount,
                'total_amount_paid' => $final_amount,
                // 'validity_till' => $futureDate,
                'total_gst' => $total_gst_amount,
                'gst_type' => $gst_type,
                'transaction_number' => $transaction_number,
                'pay_transaction_number' => $pay_transaction_number,
                'discount_ammount' => 0,
                'payment_method' => $request->payment_method,
                'online_payment_mode' => $request->online_payment_mode,
                'payment_status' => $paymentstatus,
                'status' => $status,
                'exam_type' => $live_class_package->exam_type,
                'exam_category_id' => $live_class_package->exam_category_id,
                'competitive_commission_id' => $live_class_package->competitive_commission_id,
                'competitive_topic_ids' => $live_class_package->competitive_topic_ids,
                'board_id' => $live_class_package->board_id,
                'grade_id' => $live_class_package->grade_id,
                'university_id' => $live_class_package->university_id,
                'course_id' => $live_class_package->course_id,
                'semester_id' => $live_class_package->semester_id,
                'total_hour' => $live_class_package->total_hour,
                'no_of_classes' => $live_class_package->no_of_interview,
                'coupon_discount' => $coupon_discount,
                'coupon_code' => $coupon_code,
                'order_cost_after_coupon_discount' => round($order_cost_after_coupon_discount, 2),
            ]);
            if ($request->payment_method == "wallet") {
                 if ($coupon && $coupon->number_of_use_remaining > 0) {
                    $coupon->increment('number_used');
                    $coupon->decrement('number_of_use_remaining');
                }
                return response()->json([
                    'success' => true,
                    'package_id' => $live_class_package->id ?? null,
                    'payment_method' => $request->payment_method,
                    'order_number' => $data->order_number,
                ]);
            }
            if ($request->payment_method == "online") {
                if ($request->online_payment_mode == 'razorpay') {
                    $api_key = ApiKey::where('id', 4)->firstOrFail();
                    $displayAmount = round($order_cost_after_gst, 2) * 100;
                    $paymentOption = array(
                        'receipt' => $order_number,
                        'amount' => $displayAmount,
                        'currency' => 'INR',
                        'notes' => array('key1' => 'value3', 'key2' => 'value2')
                    );
                    $api = new Api($api_key->client_key, $api_key->secret_key);
                    $paymentData = $api->order->create($paymentOption);
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'order_number' => $order_number,
                        'package_id' => $live_class_package->id ?? null,
                        'payment_method' => 'razorpay',
                        'key' => $api_key->client_key,
                        'amount' => $displayAmount,
                        'currency' => 'INR',
                        'name' => 'ExamToaster',
                        'logo' => '',
                        "prefill" => [
                            "name" => $student->name,
                            "email" => $student->email,
                            "contact" => $student->contact,
                        ],
                        "theme" => [
                            "color" => "#F37254"
                        ],
                        "order_id" => $paymentData['id'],
                    ]);
                } elseif ($request->online_payment_mode == 'cashfree') {
                    $api_key = ApiKey::where('id', 7)->firstOrFail();
                    $curl = curl_init();
                    $amount = round($order_cost_after_gst, 2);
                    $orderdata = [
                        "order_amount" => $amount,
                        "order_currency" => "INR",
                        "customer_details" => [
                            "customer_id" => $student->registration_number,
                            "customer_name" => $student->name,
                            "customer_email" => $student->email,
                            "customer_phone" => $student->contact ?? "7607770184"
                        ],
                        "order_meta" => [
                            "return_url" => url('/api/v1/submit-order-online-payment-cashfree-interview?order_id=' . $order_number)
                        ]
                    ];
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'POST',
                        CURLOPT_POSTFIELDS => json_encode($orderdata),
                        CURLOPT_HTTPHEADER => array(
                            'X-Client-Secret: ' . $api_key->secret_key,
                            'X-Client-Id: ' . $api_key->client_key,
                            'x-api-version: 2023-08-01',
                            'Content-Type: application/json',
                            'Accept: application/json'
                        ),
                    ));

                    $response = curl_exec($curl);

                    curl_close($curl);
                    $datar = json_decode($response, true);
                    $data->update(['pay_transaction_number' => json_decode($response)->order_id, 'transaction_detail' => $response, 'transaction_number' => generate_transaction_number('CASF')]);
                    return response()->json([
                        'success' => true,
                        'order_number' => $order_number,
                        'package_id' => $live_class_package->id ?? null,
                        'payment_method' => 'cashfree',
                        'data' => ['payment_session_id' => $datar['payment_session_id'], 'order_id' => $datar['order_id']],
                    ]);
                } elseif ($request->online_payment_mode == 'ccavenue') {
                    $working_key = env('CC_AVENUE_WORKING_KEY');
                    $access_code = env('CC_AVENUE_ACCESS_CODE');
                    $merchant_data = '';
                    $amount = round($order_cost_after_gst, 2);
                    $requestData1 = array(
                        "tid" => now(),
                        "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                        "order_id" => $order_number,
                        "amount" => $amount,
                        "currency" => "INR",
                        "redirect_url" => url('/submit-order-online-payment-interview'),
                        "cancel_url" => url('/submit-order-online-payment-interview'),
                        "language" => "En"
                    );
                    foreach ($requestData1 as $key => $value) {
                        $merchant_data .= $key . '=' . $value . '&';
                    }
                    $encrypted_data = $this->encrypt($merchant_data, $working_key); // Method for encrypting the data.
                    $production_url = 'https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest=' . $encrypted_data . '&access_code=' . $access_code;
                    return response()->json([
                        'success' => true,
                        'order_number' => $order_number,
                        'package_id' => $live_class_package->id ?? null,
                        'payment_method' => 'ccavenue',
                        'payment_url' => $production_url
                    ]);


                } else {
                    DB::rollback();
                    return response()->json([
                        'success' => false,
                        'code' => 422,
                        'errors' => [
                            'online_payment_mode' => [
                                'Method not available',
                            ],
                        ],
                    ]);
                }

            }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 400,
                'msgText' => $ex->getMessage() . "-" . $ex->getLine(),
            ]);
        }

    }
    
    public function submitOrderOnlinePaymentinterview(Request $request){
      DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            if($request->has('razorpay_payment_id')) {
                $package = InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = $request->online_payment_mode;
               
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $transaction_number = generate_transaction_number('RAZP');
                    $pay_transaction_number = $razorpay_order_id;
                    $payment_detail = array(
                        'razorpay_payment_id' => $razorpay_payment_id,
                        'razorpay_order_id' => $razorpay_order_id,
                        'razorpay_signature' => $razorpay_signature
                    );
                $package->update([
                    'online_payment_mode' => $online_payment_mode,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
                    'pay_transaction_number' => $pay_transaction_number,
                    'transaction_detail' => json_encode($payment_detail),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'order_number' => $package->order_number
                ]);
            } elseif($request->has('encResp')){
                    $workingKey=env("CC_AVENUE_WORKING_KEY");		
                	$encResponse=$request->encResp;			
                	$rcvdString=$this->decrypt($encResponse,$workingKey);			
                	$order_status="";
                	$decryptValues=explode('&', $rcvdString);
                	
                	$dataSize=sizeof($decryptValues);
                    $order_id = "";
                	$tracking_id = "";
                	$message = "";
                	for($i = 0; $i < $dataSize; $i++) 
                	{
                		$information=explode('=',$decryptValues[$i]);
                		if($i==3)	$order_status=$information[1];
                		if($i==8)	$message=$information[1];
                		if($i==0)	$order_id = $information[1];
                		if($i==1)	$tracking_id = $information[1];
                	}
                
                    
                	if($order_status==="Success")
                	{
                	    $package = InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'status' => 'active',
                            'payment_approved' => 'yes',
                            'pay_transaction_number' => $tracking_id,
                            'transaction_number' => generate_transaction_number('CC'),
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        DB::commit();
                     return redirect('https://theexamtime.com/thank-you/'.$request->order_number.'/'.$package->id);                	}
                	
                	else
                	{
                	    return redirect('https://theexamtime.com/thank-you/'.$request->order_number.'/'.$package->id);
                	
                	}
            }
        } catch (\Exception $ex) {
            DB::rollback();
        }  
    }
    
    public function submitOrderOnlinePaymentcashfreeinterview(Request $request){
         DB::beginTransaction();
        try {
           
            // $student = Student::findOrFail(Auth::user()->id);
            if($request->has('order_id')) {
                 $package = InterviewMembershipStudent::where('order_number',$request->order_id)->firstOrFail();
                 $student = Student::findOrFail($package->student_id);
                  $api_key = ApiKey::where('id',7)->firstOrFail();
                 $curl = curl_init();
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/'.$package->pay_transaction_number,
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'GET',
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $response1 = json_decode($response,true);
                if($response1 && $response1['order_status'] == "PAID"){
                   
                    $package->update([
                    'online_payment_mode' => 'cashfree',
                    'payment_status' => 'paid',
                    'order_status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $package->transaction_number,
                    'pay_transaction_number' => $package->pay_transaction_number,
                    'transaction_detail' => json_encode($response1),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                
                 if ($package->coupon_discount > 0 && !empty($package->coupon_code)) {

                        $coupon = Coupon::where('coupon_code', $package->coupon_code)->first();

                        if ($coupon && $coupon->number_of_use_remaining > 0) {
                            $coupon->increment('number_used');
                            $coupon->decrement('number_of_use_remaining');
                        }
                    }
                
                   
                DB::commit();
                return redirect('https://theexamtime.com/thank-you/'.$request->order_id.'/'.$package->id);
                // return response()->json([
                //     'success' => true,
                //     'order_number' => $student_package->order_number
                // ],200);
                }else{
                    return redirect('https://theexamtime.com/thank-you/'.$request->order_id);
                    return response()->json([
                    'success' => false,
                    'data' => ['payment_session_id'=>$response1['payment_session_id'],'order_id'=>$response1['order_id'],'order_status'=>$response1['order_status']],
                    'message' => 'Something went wrong!'
                ],200);
                }
                 
            }else{ 
                return response()->json([
                    'success' => false
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
            DB::rollback();
        }
    }
    
    public function invoiceinterview($order_number)
    {
        try {
           
            $student = Student::findOrFail(Auth::user()->id);
            $student_package = InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->first();
            $admin = User::where('id',2)->first();
            $data = [
                'student_package'=>$student_package,
                'admin'=>$admin,
                'student'=>$student,
                ];
            return response()->json([
                'success'=>true, 
                'data'=> new InvoiceInterviewResorce($data),
                'message'=>'Get Successfully!'
                ]);
        } catch (\Exception $ex) {

        }
    }
    
    public function intervieworders(){ 
         $student = Student::findOrFail(Auth::user()->id);
         $student_orders = InterviewMembershipStudent::where('student_id',$student->id)->orderBy('id','desc')->where('payment_status','paid')->get();
         $this->createInvoiceUrl($student, $student_orders, 'interviews');
           return response()->json([
                'success'=>true,
                'data' => InterviewOrderResource::collection($student_orders),
                'message'=>'Get Successfully!'
            ]);
    }
    
    public function uploadCV(Request $request)
{
    try {

        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:interview_membership_student,id',
            'cv' => 'required|file|mimes:pdf,doc,docx|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ]);
        }

        $student = Student::findOrFail(Auth::user()->id);
        $order = InterviewMembershipStudent::where('id', $request->order_id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        // =========================
        // 📁 UPLOAD FILE
        // =========================
        if ($request->hasFile('cv')) {

            $file = $request->file('cv');

            $filename = time().'_'.$file->getClientOriginalName();

            $path = $file->storeAs('cv_uploads', $filename, 'public');

            $order->update([
                'cv' => $path
            ]);
        }


        return response()->json([
            'success' => true,
            'message' => 'CV uploaded successfully'
        ]);

    } catch (\Exception $ex) {

        return response()->json([
            'success' => false,
            'message' => $ex->getMessage()
        ]);
    }
}
    
    public function interviewschedule($order_number){
        try { 
           
            $student = Student::findOrFail(Auth::user()->id);
            $student_package = \App\InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $schedules = InterviewScheduleDetailTeacher::where('package_id',$student_package->package_id)->where(function($query) use ($student) {
    $query->whereNull('student_id');
        //   ->orWhere('student_id', $student->id);
})->whereHas('interviewschedule',function($query){
                $query->where('status','active');
                })->get();
            return response()->json([
                'success'=>true,
                'data' => InterviewScheduleResource::collection($schedules),
                'message'=>'Get Successfully!'
            ]);
        } catch (\Exception $ex) {
            return response()->json([ 
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ]);  
        }
    } 
    
    public function interviewscheduledate($order_number){
         $student = Student::findOrFail(Auth::user()->id);
$student_package = \App\InterviewMembershipStudent::where('student_id', $student->id)->where('order_number',$order_number)->pluck('package_id')->toArray();

$schedules = InterviewScheduleDetailTeacher::select('date', 'start_time', 'end_time')
    ->whereIn('package_id', $student_package)
    ->where(function($query) use ($student) {
    $query->whereNull('student_id');
})
    ->whereHas('interviewschedule', function($query) {
        $query->where('status', 'active');
    })
    ->get();

// Initialize an empty array to hold the formatted schedules
$formattedSchedules = [];

// Loop through the schedules to organize by date
foreach ($schedules as $item) {
    // Check if the date already exists in the formattedSchedules
    if (!isset($formattedSchedules[$item->date])) {
        // If not, create a new entry for this date
        $formattedSchedules[$item->date] = [
            'date' => $item->date,
            'time' => [],
        ];
    }

    // Add the time slot to the date's entry
    $formattedSchedules[$item->date]['time'][] = [
        'startTime' => $item->start_time,
        'endTime' => $item->end_time,
    ];
}

// Reindex the formattedSchedules array to be a simple array
$formattedSchedules = array_values($formattedSchedules);
           return response()->json([
                'success'=>true,
                'data' => $formattedSchedules,
                'message'=>'Get Successfully!'
            ]);
    }
    
  public function myinteriewscheduled(Request $request)
{
    $student = Student::findOrFail(Auth::user()->id);

    // =========================
    // SCHEDULE LIST
    // =========================
    $student_orders = InterviewScheduleDetailTeacher::where('student_id', $student->id)
        ->when($request->order_number, function ($query, $order_id) {
            $query->whereHas('studentorder', function ($query1) use ($order_id) {
                $query1->where('order_number', $order_id);
            });
        })
        ->orderBy('date', 'desc')
        ->orderBy('start_time', 'desc')
        ->get();


    // =========================
    // BOOKED SCHEDULE COUNT
    // =========================
    $bookedCount = InterviewScheduleDetailTeacher::where('student_id', $student->id)
        ->when($request->order_number, function ($query, $order_id) {
            $query->whereHas('studentorder', function ($query1) use ($order_id) {
                $query1->where('order_number', $order_id);
            });
        })
        ->count();


    // =========================
    // COMPLETED & PENDING COUNT
    // =========================
    $membershipQuery = InterviewMembershipStudent::where('student_id', $student->id)
        ->when($request->order_number, function ($query, $order_id) {
            $query->where('order_number', $order_id);
        });

    $completedCount = $membershipQuery->sum('no_of_interview_completed');
    $pendingCount   = $membershipQuery->sum('no_of_interview_pending');


    // =========================
    // FINAL RESPONSE
    // =========================
    return response()->json([
        'success' => true,

        // 🔥 ALL COUNTS OUTSIDE
        'counts' => [
            'booked_schedules_count'   => $bookedCount,
            'no_of_interview_completed' => $completedCount,
            'no_of_interview_pending'   => $pendingCount,
        ],

        'data' => InterviewOrdeSchedulerResource::collection($student_orders),

        'message' => 'Get Successfully!'
    ]);
}
    
  public function checkInterviewPackagePurchased(Request $request, $slug)
{
    try {

        $student = Student::findOrFail(Auth::user()->id);

        if (!$slug) {
            return response()->json([
                'success' => false,
                'message' => 'Slug is required'
            ]);
        }

        // ✅ Get package
        $package = InterviewPackage::where('slug', $slug)->first();

        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found'
            ]);
        }

        // ✅ Get latest purchase
        $purchase = InterviewMembershipStudent::where('student_id', $student->id)
            ->where('package_id', $package->id)
            ->where('payment_status', 'paid')
            ->latest()
            ->first();


        // 👉 Not purchased yet
        if (!$purchase) {
            return response()->json([
                'success' => true,
                'can_purchase' => true,
                'message' => 'Package not purchased yet'
            ]);
        }

        /*
        |----------------------------------------------------------
        | USE DIRECT FIELDS (BEST 🔥)
        |----------------------------------------------------------
        */
        $total = $purchase->no_of_interview ?? 0;
        $completed = $purchase->no_of_interview_completed ?? 0;

        /*
        |----------------------------------------------------------
        | FINAL LOGIC
        |----------------------------------------------------------
        */
        if ($completed < $total) {

            return response()->json([
                'success' => true,
                'can_purchase' => false,
                'is_purchased' => true,
                'completed' => $completed,
                'total' => $total,
                'pending' => $purchase->no_of_interview_pending ?? ($total - $completed),
                'message' => 'You have unfinished interviews in this package'
            ]);

        } else {

            return response()->json([
                'success' => true,
                'can_purchase' => true,
                'is_purchased' => false,
                'message' => 'All interviews completed. You can purchase again'
            ]);
        }

    } catch (\Exception $ex) {

        return response()->json([
            'success' => false,
            'message' => $ex->getMessage()
        ]);
    }
}


public function checkLivePackagePurchased(Request $request, $slug)
{
    try {

        // ✅ Get logged-in student
        $student = Student::findOrFail(Auth::user()->id);

        if (!$slug) {
            return response()->json([
                'success' => false,
                'message' => 'Slug is required'
            ]);
        }

        // ✅ Get package
        $package = LiveClassPackage::where('slug', $slug)->first();

        if (!$package) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found'
            ]);
        }

        // ✅ Get latest paid purchase
        $purchase = LiveClassMembershipStudent::where('student_id', $student->id)
            ->where('package_id', $package->id)
            ->where('payment_status', 'paid')
            ->latest()
            ->first();

        // ❌ Not purchased yet
        if (!$purchase) {
            return response()->json([
                'success' => true,
                'can_purchase' => true,
                'is_purchased' => false,
                'message' => 'Package not purchased yet'
            ]);
        }

        // ✅ Lifetime package (no expiry)
        if (empty($purchase->validity_till)) {
            return response()->json([
                'success' => true,
                'can_purchase' => false,
                'is_purchased' => true,
                'message' => 'Lifetime package already purchased'
            ]);
        }

        // ❌ Expired package
        if (Carbon::parse($purchase->validity_till)->isPast()) {
            return response()->json([
                'success' => true,
                'can_purchase' => true,
                'is_purchased' => false,
                'message' => 'Package expired, you can repurchase'
            ]);
        }

        // ✅ Active package
        return response()->json([
            'success' => true,
            'can_purchase' => false,
            'is_purchased' => true,
            'message' => 'Package already active'
        ]);

    } catch (\Exception $ex) {

        return response()->json([
            'success' => false,
            'message' => $ex->getMessage()
        ]);
    }
}

    public function myinterviewhistory(Request $request)
{
    $student = Student::findOrFail(Auth::user()->id);

    $student_orders = InterviewScheduleDetailTeacher::where('student_id', $student->id)

        ->when($request->order_number, function ($query, $order_id) {
            $query->whereHas('studentorder', function ($query1) use ($order_id) {
                $query1->where('order_number', $order_id);
            });
        })

        ->where(function ($query) {
    $query->whereDate('date', '<', now()->toDateString())
          ->orWhere(function ($q) {
              $q->whereDate('date', now()->toDateString())
                ->whereTime('end_time', '<', now()->toTimeString());
          });
})

        ->orderBy('date','desc')
        ->orderBy('start_time','desc')
        ->get();

    return response()->json([
        'success' => true,
        'data' => InterviewOrdeSchedulerResource::collection($student_orders),
        'message' => 'Get Successfully!'
    ]);
}

    
    public function getinterviewschedule(Request $request){
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'date' => 'required',
            'start_time'=>'required',
            'end_time' => 'required',
            'order_number' => 'required',
        ]);
        
        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
        $student = Student::findOrFail(Auth::user()->id);
        $student_package = \App\InterviewMembershipStudent::where('student_id', $student->id)->where('order_number',$request->order_number)->pluck('package_id')->toArray();
        $schedules = InterviewScheduleDetailTeacher::where(function($query) use ($student) {
    $query->whereNull('student_id');
})->whereDate('date', $request->date)->whereIn('package_id',$student_package)->where('start_time',$request->start_time)->where('end_time',$request->end_time)
    ->whereHas('interviewschedule', function($query) {
        $query->where('status', 'active');
    })
    ->get();
 return response()->json([
                'success'=>true,
                'data' => InterviewScheduleResource::collection($schedules),
                'message'=>'Get Successfully!'
            ]);
        
    }
    
    public function notFound(){
        return response()->json([
                    'success'=>false,
                    'message'=>'Not Found',
                    ],404);
    }
     public function bookinterview(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $schedule = InterviewScheduleDetailTeacher::where('id',$request->schedule_id)->first();
            if(!$schedule){
              return  $this->notFound();
            }
            $student_teacher_on_call_package = InterviewMembershipStudent::where('order_number',$order_number)->where('package_id',$schedule->package_id)->where('student_id',$student->id)->first();
            if(!$student_teacher_on_call_package){
                return  $this->notFound();
            }
            if($student_teacher_on_call_package->no_of_interview_pending <=0){
                 return response()->json([
                    'success'=>false,
                    'message'=>'You have not any pending interview!',
                    ],422);
            }
            
            if(!$schedule){
                return response()->json([
                'success' => false, 
                'msgText' => 'No Schedule Found!',
            ],422); 
            }
            if($schedule->student_id){
               return response()->json([
                'success' => false,
                'msgText' => 'Already booked by another student!',
            ],422); 
            }else{
                $schedule->update([
                    'student_id'=> Auth::user()->id,
                    'order_id'=> $student_teacher_on_call_package->id,
                    'booking_status'=>'booked',
                    ]);
                    $student_teacher_on_call_package->update(['no_of_interview_pending'=>$student_teacher_on_call_package->no_of_interview_pending -1,'no_of_interview_completed'=>$student_teacher_on_call_package->no_of_interview_completed + 1]);
                    return response()->json([
                'success' => true,
                'msgText' => 'Booked Successfully!',
            ],201);
            }
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ],400);
        }
    } 
    
    public function bookinterviewrandomly(Request $request)
    {
         $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'date' => 'required',
            'start_time'=>'required',
            // 'end_time' => 'required',
            'order_number' => 'required',
        ]);
        
        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $order_number = $request->order_number;
              $student_package = \App\InterviewMembershipStudent::where('student_id', $student->id)->where('order_number',$request->order_number)->pluck('package_id')->toArray();
            $schedule = InterviewScheduleDetailTeacher::where(function($query) use ($student) {
    $query->whereNull('student_id');
})->whereDate('date', $request->date)->whereIn('package_id',$student_package)->whereNull('student_id')->where('start_time',$request->start_time)
    ->whereHas('interviewschedule', function($query) {
        $query->where('status', 'active');
    })
    ->inRandomOrder()->first();
    // dd($student_package);
            // $schedule = InterviewScheduleDetailTeacher::where('id',$request->schedule_id)->first();
            if(!$schedule){
              return  $this->notFound();
            }
            $student_teacher_on_call_package = InterviewMembershipStudent::where('order_number',$order_number)->where('package_id',$schedule->package_id)->where('student_id',$student->id)->first();
            
            if(!$student_teacher_on_call_package){
                return  $this->notFound();
            }
            if($student_teacher_on_call_package->no_of_interview_pending <=0){
                 return response()->json([
                    'success'=>false,
                    'message'=>'You have not any pending interview!',
                    ],422);
            }
            
            if(!$schedule){
                return response()->json([
                'success' => false, 
                'msgText' => 'No Schedule Found!',
            ],422); 
            }
            if($schedule->student_id){
               return response()->json([
                'success' => false,
                'msgText' => 'Already booked by another student!',
            ],422); 
            }else{
                $schedule->update([
                    'student_id'=> Auth::user()->id,
                    'order_id'=> $student_teacher_on_call_package->id,
                    'booking_status'=>'booked',
                    ]);
                    $student_teacher_on_call_package->update(['no_of_interview_pending'=>$student_teacher_on_call_package->no_of_interview_pending -1,'no_of_interview_completed'=>$student_teacher_on_call_package->no_of_interview_completed + 1]);
                    return response()->json([
                'success' => true,
                'msgText' => 'Booked Successfully!',
            ],201);
            }
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ],400);
        }
    }   
        
   public function startinterview(Request $request, $order_number)
{
    try {

        $student = Student::findOrFail(Auth::user()->id);


        $student_teacher_on_call_package = InterviewMembershipStudent::where('order_number', $order_number)
            ->where('student_id', $student->id)
            ->first();

        if (!$student_teacher_on_call_package) {
            return response()->json([
                'success' => false,
                'message' => 'Not Found',
            ], 404);
        }

        $schedule = InterviewScheduleDetailTeacher::where('id', $request->schedule_id)
            ->where('call_status', 'class on live')
            ->first();


        if (!$schedule) {
            return response()->json([
                'success' => false,
                'msgText' => 'Interview is Not Yet Started, Please Wait.',
            ]);
        }
        
     if ($schedule->call_status === 'completed' || $schedule->student_leave_at) {
    return response()->json([
        'success' => false,
        'message' => 'Interview already completed. You cannot join again.',
    ]);
}

        // ✅ 🌍 Track Student Join
        $ipAddress = $request->ip();
        $device = @gethostbyaddr($ipAddress);

        if (!$schedule->student_join_at) {

            // first join
            $schedule->update([
                'student_join_at'      => now()->format('H:i:s'),
                'student_last_join_at' => now()->format('H:i:s'),
                'student_total_joins'  => 1,
                'student_ip'           => $ipAddress,
                'student_device'       => $device,
            ]);

        } else {

            // reconnect case
            $schedule->update([
                'student_last_join_at' => now()->format('H:i:s'),
                'student_total_joins'  => $schedule->student_total_joins + 1,
                'student_ip'           => $ipAddress,
                'student_device'       => $device,
            ]);
        }

        // =============================
        // CALL CONNECTION LOGIC
        // =============================

        $type = 0;
        $method = PermissionSetting::where('id', 3)->first();

        $types = ($method && $method->agora == "yes") ? "agora" : "zoom";

        $data = [];
        $data['room_uuid'] = $schedule->room_uuid;
        $data['id'] = $schedule->id;
        $data['teacher_uid'] = $schedule->teacher_uid;
        $data['teacher_screen_share_uid'] = $schedule->teacher_screen_share_uid;

        if ($types == "zoom" && $schedule->room_uuid != "") {

            try {
                $meeting = $this->getmeeting($schedule->room_uuid);

                $data['meeting_id'] = $meeting['id'];
                $data['token'] = $this->generatetoken();
                $data['signature'] = $this->generateSignature($meeting['id'], $type);
                $data['password'] = $meeting['password'];

            } catch (\Exception $ex) {}
        }

        return response()->json([
            'success' => true,
            'type' => $types,
            'data' => $data,
            'live_stream_order_number' => $schedule->live_stream_order_number,
        ]);

    } catch (\Exception $ex) {

        return response()->json([
            'success' => false,
            'msgText' => $ex->getMessage() . "-" . $ex->getLine(),
        ]);
    }
}

    
    public function endinterview(Request $request,$schedule_id)
{
    try {

        $student = Student::findOrFail(Auth::user()->id);
        
        $schedule = InterviewScheduleDetailTeacher::where('id', $schedule_id)
        ->where('student_id', $student->id)
            ->first();

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Interview not found',
            ], 404);
        }

        if (!$schedule->student_last_join_at) {
            return response()->json([
                'success' => false,
                'message' => 'Join time missing',
            ]);
        }

        $leaveAt = now()->format('H:i:s');
        $startTime = Carbon::parse($schedule->student_last_join_at);
        $endTime   = Carbon::parse($leaveAt);

        // prevent negative values
        $seconds = max(0, $endTime->diffInSeconds($startTime));

       $schedule->update([
    'student_leave_at'   => $leaveAt,
    'student_watch_time' => ($schedule->student_watch_time ?? 0) + $seconds,
]);


        return response()->json([
            'success' => true,
            'message' => 'Interview ended successfully',
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

public function submitInterviewFeedback(Request $request, $schedule_id)
{
    DB::beginTransaction();

    try {
        $student = Auth::user();

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        // verify student attended interview
        $interview = InterviewScheduleDetailTeacher::where('id', $schedule_id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        // convert comma-separated teacher ids to array
        $teacherIds = array_filter(explode(',', $interview->teacher_id));

        foreach ($teacherIds as $teacherId) {

            InterviewReview::updateOrCreate(
                [
                    'student_teacher_on_call_live_streaming_id' => $interview->id,
                    'teacher_id'  => trim($teacherId),
                    'student_id'  => $student->id,
                ],
                [
                    'student_rating' => $request->rating,
                    'student_review' => $request->review,
                    'is_approved' => 0,
                ]
            );
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Interview feedback submitted.'
        ]);

    } catch (\Exception $e) {
        DB::rollback();

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ]);
    }
}

    public function generateAgoraToken($live_streaming_id,$uid)
    {
        try {
                $student = Student::findOrFail(Auth::user()->id);
                $appID = env('AGORA_APP_ID');
                $appCertificate = env('AGORA_APP_CERTIFICATE');
                $channelName = $live_streaming_id;
                $user = $uid;
                $role = RtcTokenBuilder::RolePublisher;
                $expireTimeInSeconds = 3600;
                $currentTimestamp = now()->getTimestamp();
                $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;
                $token = RtcTokenBuilder::buildTokenWithUserAccount($appID, $appCertificate, $channelName, $user, $role, $privilegeExpiredTs);
                
                $rtmtoken = AgoraRTM::generateToken($appID, $appCertificate, $uid);
                
                // $encodedToken = base64_encode($token);
                return response()->json([
                    'success' => true,
                    'token' => $token,
                    'rtm_token' => $rtmtoken,
                    'app_id' => $appID,
                    'app_certificate'=>$appCertificate
                ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage()."-".$ex->getLine(),
            ]);
        }
    }
    
    public function getStudentWhiteboard($liveStreamId)
{
    $stream = StudentTeacherOnCallLiveStreaming::where('id', $liveStreamId)->firstOrFail();

    // 1. Room UUID saved by teacher
    $roomUuid = $stream->room_uuid;

    // 2. Generate student room token (READER or WRITER)
    $response = Http::withHeaders([
        'token' => 'NETLESSSDK_YWs9SkU0WS1wM1RTVjhGbDJsQiZub25jZT0zZTY1MDNmMC0yYTVmLTExZWMtOTcyOC02ZjUyMGZjNjYxYWMmcm9sZT0wJnNpZz02YmE3MTA4Mzg0OTYyM2YxMGVhMmMwMTZmN2JmNzUyZTE1MDE5ZDFmN2NlM2U4YmE2MmQxNDY2OWZlYmFlYWI2',
        'Content-Type' => 'application/json',
        'region' => 'us-sv'
    ])->post(
        "https://api.netless.link/v5/tokens/rooms/{$roomUuid}",
        [
            'lifespan' => 3600000,
            'role' => 'reader' // or 'writer'
        ]
    );

    return response()->json([
        'room_uuid' => $roomUuid,
        'room_token' => 'NETLESSSDK_YWs9SkU0WS1wM1RTVjhGbDJsQiZub25jZT0zZTY1MDNmMC0yYTVmLTExZWMtOTcyOC02ZjUyMGZjNjYxYWMmcm9sZT0wJnNpZz02YmE3MTA4Mzg0OTYyM2YxMGVhMmMwMTZmN2JmNzUyZTE1MDE5ZDFmN2NlM2U4YmE2MmQxNDY2OWZlYmFlYWI2'
    ]);
}

    public function membershippackagedetail($slug)
    {
        $membership_package = MemberShipResourceModal::where('slug',$slug)->first();
        if(!$membership_package){
            return response()->json([
            'success' => false,
            'data' => '',
            'message' => "Not Found",
        ],404);
        }
        try { 
            
            $student = Student::findOrFail(Auth::user()->id);
            $membership = MemberShipResourceModal::where('slug',$slug)->first();
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $membership->price;
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst  ?? 0; 
                $sgst_percentage = $gst_setting->sgst  ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                $igst_percentage = $gst_setting->igst  ?? 0;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type =isset($gst_setting) ? 'IGST' : null;
            }
            $membership->total_gst_percentage = round($total_gst_percentage,2);
            $membership->total_gst_amount = round($total_gst_amount,2);
            $membership->final_amount = round($final_amount,2);
            $membership->gst_type = $gst_type;
        return response()->json([
                'success'=>true,
                'data' => $membership, 
                'message'=>'Get Successfully!'
            ]);
            
           
        } catch (\Exception $ex) { 
             return response()->json([
                'success' => false,
                'message' => $ex->getMessage()."-".$ex->getLine(),
            ]);
        } 
    } 
    
     public function submitOrdermembership(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'package_id' => 'required',
            'payment_method'=>'required',
            'online_payment_mode' => 'required_if:payment_method,online',
        ]);
        
        if($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ],422);
        }
            try {
                 $student = Student::findOrFail(Auth::user()->id);
            $membership = MemberShipResourceModal::findOrFail($request->package_id);
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $membership->price;
            $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
            $order_number = "ORD".rand(1000000,99999999);
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst  ?? 0;
                $sgst_percentage = $gst_setting->sgst  ?? 0;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
            } else {
                $igst_percentage = $gst_setting->igst  ?? 0;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type =isset($gst_setting) ? 'IGST' : null;
            }
                    $prevmembership = TrainingResourceMemberShipUserModal::where('student_id',Auth::user()->id)->where('payment_status','paid')->whereDate('validity_till', '>', date('Y-m-d'))->first(); 

                    $currentDate = date("Y-m-d");
                    
                    // Calculate remaining days from previous membership, if any
                    $additionalDays = 0;
                    if ($prevmembership) {
                        $validityTill = $prevmembership->validity_till;
                        $additionalDays = (strtotime($validityTill) - strtotime($currentDate)) / (60 * 60 * 24); // Calculate remaining days
                    }
                    
                    // Determine new validity based on membership type
                    if ($membership->time == "monthly") {
                        $baseDays = 30; // For monthly membership
                    } else {
                        $baseDays = 365; // For yearly membership
                    }
                    
                    // Add base days + additional remaining days
                    $futureDate = date("Y-m-d", strtotime($currentDate . " +" . ($baseDays + $additionalDays) . " days"));


                $pay_transaction_number = Str::uuid();
                $transaction_number = generate_transaction_number('WALL');
                if($request->payment_method=="wallet"){
                    if($student->wallet_amount < $final_amount) {
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'payment_method' => [
                                    'Not Enough Balance in Wallet',
                                ],
                            ],
                        ]);
                    }
                    $data1 = array(
                            'student_id' => $student->id,
                            'amount' => $final_amount,
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' => $student->wallet_amount - $final_amount,
                            'transaction_type' => 'debit',
                            'payment_method' => $request->payment_method,
                            'transaction_number' => $transaction_number,
                            'transaction_detail' => '-',
                            'remark' => 'Purchase using Wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        );
                        StudentWalletHistory::create($data1);
                        $student->update([
                            'wallet_amount' => $student->wallet_amount - $final_amount,
                        ]); 
                        $paymentstatus = "paid";
                        $status = "active";
                }
                if($request->payment_method=="online"){
                    $paymentstatus = "failed";
                    $status = "pending";
                }
                    
                    $order_cost_after_gst = $final_amount;
               $data =  TrainingResourceMemberShipUserModal::create([
                    'student_id' => Auth::user()->id,
                    'membership_id' => $membership->id,
                    'order_number' => $order_number,
                    'package_title' => $membership->title,
                    'package_price' => $membership->price,
                    'package_maximum_use' => $membership->maximum_resource_use,
                    'package_per_day_max' => $membership->maximum_per_day_download,
                    'time_period' => $membership->time,
                    'unlimited' => $membership->unlimited,
                    'transaction_number' => $transaction_number,
                    'pay_transaction_number' => $pay_transaction_number,
                    'total_use' => 0,
                    'total_amount_paid' => $final_amount,
                    'validity_till' => $futureDate,
                    'total_gst' => $total_gst_amount,
                    'gst_type' => $gst_type,
                    'discount_ammount' => 0,
                    'payment_method' => $request->payment_method,
                    'online_payment_mode' => $request->online_payment_mode,
                    'payment_status' => $paymentstatus,
                    'status' => $status,
                ]);
                if($request->payment_method=="wallet"){
                   return response()->json([
                    'success' => true,
                    'payment_method' => $request->payment_method,
                    'order_number' => $data->order_number, 
                    'package_id' => $membership->id  ?? null,
                ]); 
                }
                if($request->payment_method=="online"){
                  if($request->online_payment_mode == 'razorpay') {
                        $api_key = ApiKey::where('id',4)->firstOrFail();
                        $displayAmount = round($order_cost_after_gst,2) * 100;
                        $paymentOption = array(
                            'receipt' => $order_number,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'notes'=> array('key1'=> 'value3','key2'=> 'value2')
                        );
                        $api = new Api($api_key->client_key,$api_key->secret_key);
                        $paymentData = $api->order->create($paymentOption);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $membership->id  ?? null,
                            'payment_method' => 'razorpay',
                            'key' => $api_key->client_key,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'name' => 'ExamToaster',
                            'logo' => '',
                            "prefill"=>[
                                "name" => $student->name,
                                "email" => $student->email,
                                "contact" => $student->contact,
                            ],
                            "theme"=>[
                                "color"=>"#F37254"
                            ],
                            "order_id"=>$paymentData['id'],
                        ]);
                    } else if($request->online_payment_mode == 'cashfree') {
                        $api_key = ApiKey::where('id',7)->firstOrFail();
                       $curl = curl_init();
                        $amount = number_format($order_cost_after_gst,2);
                        
                        $amount = str_replace(',', '', $amount);
                        $amount = (float) $amount;
                        
                        
                    $orderdata = [
                         "order_id" => $order_number,
                       "order_amount" => $amount > 100 ? 100 : $amount,//$amount, 
                       "order_currency" => "INR",  
                       "customer_details" => [
                             "customer_id" => $student->registration_number, 
                             "customer_name" => $student->name, 
                             "customer_email" => $student->email, 
                             "customer_phone" => $student->contact ?? "7607770184" 
                          ], 
                       "order_meta" => [
                                "return_url" => url('/api/v1/submit-order-online-payment-cashfree-membership?order_id='.$order_number)
                             ] 
                    ]; 
                    
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                    'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                //dd($response);
                curl_close($curl);
                $datar = json_decode($response,true);
                $data->update(['pay_transaction_number'=>json_decode($response)->order_id,'transaction_detail'=>$response,'transaction_number'=>generate_transaction_number('CASF')]);
                return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $membership->id  ?? null,
                            'payment_method' => 'cashfree',
                            'data' => ['payment_session_id'=>$datar['payment_session_id'],'order_id'=>$datar['order_id']],
                        ]);
                    }else if($request->online_payment_mode == 'ccavenue'){
                        $working_key= env('CC_AVENUE_WORKING_KEY');
                    	$access_code= env('CC_AVENUE_ACCESS_CODE');
                    	$merchant_data='';
                    	$amount = round($order_cost_after_gst,2);
                    	$requestData1 = array(
                                "tid" => now(),
                                "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                                "order_id" => $order_number,
                                "amount" => $amount, 
                                "currency" => "INR",
                                "redirect_url" => url('/submit-order-online-payment-membership'),
                                "cancel_url" => url('/submit-order-online-payment-membership'),
                                "language" => "En"
                            );
                    	foreach ($requestData1 as $key => $value){
                    		$merchant_data.=$key.'='.$value.'&';
                    	}
                    	$encrypted_data=$this->encrypt($merchant_data,$working_key); // Method for encrypting the data.
                        $production_url='https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest='.$encrypted_data.'&access_code='.$access_code;
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'package_id' => $membership->id  ?? null,
                            'payment_method' => 'ccavenue',
                            'payment_url' => $production_url
                        ]);
                        
                        
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'online_payment_mode' => [
                                    'Method not available',
                                ],
                            ],
                        ]);
                    }  
                    
                }
                
                    
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ]);
            }
        
    }
     public function submitOrderOnlinePaymentmembership(Request $request){
      DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            if($request->has('razorpay_payment_id')) {
                $package = TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = 'razorpay';
                
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $transaction_number = generate_transaction_number('RAZP');
                    $pay_transaction_number = $razorpay_order_id;
                    $payment_detail = array(
                        'razorpay_payment_id' => $razorpay_payment_id,
                        'razorpay_order_id' => $razorpay_order_id,
                        'razorpay_signature' => $razorpay_signature
                    );
                $package->update([
                    'online_payment_mode' => $online_payment_mode,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
                    'pay_transaction_number' => $pay_transaction_number,
                    'transaction_detail' => json_encode($payment_detail),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'order_number' => $package->order_number
                ]);
            } elseif($request->has('encResp')){
                    $workingKey=env("CC_AVENUE_WORKING_KEY");		
                	$encResponse=$request->encResp;			
                	$rcvdString=$this->decrypt($encResponse,$workingKey);			
                	$order_status="";
                	$decryptValues=explode('&', $rcvdString);
                	
                	$dataSize=sizeof($decryptValues);
                    $order_id = "";
                	$tracking_id = "";
                	$message = "";
                	for($i = 0; $i < $dataSize; $i++) 
                	{
                		$information=explode('=',$decryptValues[$i]);
                		if($i==3)	$order_status=$information[1];
                		if($i==8)	$message=$information[1];
                		if($i==0)	$order_id = $information[1];
                		if($i==1)	$tracking_id = $information[1];
                	}
                
                    
                	if($order_status==="Success")
                	{
                	    $package = TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => generate_transaction_number('CC'),
                            'pay_transaction_number' => $tracking_id,
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        DB::commit();
                	    return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$package->id);		
                	}
                	else
                	{
                	     return redirect('https://theexamtime.com/thank-you/'.$order_id.'/'.$package->id);
                	
                	}
            }
        } catch (\Exception $ex) {
            DB::rollback();
        }  
    }
    
   
     public function submitOrderOnlinePaymentcashfreemembership(Request $request){
         DB::beginTransaction();
        try {
           
            // $student = Student::findOrFail(Auth::user()->id);
            if($request->has('order_id')) {
                 $package = TrainingResourceMemberShipUserModal::where('order_number',$request->order_id)->firstOrFail();
                 $student = Student::findOrFail($package->student_id);
                  $api_key = ApiKey::where('id',7)->firstOrFail();
                 $curl = curl_init();
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/'.$package->pay_transaction_number,
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'GET',
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $response1 = json_decode($response,true);
                if($response1 && $response1['order_status'] == "PAID"){
                   
                    $package->update([
                    'online_payment_mode' => 'cashfree',
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $package->transaction_number,
                    'pay_transaction_number' => $package->pay_transaction_number,
                    'transaction_detail' => json_encode($response1),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
                
                   
                DB::commit();
                return redirect('https://theexamtime.com/thank-you/'.$request->order_id.'/'.$package->id);
                // return response()->json([
                //     'success' => true,
                //     'order_number' => $student_package->order_number
                // ],200);
                }else{
                    return redirect('https://theexamtime.com/thank-you/'.$request->order_id.'/'.$package->id);
                    return response()->json([
                    'success' => false,
                    'data' => ['payment_session_id'=>$response1['payment_session_id'],'order_id'=>$response1['order_id'],'order_status'=>$response1['order_status']],
                    'message' => 'Something went wrong!'
                ],200);
                }
                 
            }else{ 
                return response()->json([
                    'success' => false
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
            DB::rollback();
        }
    }
     public function invoicemembership($order_number)
    {
        try {
           
            $student = Student::findOrFail(Auth::user()->id);
            $student_package = TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('order_number',$order_number)->first();
            $admin = User::where('id',2)->first();
            $data = [
                'student_package'=>$student_package,
                'admin'=>$admin,
                'student'=>$student,
                ];
            return response()->json([
                'success'=>true, 
                'data'=> new InvoiceMembershipResorce($data),
                'message'=>'Get Successfully!'
                ]);
        } catch (\Exception $ex) {

        }
    }
     
    
    public function membershiporders(){ 
         $student = Student::findOrFail(Auth::user()->id);
         $student_orders = TrainingResourceMemberShipUserModal::where('student_id',$student->id)->orderBy('id','desc')->where('payment_status','paid')
        //  ->where('payment_approved','yes')
         ->get();
         
         $this->createInvoiceUrl($student, $student_orders, 'resources');
         
         $student_orderslatest = TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('payment_status','paid')
        ->orderBy('validity_till','desc')
         ->first();
         $student_ordersoldesct = TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('payment_status','paid')
        ->orderBy('validity_till','asc')
         ->first();
           return response()->json([
                'success'=>true,
                'data' => MembershipOrderResource::collection($student_orders),
                'carddata' => $student_orderslatest ? new MembershipOrderResource($student_orderslatest) : "",
                'nearexpiredata' => $student_orderslatest ? new MembershipOrderResource($student_ordersoldesct) : "",
                'message'=>'Get Successfully!'
            ]);
    }
     public function gettrainingresourcepdf(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'resource_id' => 'required',
            'type' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $requestData['student_id'] = Auth::user()->id;
                $requestData['date'] = date('Y-m-d');
                $freeresource = \App\FreeResourceModal::first();
                $todaytotalview = \App\TrainingResourceUserDownloadModal::where('student_id',$requestData['student_id'])->where('resource_id',$requestData['resource_id'])->where('type',$requestData['type'])->where('date',date('Y-m-d'))->count();
                $totalview = \App\TrainingResourceUserDownloadModal::where('student_id',$requestData['student_id'])->where('type',$requestData['type'])->count();
                // $membershipuser = \App\TrainingResourceMemberShipUserModal::where('student_id',Auth::user()->id)->where('validity_till','>=',date('Y-m-d'))->where('status','active')->latest()->first();
                $membershipuser = \App\TrainingResourceMemberShipUserModal::where('student_id', Auth::user()->id)
                //->where('validity_till', '>=', date('Y-m-d'))
                //->where('status', 'active')
                ->whereColumn('package_maximum_use', '>', 'total_use')
                ->orderBy('validity_till', 'asc') // Sort by nearest validity_till
                ->first();
                //dd($membershipuser);
                if($membershipuser){
                    if($request->type=="paid"){
                        if($membershipuser->unlimited == "yes"){
                            $limtviewt = 99999999999999999999999999999999999999;
                        }else{
                          $limtviewt = $membershipuser->package_maximum_use;  
                        }
                        
                    }else{
                        if($freeresource->paid_user_unlimited_download == "yes"){
                        $limtviewt = 99999999999999999999999999999999999;
                        }else{
                            $limtviewt = $freeresource->paid_user_max_dwnload_limit;
                        }
                    }
                }else{
                    if($freeresource->free_user_unlimited_download == "yes"){
                        $limtviewt = 99999999999999999999999999999999999;
                    }else{
                        $limtviewt = $freeresource->free_user_max_dwnload_limit;
                    }
                    
                }
                // if($limtviewt <= $totalview){
                //     return response()->json([
                //     'success' => false,
                //     'message' => 'You Exceeds Maximum limit for download or view',
                // ]); 
                // }
                
                $limtview = 0;
                if($membershipuser){
                    if($request->type=="paid"){
                        $limtview = $membershipuser->package_per_day_max;
                        $exists = \App\TrainingResourceUserDownloadModal::where('student_id',Auth::user()->id)->where('resource_id',$request->resource_id)->first();
                        if(!$exists){
                             $membershipuser->update(['total_use'=>$membershipuser->total_use +1,]);
                        }
                       
                        $requestData['order_id'] = $membershipuser->id;
                    }else{
                        $limtview = $freeresource->paid_user_per_day_download_limit;
                    }
                }else{
                    $limtview = $freeresource->free_user_per_day_download_limit;
                }
                if($limtview > $todaytotalview){
                    \App\TrainingResourceUserDownloadModal::updateOrCreate(
                    ['resource_id' => $request->resource_id, 'student_id' => $requestData['student_id']], 
                    $requestData
                );

                $resource = \App\TrainingResource::where('id',$request->resource_id)->first();
                $otherresource = \App\TrainingResource::where('exam_category_id',$resource->exam_category_id)->where('id','!=',$resource->id)->get();
                return response()->json([
                    'success' => true,
                    'pdf' => isset($resource) ? $resource->pdf :"",
                    'video' => isset($resource) ? $resource->video :"",
                    'link' => isset($resource) ? $resource->link :"",
                    'type' => isset($resource) ? $resource->type :"",
                    'content' => isset($resource) ? $resource->content :"",
                    'short_description' => isset($resource) ? $resource->short_description :"",
                    'title' => isset($resource) ? $resource->title :"",
                    'mode' => isset($resource) ? $resource->mode :"",
                    'otherresource' => $otherresource,
                ]);
                }else{
                   return response()->json([
                    'success' => false,
                    'message' => 'You Exceeds Maximum limit today for download or view',
                ]); 
                }
            }catch(\Exception $ex){
               return response()->json([
                    'success' => false,
                    'message' => $ex->getMessage(),
                ]);  
            }
        }
    }
    
    public function storenotes(Request $request){
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'content' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        $requestData['student_id'] = Auth::user()->id;
       
            StudentNote::updateOrCreate(['id'=>$request->id],$requestData);
        
        return response()->json([
                    'success' => true,
                    'message' => $request->id ? "Updated Successfully!" :"Added Successfully!",
                    
                ]);
    }
    public function deletenotes($id){
        $note = StudentNote::where('student_id',Auth::user()->id)->where('id',$id)->delete();
       return response()->json([
                    'success' => true,
                    'message' => "Deleted Successfully!"
                    
                ]);
    }
    public function getnotes(Request $request){
        if($request->resource_id){
             $data = StudentNote::where('student_id',Auth::user()->id)->where('resource_id',$request->resource_id)->first(['id','title','content']);
        }else{
             $data = StudentNote::where('student_id',Auth::user()->id)->get(['id','title','content']);
        }
       
       return response()->json([
        'success' => true,
        'data' => $data,
        'message' => "Get Successfully!",
        
    ]);
    }
    public function editnotes($id){ 
        $data = StudentNote::where('student_id',Auth::user()->id)->where('id',$id)->first(['id','title','content']);
       return response()->json([
        'success' => true,
        'data' => $data,
        'message' => "Get Successfully!",
        
    ]);
    }
    public function attemptFreeTest(Request $request)
    {
        DB::beginTransaction();
        try {
            $packid = "";
            $student = Student::findOrFail(Auth::user()->id);
            $test = Test::where('id',$request->test_id)
    ->where('status','active')
    ->where('is_current_version',1)
    ->first();
            $attempt = StudentTestAttempt::firstOrNew([
                'test_id'       => $request->test_id,
                'student_id'    => $student->id,
                'purchase_type' => 'free_test',
            ]);
            
            if (! $attempt->exists) {
                $attempt->attempted_number = 0; 
                $attempt->package_id = null;
            }
            
            $attempt->re_attempt_allowed =
                $test->number_of_re_attempt_allowed > 0 ? 'yes' : 'no';
            
            $attempt->re_attempt_number =
                $test->number_of_re_attempt_allowed;
            
            $attempt->save();
            
            
            $student_package_test = StudentPackageTest::where('test_id', $request->test_id)
                ->where('student_id', $student->id)
                ->where('created_at', '>', Carbon::parse('2026-02-01'))
                ->where('purchase_type', 'free_test')
                ->latest()
                ->first();
            if($student_package_test)
            {
                
                if ($student_package_test->re_attempt_allowed === 'no') {
            
                    if ($student_package_test->test_attempt_number == 0) {
                        $packid = $student_package_test->id;
                    } else {
                        
                        $packid ="";
                    }
            
                }
                // CASE 2: Reattempt allowed
                if ($student_package_test->re_attempt_allowed === 'yes') {
            
                    // Limit reach ho chuki hai
                    if ($student_package_test->test_attempt_number > $student_package_test->re_attempt_number) {
                        $packid ="";
                    }
            
                    
                    $packid = $student_package_test->id;
                }
            }
            if($packid !="")
            {
                return response()->json([
                   'success'=>true,
                   'id'=>$packid,
                   'message'=>'Suceesfully Added'
                 ]);
            }
            
             
            $studentPackageDetailTestsData = array(
                'student_id' => $student->id,
                'studentpackage_id' => Null,
                'studentpackagedetail_id' => Null,
                'test_language' => $test->language,
                'purchase_type' => 'free_test',
                'paper_type' => $test->paper_type,
                'exam_type' => $test->exam_type,
                'year' => $test->year,
                'competitive_commission_id' => $test->competitive_commission_id,
                'exam_category_id' => $test->exam_category_id,
                'competitive_topic_ids' => $test->competitive_topic_ids,
                'board_id' => $test->board_id,
                'grade_id' => $test->grade_id,
                'university_id' => $test->university_id,
                'course_id' => $test->course_id,
                'semester_id' => $test->semester_id,
                'questioncategory' => $test->questioncategory,
                'subject_id' => $test->subject_id,
                'testpackage_id' => Null,
                'test_series_id' => Null,
                'test_id' => $test->id,
                'name' => $test->name,
                'duration' => $test->duration,
                'test_level_id' => $test->test_level_id,
                'total_questions' => $test->total_questions,
                'total_marks' => $test->total_marks,
                'test_instruction_id' => $test->test_instruction_id,
                'result_date_time' => $test->result_date_time,
                'test_solution_url' => $test->test_solution_url,
                'test_result_system' => $test->test_result_system,
                'testmode' => $test->testmode,
                'cost' => $test->cost,
                'discount' => $test->discount,
                'cost_after_discount' => $test->cost_after_discount,
                'pdf_cost' => $test->pdf_cost,
                'pdf' => $test->generate_pdf,
                'security_mode' => $test->securitymode,
                'question_shuffling' => $test->question_shuffling,
                //'re_attempt_allowed' => $test->reattempt,
                //'re_attempt_number' => $test->number_of_re_attempt_allowed,
                're_attempt_allowed' => $test->number_of_re_attempt_allowed > 0 ? "yes" : "no",
                're_attempt_number' => $test->number_of_re_attempt_allowed,
                'calculator_allowed' => $test->calculator_allowed,
                'equation_from_browser' => $test->equation_from_browser ?? "no",
                'has_negative_marks' => $test->has_negative_marks,
                'question_type_mcq' => $test->question_type_mcq ?? "no",
                'number_of_questions_mcq' => $test->total_questions_mcq,
                'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                'question_type_mca' => $test->question_type_mca ?? "no",
                'number_of_questions_mca' => $test->total_questions_mca,
                'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                'question_type_digit_numeric' => $test->question_type_digit_numeric ?? "no",
                'number_of_questions_digit_numeric' => $test->total_questions_digit_numeric,
                'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                'question_type_passage' => $test->question_type_passage ?? "no",
                'number_of_questions_passage' => $test->total_questions_passage,
                'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                'question_type_reasoning' => $test->question_type_reasoning ?? "no",
                'number_of_questions_reasoning' => $test->total_questions_reasoning,
                'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                'question_type_true_false' => $test->question_type_true_false ?? "no",
                'number_of_questions_true_false' => $test->total_questions_true_false,
                'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                
                'question_type_fill_in_the_blank' => $test->question_type_fill_in_the_blank ?? "no",
                'number_of_questions_fill_in_the_blank' => $test->total_questions_fill_in_the_blank ?? 0,
                'positive_marks_per_question_fill_in_the_blank' => $test->positive_marks_per_question_fill_in_the_blank,
                'negative_marks_per_question_fill_in_the_blank' => $test->negative_marks_per_question_fill_in_the_blank,
                'purchasing_type' => 'free_test',
                'section_details' => $test->section_details,
                'has_section' => $test->has_section,
            
                'is_previous' => Null,
                'test_validity' => 30,
            );
            if($request->payment_method == 'online') {
                $studentPackageDetailTestsData['test_activation_date'] = now()->toDateString();
                $studentPackageDetailTestsData['test_expiry_date'] = now()->addDay(30)->toDateString();
                $studentPackageDetailTestsData['test_status'] = 'active';
            } else {
                $studentPackageDetailTestsData['test_activation_date'] = Null;
                $studentPackageDetailTestsData['test_expiry_date'] = Null;
                $studentPackageDetailTestsData['test_status'] = 'pending';
            }
            $student_package_test = StudentPackageTest::create($studentPackageDetailTestsData);
            
            $quetestDetails = TestDetail::where('test_id', $test->id)
            ->get()
            ->keyBy('question_id'); // map by question_id
            
            $question_ids = Testdetail::where('test_id',$test->id)->pluck('question_id')->toArray();
            $questions = Question::whereIn('id',$question_ids)->get();
           // dd($questions);
            
            if(isset($questions) && count($questions)>0) {
                foreach($questions as $question) {
                    $qtdetail = $quetestDetails[$question->id] ?? null;
                    
                    $d = StudentPackageTestQuestion::create([
                        'student_id' => $student->id,
                        'studentpackage_id' => Null,
                        'studentpackagedetail_id' => Null,
                        'student_package_test_id' => $student_package_test->id,
                        'exam_type' => $question->exam_type,
                        'competitive_commission_id' => $question->competitive_commission_id,
                        'exam_category_id' => $question->exam_category_id,
                        'competitive_topic_id' => $question->competitive_topic_id,
                        'board_id' => $question->board_id,
                        'grade_id' => $question->grade_id,
                        'university_id' => $question->university_id,
                        'course_id' => $question->course_id,
                        'semester_id' => $question->semester_id,
                        'subject_id' => $question->subject_id,
                        'topic_id' => $question->topic_id,
                        'test_level_id' => $question->test_level_id,
                        'haveinstruction' => $question->has_instruction,
                        'haveoptione' => $question->has_option_e,
                        'havesolution' => $question->has_solution,
                        'havepassage' => $question->havepassage ?? "no",
                        'questiontype' => $question->question_type,
                        'questionlanguage' => $question->language,
                        'instruction' => $question->instruction,
                        'question' => $question->question,
                        'passagecode' => $question->passagecode,
                        'column1option' => $question->column1option,
                        'column2option' => $question->column2option,
                        'answer' => $question->answer,
                        'answera' => $question->answera,
                        'answerb' => $question->answerb,
                        'answerc' => $question->answerc,
                        'answerd' => $question->answerd,
                        'answere' => $question->answere,
                        'optiona' => $question->option_a,
                        'optionb' => $question->option_b,
                        'optionc' => $question->option_c,
                        'optiond' => $question->option_d,
                        'optione' => $question->option_e,
                        'solution' => $question->solution,
                        'passagequestiontype' => $question->passage_question_type,
                        'answer_format' => $question->answer_format,
                        'has_year' => $question->has_year,
                        'year' => $question->year,
                        'question_id' => $question->id,
                         'positive_mark' => $qtdetail->positive_marks ?? null,
                        'negative_mark' => $qtdetail->negative_marks ?? 0,
                    ]);
                    
                    if($question->passage_question_type=="multiple_choice"){
                        $details = QuestionDetail::where('question_id',$question->id)->get();
                        foreach($details as $detail){
                        StudentPackageTestQuestionDetail::create([
                        "student_package_test_question_id"=> $d->id,
                        "question"=>$detail->question,
                        "answer"=>$detail->answer,
                        "optiona"=>$detail->option_a,
                        "optionb"=>$detail->option_b,
                        "optionc"=>$detail->option_c,
                        "optiond"=>$detail->option_d,
                         "question_id"=>$detail->id,
                        ]);
                        }
                        
                    }
                    if($question->passage_question_type=="true_false"){
                        $details = QuestionDetail::where('question_id',$question->id)->get();
                        foreach($details as $detail){
                        StudentPackageTestQuestionDetail::create([
                        "student_package_test_question_id"=> $d->id,
                        "question"=>$detail->question,
                        "answer"=>$detail->answer,
                        "optiona"=>$detail->option_a,
                        "optionb"=>$detail->option_b,
                        "optionc"=>$detail->option_c,
                        "optiond"=>$detail->option_d,
                        "question_id"=>$detail->id,
                        ]);
                        }
                        
                    }
                    if($question->passage_question_type=="reasoning_subjective"){
                        $details = QuestionDetail::where('question_id',$question->id)->get();
                        foreach($details as $detail){
                        StudentPackageTestQuestionDetail::create([
                        "student_package_test_question_id"=> $d->id,
                        "question"=>$detail->question,
                        "answer"=>$detail->answer,
                        "optiona"=>$detail->option_a,
                        "optionb"=>$detail->option_b,
                        "optionc"=>$detail->option_c,
                        "optiond"=>$detail->option_d,
                        "question_id"=>$detail->id,
                        ]);
                        }
                        
                    }
                    
                    
                    
                    
                }
            }
            DB::commit();
           return response()->json([
               'success'=>true,
               'id'=>$student_package_test->id,
               'message'=>'Suceesfully Added'
               ]);
        }   catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ],400);
            
        }
    }
    
    public function mypremiumtest(){
        
        $student_single_tests = StudentPackageTest::where('student_id',Auth::user()->id)->where('test_status', 'active')
            ->where('purchasing_type','single_paper')->whereHas('studentpackage', function ($query) {
            $query->where('payment_status', 'paid');
        })->distinct('test_id')->get(['studentpackage_id','test_id','id']);
    

        $previous_year_tests = StudentPackageTest::where('student_id',Auth::user()->id)->where('test_status', 'active')
            ->where('purchasing_type','single_paper')->whereHas('studentpackage', function ($query) {
            $query->where('payment_status', 'paid');
        })->where('paper_type','previous_year')->distinct('test_id')->get(['studentpackage_id', 'test_id','id']);
        
        $student_single_tests = $this->filterTestsByAttemptLimit($student_single_tests);

        $previous_year_tests  = $this->filterTestsByAttemptLimit($previous_year_tests);
    
    
    
        return response()->json([
            'success' => true,
            'preiumtest' => $student_single_tests,
            'previousyeartest' => $previous_year_tests,
            'message' => "Get Successfully!",
            
        ]);
    }
    
    public function mypremiumtestseriespaper($id){
        
            $student_single_tests = StudentPackageTest::where('student_id',Auth::user()->id)->where('test_status', 'active')
            ->where('purchasing_type','package_wise')->whereHas('studentpackage', function ($query) {
        $query->where('payment_status', 'paid');
    })->where('test_series_id',$id)->distinct('test_id')->get(['test_id','id']);
            // $previous_year_tests = StudentPackageTest::where('student_id',Auth::user()->id)
            // ->where('purchasing_type','single_paper')->where('paper_type','previous_year')->distinct('test_id')->get(['test_id','id']);
            return response()->json([
        'success' => true,
        'preiumtest' => $student_single_tests,
         'status' => count($student_single_tests) > 0 ? "yes":"no",
        // 'previousyeartest' => $previous_year_tests,
        'message' => "Get Successfully!",
        
    ]);
    }
    
    public function teacheroncallpricecalculate(Request $request){
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'teacher_id' => 'required',
            'total_minute' => 'required|integer|gte:10',
        ]);
        if($validator->fails()){
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        try{
       $teachers =  Teacher::where('id',$request->teacher_id)->first();
       $cost_after_coupon_discount = $teachers->remuneration_amount_for_counseling_student * $request->total_minute;
       $student = Student::findOrFail(Auth::user()->id);
                    $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                    $admin = User::where('id',2)->firstOrFail();
       $order_cost_after_coupon_discount = $cost_after_coupon_discount;
                            if($student->state_id == $admin->state_id) {
                                $cgst_percentage = $gst_setting->cgst  ?? 0;
                                $sgst_percentage = $gst_setting->sgst  ?? 0;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                                $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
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
                                $igst_percentage = $gst_setting->igst  ?? 0;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                                $total_gst_amount = $igst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type =isset($gst_setting) ? 'IGST' : null;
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
                            $data = [
                                
                            'price_per_minute' => $teachers->remuneration_amount_for_counseling_student,
                            'total_minute' => $request->total_minute,
                            'total_amount' => $cost_after_coupon_discount,
                            'gst_type' => $gst_type,
                            'igst_percentage' => $igst_percentage,
                            'cgst_percentage' => $cgst_percentage,
                            'sgst_percentage' => $sgst_percentage,
                            'total_gst_percentage' => $total_gst_percentage,
                            'igst_amount' => $igst_amount,
                            'cgst_amount' => $cgst_amount,
                            'sgst_amount' => $sgst_amount,
                            'total_gst_amount' => round($total_gst_amount,2),
                            'order_cost_after_gst' => $order_cost_after_gst
                            ];
                          
                        
        return response()->json([
                    'success' => true,
                    'data' => $data,
                    'message' => "GET Successfully!",
                    
                ]);
        }catch(\Exception $ex){
            return response()->json([
                    'success' => false,
                    'message' => $ex->getMessage().'-'.$ex->getLine()
                    
                ],500);
        }
    }
    
     public function applyCouponTeacherOnCall(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'coupon_code' => 'required',
             'teacher_id' => 'required',
            'total_minute' => 'required|integer|gte:10',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
               $teachers =  Teacher::where('id',$request->teacher_id)->first();
                $coupon = Coupon::where('coupon_for','teacher_on_call')->where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();
                if($coupon) {
                    $student = Student::findOrFail(Auth::user()->id);
                    $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                    $admin = User::where('id',2)->firstOrFail();
                    $subtotal = $teachers->remuneration_amount_for_counseling_student * $request->total_minute;
                    if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                        if($coupon->discount_type == 'percentage') {
                            $coupon_discount = $subtotal*($coupon->discount)/100;
                            $cost_after_coupon_discount = $subtotal - ($subtotal*($coupon->discount)/100);
                        } else {
                            $coupon_discount = $coupon->discount;
                            $cost_after_coupon_discount = $subtotal - $coupon->discount;
                        }
                        if(1 == 1) {
                            $order_cost_after_coupon_discount = $cost_after_coupon_discount;
                            if($student->state_id == $admin->state_id) {
                                $cgst_percentage = $gst_setting->cgst  ?? 0;
                                $sgst_percentage = $gst_setting->sgst  ?? 0;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $subtotal * ($sgst_percentage/100);
                                $cgst_amount = $subtotal * ($cgst_percentage/100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $order_cost_after_gst = $subtotal + $total_gst_amount;
                                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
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
                                $igst_percentage = $gst_setting->igst  ?? 0;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $subtotal * ($igst_percentage/100);
                                $total_gst_amount = $igst_amount;
                                $order_cost_after_gst = $subtotal + $total_gst_amount;
                                $gst_type =isset($gst_setting) ? 'IGST' : null;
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
                             'price_per_minute' => $teachers->remuneration_amount_for_counseling_student,
                            'total_minute' => $request->total_minute,
                            'total_amount' => $teachers->remuneration_amount_for_counseling_student * $request->total_minute,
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
                            'order_cost_after_gst' => $order_cost_after_gst - $coupon_discount, 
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
                    ]);
                }
            } catch (\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage().'-'.$ex->getLine(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
               'message'=>'validation error'
            ],422);
        }
    }
    
    public function submitorderteacheroncall(Request $request){
         $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
             'exam_category_id' => 'required',
             'exam_sub_category_id' => 'required',
             'teacher_id' => 'required',
             'payment_method' => 'required',
             'query' => 'nullable',
             'image' => 'nullable|image:mimes,jpg,jpeg,png,svg|max:2048',
            'total_minute' => 'required|integer|gte:10',
            'online_payment_mode' => 'required_if:payment_method,online',
        ]);
        if($validator->fails()){
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        
       try{
       $teachers =  Teacher::where('id',$request->teacher_id)->first();
       $cost_after_coupon_discount = $teachers->remuneration_amount_for_counseling_student * $request->total_minute;
       $image = "";
      if($request->hasFile('image')){
          $image = $request->image->store('studentteacheroncall');
      }
       while(true) {
                    $order_number='TCP-'.random_int(1000000, 9999999);
                    if (!StudentTeacherOnCallPackage::where('order_number',$order_number)->exists()) {
                        break;
                    }
                }
       $student = Student::findOrFail(Auth::user()->id);
                    $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
                    $admin = User::where('id',2)->firstOrFail();
                     $subtotal = $teachers->remuneration_amount_for_counseling_student * $request->total_minute;
                     $coupon_discount = 0;
                      $coupon = Coupon::where('coupon_for','teacher_on_call')->where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();
                   if($coupon){
                       if($subtotal >= $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                        if($coupon->discount_type == 'percentage') {
                            $coupon_discount = $subtotal*($coupon->discount)/100;
                            // $cost_after_coupon_discount = $subtotal - ($subtotal*($coupon->discount)/100);
                        } else {
                            $coupon_discount = $coupon->discount;
                            // $cost_after_coupon_discount = $subtotal - $coupon->discount;
                        }
                    }
                   }
                    
                            $order_cost_after_coupon_discount = $cost_after_coupon_discount;
                            if($student->state_id == $admin->state_id) {
                                $cgst_percentage = $gst_setting->cgst  ?? 0;
                                $sgst_percentage = $gst_setting->sgst  ?? 0;
                                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                                $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                                $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                                $total_gst_amount = $sgst_amount + $cgst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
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
                                $igst_percentage = $gst_setting->igst  ?? 0;
                                $total_gst_percentage = $igst_percentage;
                                $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                                $total_gst_amount = $igst_amount;
                                $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                                $gst_type =isset($gst_setting) ? 'IGST' : null;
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
                            $data = [
                                
                            'cost_per_minute' => $teachers->remuneration_amount_for_counseling_student,
                            'total_minutes' => $request->total_minute,
                            'student_query' => $request->student_query,
                            'image' => $image,
                            'total_minutes_used' => 0,
                            'discount' => 0,
                             'total_minutes_remaining' => $request->total_minute,
                            'cost' => $cost_after_coupon_discount,
                            'cost_after_discount' => $cost_after_coupon_discount,
                            'gst_type' => $gst_type,
                            'coupon_code' => $request->coupon_code,
                            'coupon_discount' => $coupon_discount,
                            'igst_percentage' => $igst_percentage,
                            'cgst_percentage' => $cgst_percentage,
                            'sgst_percentage' => $sgst_percentage,
                            'total_gst_percentage' => $total_gst_percentage,
                            'igst_amount' => $igst_amount,
                            'cgst_amount' => $cgst_amount,
                            'sgst_amount' => $sgst_amount,
                            'total_gst_amount' => round($total_gst_amount,2),
                            'order_cost_after_coupon_discount' => $cost_after_coupon_discount - $coupon_discount ,
                            'order_cost_after_gst' => $order_cost_after_gst - $coupon_discount,
                            'student_id' => $student->id,
                            'teacher_id' => $teachers->id,
                            'order_number' => $order_number,
                            'order_status' => 'pending',
                            'payment_status' => 'failed',
                            'exam_category_id' => $request->exam_category_id,
                            'exam_subcategory_id' => $request->exam_sub_category_id,
                            'name' => $student->name,
                            ];
                           
                            $totalamounts = $order_cost_after_gst - $coupon_discount;
                            $pay_transaction_number = Str::uuid();
                           $transaction_number = generate_transaction_number('WALL');
                $datas = StudentTeacherOnCallPackage::create($data);
                $payment_method = $request->payment_method;
                
                 if($payment_method == 'wallet') {
                    if($student->wallet_amount < $totalamounts) {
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
                            'wallet_amount_after_transaction' => $student->wallet_amount - $totalamounts,
                            'transaction_type' => 'debit',
                            'payment_method' => $request->payment_method,
                            'transaction_number' => $wallet_transaction_number,
                            'transaction_detail' => '-',
                            'remark' => 'Teacher On Call Purchase using Wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        );
                        StudentWalletHistory::create($walletData);
                        $student->update([
                            'wallet_amount' => $student->wallet_amount - $totalamounts,
                        ]);
                        $data['online_payment_mode'] = $request->online_payment_mode;
                        $data['transaction_number'] = $transaction_number;
                        $data['pay_transaction_number'] = $pay_transaction_number;
                        $data['payment_status'] = 'paid';
                        $data['order_status'] = 'active';
                        $data['payment_approved'] = 'yes';
                        $data['transaction_detail'] = 'Transaction Details Here';
                        $data['order_activation_date'] = now();
                        $data['order_payment_date'] = now();
                    }
                } else if ($payment_method == 'online') {
                    $data['online_payment_mode'] = $request->online_payment_mode;
                    $data['payment_status'] = 'failed';
                    $data['order_status'] = 'pending';
                    $data['payment_approved'] = 'no';
                    $data['transaction_detail'] = Null;
                    $data['order_activation_date'] = Null;
                    $data['order_payment_date'] = Null;
                }
                 if($payment_method == 'wallet') {
                    $datas->update($data);
                   
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'payment_method' => 'wallet',
                        'transaction_number' => $transaction_number,
                    ]);
                } else {
                   $order_cost_after_gst =  $totalamounts;
                    if($request->online_payment_mode == 'razorpay') {
                        $api_key = ApiKey::where('id',4)->firstOrFail();
                        $displayAmount = $order_cost_after_gst * 100;
                        $paymentOption = array(
                            'receipt' => $datas->order_number,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'notes'=> array('key1'=> 'value3','key2'=> 'value2')
                        );
                        $api = new Api($api_key->client_key,$api_key->secret_key);
                        $paymentData = $api->order->create($paymentOption);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $datas->order_number,
                            'payment_method' => 'razorpay',
                            'key' => $api_key->client_key,
                            'amount' => $displayAmount,
                            'currency' => 'INR',
                            'name' => 'ExamToaster',
                            'logo' => '',
                            "prefill"=>[
                                "name" => $student->name,
                                "email" => $student->email,
                                "contact" => $student->contact,
                            ],
                            "theme"=>[
                                "color"=>"#F37254"
                            ],
                            "order_id"=>$paymentData['id'],
                        ]);
                    }elseif($request->online_payment_mode == 'ccavenue'){
                        $working_key= env('CC_AVENUE_WORKING_KEY');
                    	$access_code= env('CC_AVENUE_ACCESS_CODE');
                    	$merchant_data='';
                    	$amount = round($totalamounts,2);
                    	$requestData1 = array(
                                "tid" => now(),
                                "merchant_id" => env("CC_AVENUE_MERCHANT_ID"),
                                "order_id" => $datas->order_number,
                                "amount" => $amount, 
                                "currency" => "INR",
                                "redirect_url" => url('/api/v1/submit-online-payment-teacher-on-call-package-extra/'.$student_teacher_on_call_package_extra->id),
                                "cancel_url" => url('/api/v1/submit-online-payment-teacher-on-call-package-extra/'.$student_teacher_on_call_package_extra->id),
                                "language" => "En"
                            );
                    	foreach ($requestData1 as $key => $value){
                    		$merchant_data.=$key.'='.$value.'&';
                    	}
                    	$encrypted_data=$this->encrypt($merchant_data,$working_key); // Method for encrypting the data.
                        $production_url='https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction&encRequest='.$encrypted_data.'&access_code='.$access_code;
                        return response()->json([
                            'success' => true,
                            'order_number' => $order_number,
                            'payment_method' => 'ccavenue',
                            'payment_url' => $production_url
                        ]);
                        
                        
                    }elseif($request->online_payment_mode == 'cashfree'){ 
                        $api_key = ApiKey::where('id',7)->firstOrFail();
                        $curl = curl_init();
                        $amount = round($totalamounts,2);
                    $orderdata = [
                       "order_amount" => $amount, 
                       "order_currency" => "INR",  
                       "customer_details" => [
                             "customer_id" => $student->registration_number, 
                             "customer_name" => $student->name, 
                             "customer_email" => $student->email, 
                             "customer_phone" => $student->contact ?? "7607770184" 
                          ], 
                       "order_meta" => [
                                "return_url" => url('/api/v1/submit-order-online-payment-cashfree-teacher-package-on-call?order_id='.$datas->order_number)
                             ] 
                    ]; 
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                    'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $datas->update(['pay_transaction_number'=>json_decode($response)->order_id,'transaction_detail'=>$response,'transaction_number'=>generate_transaction_number('CASF')]);
                  DB::commit();
                  $datar = json_decode($response,true);
                 return response()->json([
                            'success' => true,
                            'order_number' => $datas->order_number,
                            'payment_method' => 'cashfree',
                            'data' => ['payment_session_id'=>$datar['payment_session_id'],'order_id'=>$datar['order_id']],
                        ]);
                    } else {
                        DB::rollback();
                        return response()->json([
                            'success'=>false,
                            'code' => 422,
                            'errors'=>[
                                'online_payment_mode' => [
                                    'Mode not available',
                                ],
                            ],
                        ]);
                    }
                }
                //   StudentTeacherOnCallPackage::create($data); 
                   
                   
        return response()->json([
                    'success' => true,
                    // 'data' => $data,
                    'message' => "GET Successfully!",
                    
                ]);
        }catch(\Exception $ex){
            return response()->json([
                    'success' => false,
                    'message' => $ex->getMessage().'-'.$ex->getLine()
                    
                ],500);
        }
        
    }
    
    public function orderstudent(){
        
        //testseries
         $student_order = StudentOrder::where('order_type','Test Series')->pluck('order_id')->toArray();
         $gstsetting=SiteGstSetting::firstOrFail();
         $student_packages = Studentpackage::whereNotIn('id',$student_order)->where('type','series')->get();
         foreach($student_packages as $student_package){
             while(true) {
                   $transaction_number = "TRN".rand(100000,999999);
                    if (!StudentOrder::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
          $invoice_number =   $gstsetting->invoice_prefix."-".$gstsetting->financial_year."/".$gstsetting->invoice_number;
             $data = [
                'student_id'=> $student_package->student_id,
                'order_id'=> $student_package->id,
                'order_number'=> $student_package->order_number,
                'order_status'=> $student_package->order_status,
                'transaction_id'=> $student_package->transaction_number,
                'order_type'=> 'Test Series',
                'order_cost'=> $student_package->order_cost,
                'order_discount'=> $student_package->order_discount,
                'total_gst_percentage'=> $student_package->total_gst_percentage,
                'order_discount_amount'=> $student_package->order_discount_amount,
                'order_cost_after_discount'=> $student_package->order_cost_after_discount,
                'order_cost_after_gst'=> $student_package->order_cost_after_gst,
                'payment_method'=> $student_package->payment_method,
                'payment_status'=> $student_package->payment_status,
                'order_date'=> $student_package->order_activation_date,
                'invoice_number'=> $invoice_number,
                'transaction_number'=> $transaction_number,
                'invoice_url'=> $student_package->invoice_url,
                 ];
             StudentOrder::create($data);
             $gstsetting->update(['invoice_number'=>$gstsetting->invoice_number +1]);
         }
         
          $student_ordersing = StudentOrder::where('order_type','Single Paper')->pluck('order_id')->toArray();
         $gstsetting=SiteGstSetting::firstOrFail();
         $student_packagessing = Studentpackage::whereNotIn('id',$student_ordersing)->where('type','single_paper')->get();
         foreach($student_packagessing as $student_packagesing){
             while(true) {
                   $transaction_number = "TRN".rand(100000,999999);
                    if (!StudentOrder::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
          $invoice_number =   $gstsetting->invoice_prefix."-".$gstsetting->financial_year."/".$gstsetting->invoice_number;
             $data = [
                'student_id'=> $student_packagesing->student_id,
                'order_id'=> $student_packagesing->id,
                'order_number'=> $student_packagesing->order_number,
                'transaction_id'=> $student_packagesing->transaction_number,
                'order_type'=> 'Single Paper',
                'order_status'=> $student_packagesing->order_status,
                'order_cost'=> $student_packagesing->order_cost,
                'order_discount'=> $student_packagesing->order_discount,
                'total_gst_percentage'=> $student_packagesing->total_gst_percentage,
                'order_discount_amount'=> $student_packagesing->order_discount_amount,
                'order_cost_after_discount'=> $student_packagesing->order_cost_after_discount,
                'order_cost_after_gst'=> $student_packagesing->order_cost_after_gst,
                'payment_method'=> $student_packagesing->payment_method,
                'payment_status'=> $student_packagesing->payment_status,
                'order_date'=> $student_packagesing->order_activation_date,
                'invoice_number'=> $invoice_number,
                'transaction_number'=> $transaction_number,
                'invoice_url'=> $student_packagesing->invoice_url,
                 ];
             StudentOrder::create($data);
             $gstsetting->update(['invoice_number'=>$gstsetting->invoice_number +1]);
         }
         
         
        
         //testseries
         
         //teacheroncall
         $student_ordert = StudentOrder::where('order_type','Teacher on Call')->pluck('order_id')->toArray();
         $student_packagest = StudentTeacherOnCallPackage::whereNotIn('id',$student_ordert)->get();
         foreach($student_packagest as $student_packagett){
             while(true) {
                   $transaction_number = "TRN".rand(100000,999999);
                    if (!StudentOrder::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
          $invoice_number =   $gstsetting->invoice_prefix."-".$gstsetting->financial_year."/".$gstsetting->invoice_number;
             $data = [
                'student_id'=> $student_packagett->student_id,
                'order_id'=> $student_packagett->id,
                'order_number'=> $student_packagett->order_number,
                'transaction_id'=> $student_packagett->transaction_number,
                'order_type'=> 'Teacher on Call',
                'order_cost'=> $student_packagett->cost,
                'order_status'=> $student_packagett->order_status,
                'order_discount'=> $student_packagett->discount,
                'total_gst_percentage'=> $student_packagett->total_gst_percentage,
                'order_discount_amount'=> $student_packagett->discount_amount,
                'order_cost_after_discount'=> $student_packagett->cost_after_discount,
                'order_cost_after_gst'=> $student_packagett->order_cost_after_gst,
                'payment_method'=> $student_packagett->payment_method,
                'payment_status'=> $student_packagett->payment_status,
                'order_date'=> $student_packagett->order_activation_date,
                'invoice_number'=> $invoice_number,
                'transaction_number'=> $transaction_number,
                'invoice_url'=> $student_packagett->invoice_url,
                 ];
             StudentOrder::create($data);
             $gstsetting->update(['invoice_number'=>$gstsetting->invoice_number +1]);
         }
         //teacheroncall
         
         //interview
         $student_orderi = StudentOrder::where('order_type','Interview Practice')->pluck('order_id')->toArray();
         $student_packagesi = InterviewMembershipStudent::whereNotIn('id',$student_orderi)->get();
         foreach($student_packagesi as $student_packageii){
             while(true) {
                   $transaction_number = "TRN".rand(100000,999999);
                    if (!StudentOrder::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
          $invoice_number =   $gstsetting->invoice_prefix."-".$gstsetting->financial_year."/".$gstsetting->invoice_number;
             $data = [
                'student_id'=> $student_packageii->student_id,
                'order_id'=> $student_packageii->id,
                'order_number'=> $student_packageii->order_number,
                'transaction_id'=> $student_packageii->transaction_number,
                'order_type'=> 'Interview Practice',
                'order_cost'=> $student_packageii->package_price,
                 'order_status'=> $student_packageii->status,
                'order_discount'=> ($student_packageii->discount_ammount/$student_packageii->package_price) * 100,
                'total_gst_percentage'=> (($student_packageii->total_amount_paid - ($student_packageii->package_price - $student_packageii->discount_ammount))/($student_packageii->package_price - $student_packageii->discount_ammount)) * 100,
                'order_discount_amount'=> $student_packageii->discount_ammount,
                'order_cost_after_discount'=> $student_packageii->package_price - $student_packageii->discount_ammount ,
                'order_cost_after_gst'=> $student_packageii->total_amount_paid,
                'payment_method'=> $student_packageii->payment_method,
                'payment_status'=> $student_packageii->payment_status,
                'order_date'=> $student_packageii->order_activation_date,
                'invoice_url'=> $student_packageii->invoice_url,
                'invoice_number'=> $invoice_number,
                'transaction_number'=> $transaction_number,
                 ];
             StudentOrder::create($data);
             $gstsetting->update(['invoice_number'=>$gstsetting->invoice_number +1]);
         }
         //interview
         
         //liveclass
         $student_orderl = StudentOrder::where('order_type','Live Classes')->pluck('order_id')->toArray();
         $student_packagesl = LiveClassMembershipStudent::whereNotIn('id',$student_orderl)->get();
         foreach($student_packagesl as $student_packagell){
             while(true) {
                   $transaction_number = "TRN".rand(100000,999999);
                    if (!StudentOrder::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
          $invoice_number =   $gstsetting->invoice_prefix."-".$gstsetting->financial_year."/".$gstsetting->invoice_number;
             $data = [
                'student_id'=> $student_packagell->student_id,
                'order_id'=> $student_packagell->id,
                'order_number'=> $student_packagell->order_number,
                'transaction_id'=> $student_packagell->transaction_number,
                'order_type'=> 'Live Classes',
                 'order_status'=> $student_packagell->status,
                'order_cost'=> $student_packagell->package_price,
                'order_discount'=> ($student_packagell->discount_ammount/$student_packagell->package_price) * 100,
                'total_gst_percentage'=> (($student_packagell->total_amount_paid - ($student_packagell->package_price - $student_packagell->discount_ammount))/($student_packagell->package_price - $student_packagell->discount_ammount)) * 100,
                'order_discount_amount'=> $student_packagell->discount_ammount,
                'order_cost_after_discount'=> $student_packagell->package_price - $student_packagell->discount_ammount ,
                'order_cost_after_gst'=> $student_packagell->total_amount_paid,
                'payment_method'=> $student_packagell->payment_method,
                'payment_status'=> $student_packagell->payment_status,
                'order_date'=> $student_packagell->order_activation_date,
                'invoice_url'=> $student_packagell->invoice_url,
                'invoice_number'=> $invoice_number,
                'transaction_number'=> $transaction_number,
                 ];
             StudentOrder::create($data);
             $gstsetting->update(['invoice_number'=>$gstsetting->invoice_number +1]);
         }
         //liveclass
         
          //trainingresource
         $student_ordertr = StudentOrder::where('order_type','Resources Membership')->pluck('order_id')->toArray();
         $student_packagestr = TrainingResourceMemberShipUserModal::whereNotIn('id',$student_ordertr)->get();
         foreach($student_packagestr as $student_packagetr){
             while(true) {
                   $transaction_number = "TRN".rand(100000,999999);
                    if (!StudentOrder::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
          $invoice_number =   $gstsetting->invoice_prefix."-".$gstsetting->financial_year."/".$gstsetting->invoice_number;
             $data = [
                'student_id'=> $student_packagetr->student_id,
                'order_id'=> $student_packagetr->id,
                'order_number'=> $student_packagetr->order_number,
                'transaction_id'=> $student_packagetr->transaction_number,
                'order_type'=> 'Resources Membership',
                 'order_status'=> $student_packagetr->status,
                'order_cost'=> $student_packagetr->package_price,
                'order_discount'=> ($student_packagetr->discount_ammount/$student_packagetr->package_price) * 100,
                'total_gst_percentage'=> (($student_packagetr->total_amount_paid - ($student_packagetr->package_price - $student_packagetr->discount_ammount))/($student_packagetr->package_price - $student_packagetr->discount_ammount)) * 100,
                'order_discount_amount'=> $student_packagetr->discount_ammount,
                'order_cost_after_discount'=> $student_packagetr->package_price - $student_packagetr->discount_ammount ,
                'order_cost_after_gst'=> $student_packagetr->total_amount_paid,
                'payment_method'=> $student_packagetr->payment_method,
                'payment_status'=> $student_packagetr->payment_status,
                'order_date'=> $student_packagetr->created_at,
                'invoice_url'=> $student_packagetr->invoice_url,
                'invoice_number'=> $invoice_number,
                'transaction_number'=> $transaction_number,
                 ];
             StudentOrder::create($data);
             $gstsetting->update(['invoice_number'=>$gstsetting->invoice_number +1]);
         }
         //trainingresource
         
         
         return "yes";
         
    }
    
     public function updateorderstudent(){
        
        //testseries
         $student_order = StudentOrder::where('order_type','Test Series')->where('created_at', '>=', now()->subMinutes(30))->pluck('order_id')->toArray();
         $student_packages = Studentpackage::whereIn('id',$student_order)->where('type','series')->get();
         foreach($student_packages as $student_package){
             $data = [
                'student_id'=> $student_package->student_id,
                'order_id'=> $student_package->id,
                'order_number'=> $student_package->order_number,
                'order_status'=> $student_package->order_status,
                'transaction_id'=> $student_package->transaction_number,
                'order_type'=> 'Test Series',
                'order_cost'=> $student_package->order_cost,
                'order_discount'=> $student_package->order_discount,
                'total_gst_percentage'=> $student_package->total_gst_percentage,
                'order_discount_amount'=> $student_package->order_discount_amount,
                'order_cost_after_discount'=> $student_package->order_cost_after_discount,
                'order_cost_after_gst'=> $student_package->order_cost_after_gst,
                'payment_method'=> $student_package->payment_method,
                'payment_status'=> $student_package->payment_status,
                'order_date'=> $student_package->order_activation_date,
                'invoice_url'=> $student_package->invoice_url,
                 ];
             StudentOrder::where('order_number',$data['order_number'])->update($data);
         }
         
          $student_ordersing = StudentOrder::where('order_type','Single Paper')->where('created_at', '>=', now()->subMinutes(30))->pluck('order_id')->toArray();
         $student_packagessing = Studentpackage::whereIn('id',$student_ordersing)->where('type','single_paper')->get();
         foreach($student_packagessing as $student_packagesing){
             $data = [
                'student_id'=> $student_packagesing->student_id,
                'order_id'=> $student_packagesing->id,
                'order_number'=> $student_packagesing->order_number,
                'transaction_id'=> $student_packagesing->transaction_number,
                'order_type'=> 'Single Paper',
                'order_status'=> $student_packagesing->order_status,
                'order_cost'=> $student_packagesing->order_cost,
                'order_discount'=> $student_packagesing->order_discount,
                'total_gst_percentage'=> $student_packagesing->total_gst_percentage,
                'order_discount_amount'=> $student_packagesing->order_discount_amount,
                'order_cost_after_discount'=> $student_packagesing->order_cost_after_discount,
                'order_cost_after_gst'=> $student_packagesing->order_cost_after_gst,
                'payment_method'=> $student_packagesing->payment_method,
                'payment_status'=> $student_packagesing->payment_status,
                'order_date'=> $student_packagesing->order_activation_date,
                'invoice_url'=> $student_packagesing->invoice_url,
                 ];
                 StudentOrder::where('order_number',$data['order_number'])->update($data);
             //StudentOrder::updateOrCreate(['order_number'=>$student_packagesing->order_number,'order_type'=>'Single Paper'],$data);
         }
         
         
        
         //testseries
         
         //teacheroncall
         $student_ordert = StudentOrder::where('order_type','Teacher on Call')->where('created_at', '>=', now()->subMinutes(30))->pluck('order_id')->toArray();
         $student_packagest = StudentTeacherOnCallPackage::whereIn('id',$student_ordert)->get();
         foreach($student_packagest as $student_package){
             $data = [
                'student_id'=> $student_package->student_id,
                'order_id'=> $student_package->id,
                'order_number'=> $student_package->order_number,
                'transaction_id'=> $student_package->transaction_number,
                'order_type'=> 'Teacher on Call',
                'order_cost'=> $student_package->cost,
                'order_status'=> $student_package->order_status,
                'order_discount'=> $student_package->discount,
                'total_gst_percentage'=> $student_package->total_gst_percentage,
                'order_discount_amount'=> $student_package->discount_amount,
                'order_cost_after_discount'=> $student_package->cost_after_discount,
                'order_cost_after_gst'=> $student_package->order_cost_after_gst,
                'payment_method'=> $student_package->payment_method,
                'payment_status'=> $student_package->payment_status,
                'order_date'=> $student_package->order_activation_date,
                'invoice_url'=> $student_package->invoice_url,
                 ];
                 StudentOrder::where('order_number',$data['order_number'])->update($data);
            // StudentOrder::updateOrCreate(['order_number'=>$student_package->order_number,'order_type'=>'Teacher on Call'],$data);
         }
         //teacheroncall
         
         //interview
         $student_orderi = StudentOrder::where('order_type','Interview Practice')->where('created_at', '>=', now()->subMinutes(30))->pluck('order_id')->toArray();
         $student_packagesi = InterviewMembershipStudent::whereIn('id',$student_orderi)->get();
         foreach($student_packagesi as $student_package){
             $data = [
                'student_id'=> $student_package->student_id,
                'order_id'=> $student_package->id,
                'order_number'=> $student_package->order_number,
                'transaction_id'=> $student_package->transaction_number,
                'order_type'=> 'Interview Practice',
                'order_cost'=> $student_package->package_price,
                 'order_status'=> $student_package->status,
                'order_discount'=> ($student_package->discount_ammount/$student_package->package_price) * 100,
                'total_gst_percentage'=> (($student_package->total_amount_paid - ($student_package->package_price - $student_package->discount_ammount))/($student_package->package_price - $student_package->discount_ammount)) * 100,
                'order_discount_amount'=> $student_package->discount_ammount,
                'order_cost_after_discount'=> $student_package->package_price - $student_package->discount_ammount ,
                'order_cost_after_gst'=> $student_package->total_amount_paid,
                'payment_method'=> $student_package->payment_method,
                'payment_status'=> $student_package->payment_status,
                'order_date'=> $student_package->order_activation_date,
                'invoice_url'=> $student_package->invoice_url,
                 ];
                 StudentOrder::where('order_number',$data['order_number'])->update($data);
           //  StudentOrder::updateOrCreate(['order_number'=>$student_package->order_number,'order_type'=>'Interview Practice'],$data);
         }
         //interview
         
         //liveclass
         $student_orderl = StudentOrder::where('order_type','Live Classes')->where('created_at', '>=', now()->subMinutes(30))->pluck('order_id')->toArray();
         $student_packagesl = LiveClassMembershipStudent::whereIn('id',$student_orderl)->get();
         foreach($student_packagesl as $student_package){
             $data = [
                'student_id'=> $student_package->student_id,
                'order_id'=> $student_package->id,
                'order_number'=> $student_package->order_number,
                'transaction_id'=> $student_package->transaction_number,
                'order_type'=> 'Live Classes',
                 'order_status'=> $student_package->status,
                'order_cost'=> $student_package->package_price,
                'order_discount'=> ($student_package->discount_ammount/$student_package->package_price) * 100,
                'total_gst_percentage'=> (($student_package->total_amount_paid - ($student_package->package_price - $student_package->discount_ammount))/($student_package->package_price - $student_package->discount_ammount)) * 100,
                'order_discount_amount'=> $student_package->discount_ammount,
                'order_cost_after_discount'=> $student_package->package_price - $student_package->discount_ammount ,
                'order_cost_after_gst'=> $student_package->total_amount_paid,
                'payment_method'=> $student_package->payment_method,
                'payment_status'=> $student_package->payment_status,
                'order_date'=> $student_package->order_activation_date,
                'invoice_url'=> $student_package->invoice_url,
                 ];
                 StudentOrder::where('order_number',$data['order_number'])->update($data);
            // StudentOrder::updateOrCreate(['order_number'=>$student_package->order_number,'order_type'=>'Live Classes'],$data);
         }
         //liveclass
         
          //trainingresource
         $student_ordertr = StudentOrder::where('order_type','Resources Membership')->where('created_at', '>=', now()->subMinutes(30))->pluck('order_id')->toArray();
         $student_packagestr = TrainingResourceMemberShipUserModal::whereIn('id',$student_ordertr)->get();
         foreach($student_packagestr as $student_package){
             $data = [
                'student_id'=> $student_package->student_id,
                'order_id'=> $student_package->id,
                'order_number'=> $student_package->order_number,
                'transaction_id'=> $student_package->transaction_number,
                'order_type'=> 'Resources Membership',
                 'order_status'=> $student_package->status,
                'order_cost'=> $student_package->package_price,
                'order_discount'=> ($student_package->discount_ammount/$student_package->package_price) * 100,
                'total_gst_percentage'=> (($student_package->total_amount_paid - ($student_package->package_price - $student_package->discount_ammount))/($student_package->package_price - $student_package->discount_ammount)) * 100,
                'order_discount_amount'=> $student_package->discount_ammount,
                'order_cost_after_discount'=> $student_package->package_price - $student_package->discount_ammount ,
                'order_cost_after_gst'=> $student_package->total_amount_paid,
                'payment_method'=> $student_package->payment_method,
                'payment_status'=> $student_package->payment_status,
                'order_date'=> $student_package->created_at,
                'invoice_url'=> $student_package->invoice_url,
                 ];
                 StudentOrder::where('order_number',$data['order_number'])->update($data);
             //StudentOrder::updateOrCreate(['order_number'=>$student_package->order_number,'order_type'=>'Resources Membership'],$data);
         }
         //trainingresource
         
         
         return "yes";
         
    }
    
    public function deleteorderstudent($id){
        
        Studentpackage::where('student_id',$id)->delete();
        Studentpackagedetail::where('student_id',$id)->delete();
        StudentPackageTest::where('student_id',$id)->delete();
        StudentPackageTestQuestion::where('student_id',$id)->delete();
        StudentTest::where('student_id',$id)->delete();
        StudentTestResult::where('student_id',$id)->delete();
        StudentTeacherOnCallPackage::where('student_id',$id)->delete();
        InterviewMembershipStudent::where('student_id',$id)->delete();
        LiveClassMembershipStudent::where('student_id',$id)->delete();
        LiveClassMembershipStudent::where('student_id',$id)->delete();
        TrainingResourceMemberShipUserModal::where('student_id',$id)->delete();
        StudentLiveClassScheduleBooking::where('student_id',$id)->delete();
        StudentLiveClassBooking::where('student_id',$id)->delete();
        StudentOrder::where('student_id',$id)->delete();
        return "deleted successfully";
    }
     
    
    public function resultstatus(){
        $division = "Fail";
         $results = StudentTestResult::whereNull('result_info')->get();
         $percentageSystems = PercentageSystem::all();
        foreach ($results as $result) {
    $percentage_obtained = (float) $result->percentage_obtained; // Ensure it's a numeric value
    
    // Handle cases where the percentage is less than 0
    if ($percentage_obtained <= 0) {
        $division = "Fail";
    } else {
        // Normal logic for finding matching division from PercentageSystem
        $matchingPercentage = $percentageSystems->first(function ($percentageSystem) use ($percentage_obtained) {
            return $percentage_obtained >= $percentageSystem->from_percentage && $percentage_obtained <= $percentageSystem->to_percentage;
        });

        if ($matchingPercentage) {
            $division = $matchingPercentage->division; // Get the division
            $status = $matchingPercentage->status; // Get the status
        }
    }
    
    // Update the result with division or status
    $result->update(['result_info' => $division ?? NULL]);
}



$groupedResults = StudentTestResult::orderBy('student_test_id')
    ->orderBy('total_final_marks', 'desc')
    ->get()
    ->groupBy('student_test_id');  // Group by student_test_id

foreach ($groupedResults as $student_test_id => $results) {
    $position = 1;  // Initialize position counter for each group
    $previousMarks = null;  // To track the previous student's marks
    $tiePosition = 0;  // For handling tie positions

    foreach ($results as $index => $result) {
        $currentMarks = $result->total_final_marks;

        // Check if the current marks are the same as the previous marks (tie)
        if ($currentMarks === $previousMarks) {
            $result->position = $tiePosition;  // Assign the same position for a tie
        } else {
            $result->position = $position;  // Assign the current position
            $tiePosition = $position;  // Set the tie position to the current one
        }

        $result->save();  // Save the position in the database

        $previousMarks = $currentMarks;  // Update previous marks for comparison
        $position++;  // Increment position for the next student in the group
    }
}

    }
    
    
   public function downloadStudentTestSolutionPDF()
{
    try {
       
        
        $student_tests = StudentTest::whereNull('test_solution_url')->where('test_status', 'submitted')->latest()
                            ->get();
                            foreach($student_tests as $student_test){
                                 $student = Student::find($student_test->student_id);
                                 if(!$student){
                                     return false;
                                 }
        // Generate the PDF using the view
        $pdf = PDF::loadView('front.print-test-solution', [
            'student' => $student,
            'student_test' => $student_test,
        ]);

        // Create a unique filename
        $filename = 'test_solutions/test-solution-' . $student->id . '-' . $student_test->test_uuid . '.pdf';

        // Define the path where the PDF will be stored
        $path = storage_path('app/public/' . $filename);

        // Save the PDF to the storage path
        $pdf->save($path);
            $student_test->update(['test_solution_url'=>$filename]);
        // Return or use the filename or path
        
                            }
       

    } catch (\Exception $ex) {
        // Handle the exception
        return response()->json([
            'success' => false,
            'message' => 'Failed to generate PDF',
            'error' => $ex->getMessage(),
        ], 500);
    }
}

   public function addfeedback(Request $request){
        $validator = Validator::make($request->all(), [
        'rated_for'=>'required',
        'rating'=>'required|integer|between:1,5',
        'feedback'=>'required|min:3|max:500',
        ]);
        $data = $request->all();
        if($validator->fails()){
            return response()->json([
                'status' => true,
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);      
        }else{
           $data['student_id'] = Auth::user()->id;
            $data['status']='hide';
            $data['content']=$request->feedback;
            $obj = \App\Feedback::create($data);
            return response()->json([
                'status' => true,
                'status_code' => 200,
                'message' => "Thank You for Feedback"
            ], 200);
        }
    }
    public function sitegstsetting(){
      $sitegst =   SiteGstSetting::first();
      return response()->json([
                'status' => true,
                'data' => $sitegst,
                'message' => "Get Successfully!"
            ], 200);
    }
    public function studenttestpackage(){
      $data =   Studentpackagedetail::where('package_status','active')->where('student_id',Auth::user()->id)->latest()->paginate(10);
      $pagination = [
            'current_page' => $data->currentPage(),
            'last_page' => $data->lastPage(),
            'per_page' => $data->perPage(),
            'total' => $data->total(), 
           
            'prev_page_url' => $data->previousPageUrl(),
            'next_page_url' => $data->nextPageUrl(),
            'first_page_url' => $data->url(1),
            'last_page_url' => $data->url($data->lastPage()),
        ];
      return response()->json([
                'status' => true,
                'pagination' => $pagination,
                'data' => StudentTestSeriesPackageResource::collection($data),
                'message' => "Get Successfully!"
            ], 200);
    }
     public function studenttest(){
      $data =   StudentPackageTest::where('student_id',Auth::user()->id)->where('test_status', 'active')->get();
      return response()->json([
                'status' => true,
                'data' => StudentTestResource::collection($data),
                'message' => "Get Successfully!"
            ], 200);
    }
    public function studenttestresult(){
      $data =   StudentTestResult::where('student_id',Auth::user()->id)->whereHas('student_test')->latest()->paginate(10);
      $pagination = [
            'current_page' => $data->currentPage(),
            'last_page' => $data->lastPage(),
            'per_page' => $data->perPage(),
            'total' => $data->total(), 
           
            'prev_page_url' => $data->previousPageUrl(),
            'next_page_url' => $data->nextPageUrl(),
            'first_page_url' => $data->url(1),
            'last_page_url' => $data->url($data->lastPage()),
        ];
      return response()->json([
                'status' => true,
                'pagination' => $pagination,
                'data' => StudentResultMainResource::collection($data),
                'message' => "Get Successfully!"
            ], 200);
    }
    
    
    public function studenttestpackagedetail($id){
      $data =   Studentpackagedetail::where('student_id',Auth::user()->id)->where('id', $id)->first();
      
      //$datatest =   StudentPackageTest::where('studentpackagedetail_id',$id)->where('student_id',Auth::user()->id)->get();
      $datatest = StudentPackageTest::where([
            'studentpackagedetail_id' => $id,
            'student_id' => Auth::user()->id,
        ])->pluck('test_id');
      $datatest1 =   StudentPackageTest::where('studentpackagedetail_id',$id)->where('student_id',Auth::user()->id)->paginate(10);
      $pagination = [
            'current_page' => $datatest1->currentPage(),
            'last_page' => $datatest1->lastPage(),
            'per_page' => $datatest1->perPage(),
            'total' => $datatest1->total(), 
           
            'prev_page_url' => $datatest1->previousPageUrl(),
            'next_page_url' => $datatest1->nextPageUrl(),
            'first_page_url' => $datatest1->url(1),
            'last_page_url' => $datatest1->url($datatest1->lastPage()),
        ];
     
        
      $papertypes1 = [
    'free_paper' => 'Free Paper',
    'full_test' => 'Full Test',
    'subject_wise' => 'Subject Wise',
    'chapter_wise' => 'Chapter Wise',
    'topic_wise' => 'Topic Wise',
    'current_affairs' => 'Current Affairs',
    'previous_year' => 'Previous Year',
];

// Get the test types and their counts
$testCounts = \App\Test::select('test_type', \DB::raw('count(*) as count'))
    ->whereIn('id', $datatest->pluck('test_id')->toArray())
    ->groupBy('test_type')
    ->pluck('count', 'test_type')
    ->toArray();

// Filter the $papertypes1 to include only those with test counts
$papertypesWithCounts = [];
foreach ($papertypes1 as $key => $value) {
    if (isset($testCounts[$key])) {
        $papertypesWithCounts[] = [
            'name' => $value,
            'count' => $testCounts[$key],
        ];
    }
}
      return response()->json([
                'status' => true,
                'pagination' => $pagination,
                'data' => new StudentTestSeriesPackageResource($data),
                'testdata' =>  StudentTestResource::collection($datatest1),
                'paper_types_count' => $papertypesWithCounts,
                'message' => "Get Successfully!",
                
            ], 200);
    }
      public function addToWallet(Request $request)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::user()->id);
            if($request->has('razorpay_payment_id')) {
                $api_key = ApiKey::where('id',4)->firstOrFail();
                $input = $request->all();
                $api = new Api($api_key->client_key,$api_key->secret_key);
                $payment = $api->payment->fetch($input['razorpay_payment_id']);
                $amount = $payment->amount/100;
                $data = array(
                    'student_id' => $student->id,
                    'wallet_amount_before_transaction' => $student->wallet_amount,
                    'wallet_amount_after_transaction' => $student->wallet_amount + $amount,
                    'amount' => $amount,
                    'transaction_type' => 'credit',
                    'payment_method' => 'Online',
                    'transaction_number' => $payment->order_id,
                    'transaction_detail' => json_encode($input),
                    'remark' => 'Add Fund to Wallet',
                    'transaction_status' => 'success',
                    'transaction_approved' => 'yes',
                );
                StudentWalletHistory::create($data);
                $student->update([
                    'wallet_amount' => $student->wallet_amount + $amount
                ]);
                $pageData = array(
                    'transaction_number' => $payment->order_id,
                    'transaction_status' => 'success',
                );
                $mobile_message_template = MobileMessageTemplate::where('id',3)->where('status','active')->first();
                if($mobile_message_template) {
                    
                }
                $email_template = EmailTemplate::where('id',3)->where('status','active')->first();
                if($email_template) {
    
                }
            } else {
                
            }
            DB::commit();
            return response()->json([
                'success'=>true,
                'message'=>'Added Successfully',
                ]);
        } catch (\Exception $ex) {
             return response()->json([
                    'success' => false,
                    'message' => $ex->getMessage().'-'.$ex->getLine()
                    
                ],500);
        }
    }
    
    public function proceedAddMoneyToWallet(Request $request)
    {
         $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'amount' => 'required|gt:0', 
            'online_payment_mode' => 'required|in:razorpay,ccavenue,cashfree',
            'live_stream_order_number' => 'nullable|string',
            'teacher_id' => 'nullable|integer',
            'redirect'=> 'nullable|string'
        ]);
        if($validator->fails()){
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        try {
            $student = Student::findOrFail(Auth::user()->id);
            $amount = round($request->amount,2);
            if($request->online_payment_mode == "razorpay"){
                $razor_pay_key = ApiKey::where('id',4)->firstOrFail();
            
            $razorPaymentOption = array(
                'amount' => $amount * 100,
                'currency' => 'INR',
                'notes'=> array('key1'=> 'value3','key2'=> 'value2')
            );
            $api = new Api($razor_pay_key->client_key,$razor_pay_key->secret_key);
            $razorPaymentData = $api->order->create($razorPaymentOption);
           return response()->json([
                            'success' => true,
                            'order_number' => $student->registration_number, 
                            'payment_method' => 'razorpay',
                            'key' => $razor_pay_key->client_key,
                            'amount' => $amount,
                            'currency' => 'INR',
                            'name' => 'ExamToaster',
                            'logo' => '',
                            "prefill"=>[
                                "name" => $student->name,
                                "email" => $student->email,
                                "contact" => $student->contact,
                            ],
                            "theme"=>[
                                "color"=>"#F37254"
                            ],
                            "order_id"=>$razorPaymentData['id'],
                        ]);
            }else if($request->online_payment_mode == 'cashfree'){ 
                        $api_key = ApiKey::where('id',7)->firstOrFail();
                        $curl = curl_init();
                        $amount = round($amount,2);
                    $orderdata = [
                       "order_amount" => $amount, 
                       "order_currency" => "INR",  
                       "customer_details" => [
                             "customer_id" => $student->registration_number, 
                             "customer_name" => $student->name, 
                             "customer_email" => $student->email, 
                             "customer_phone" => $student->contact ?? "7607770184" 
                          ], 
                       "order_meta" => [
                           "return_url" => url(
    '/api/v1/submit-order-online-payment-cashfree-wallet'
    .'?order_id='.$student->registration_number
    .'&live_stream='.$request->live_stream_order_number
    .'&teacher='.$request->teacher_id.'&redirect='.$request->redirect
)
                             ] 
                    ]; 
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                    'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                  DB::commit();
                  $datar = json_decode($response,true);
                  $student->update(['wallet_order_id'=>$datar['order_id']]);
                 return response()->json([
                            'success' => true,
                            'order_number' => $student->registration_number,
                            'payment_method' => 'cashfree',
                            'data' => ['payment_session_id'=>$datar['payment_session_id'],'order_id'=>$datar['order_id']],
                        ]);
                    }  
            
            
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'message' => $ex->getMessage().'-'.$ex->getLine()
                    
                ],500);
        }
    }
    
    public function walletSummary(){
      $data =   StudentWalletHistory::where('student_id',Auth::user()->id)->latest()->get();
      return response()->json([
                'status' => true,
                'data' => $data,
                'message' => "Get Successfully!"
            ], 200);
    }
     
    public function submitOrderOnlinePaymentcashfreewallet(Request $request)   {
        DB::beginTransaction();
        try {
           
            // $student = Student::findOrFail(Auth::user()->id);
            if($request->has('order_id')) {
                $student = Student::where('registration_number',$request->order_id)->firstOrFail();
                $api_key = ApiKey::where('id',7)->firstOrFail();
                $curl = curl_init();
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders/'.$student->wallet_order_id,
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'GET',
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                $response1 = json_decode($response);
                // return $response1;
                if($response1->order_status == "PAID"){
                    $amount = $response1->order_amount;
                   $data = array(
                    'student_id' => $student->id,
                    'wallet_amount_before_transaction' => $student->wallet_amount,
                    'wallet_amount_after_transaction' => $student->wallet_amount + $amount,
                    'amount' => $amount,
                    'transaction_type' => 'credit',
                    'payment_method' => 'Online',
                    'transaction_number' => $student->wallet_order_id,
                    'transaction_detail' => json_encode($response1),
                    'remark' => 'Add Fund to Wallet',
                    'transaction_status' => 'success',
                    'transaction_approved' => 'yes',
                );
                StudentWalletHistory::create($data);
                $student->update([
                    'wallet_amount' => $student->wallet_amount + $amount
                ]);
                $pageData = array(
                    'transaction_number' => $student->wallet_order_id,
                    'transaction_status' => 'success',
                );
                DB::commit();
                $liveStream = $request->live_stream;
$teacherId  = $request->teacher;
$redirect = $request->redirect;

if ($liveStream && $teacherId) {

    return redirect(
        'https://theexamtime.com/startVideoCall/'
        .$liveStream.'/'.$teacherId
    );
}

if ($redirect) {

    return redirect(
        'https://theexamtime.com/'.$redirect
    );
}


// normal wallet recharge
return redirect('https://theexamtime.com/thank-you/'.$request->order_id);
                // return response()->json([
                //     'success' => true,
                //     'order_number' => $student_package->order_number
                // ],200);
                }else{
                    return redirect('https://theexamtime.com/thank-you/'.$request->order_id);
                    return response()->json([
                    'success' => false,
                    'order_status' => $response1->order_status,
                    'message' => 'Something went wrong!'
                ],200);
                }
                 
            }else{
                return response()->json([
                    'success' => false
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
            DB::rollback();
        }
    }
    
    public function getresourcesstudent(Request $request){
      $data = \App\TrainingResourceUserDownloadModal::where('student_id', Auth::user()->id)->latest()
    ->when($request->order_number, function ($query, $order_id) {
        $query->whereHas('order', function ($query1) use ($order_id) {
            $query1->where('order_number', $order_id);
        });
    })
    ->when($request->type, function ($query, $type) {
        $query->whereHas('resources', function ($query1) use ($type) {
            $query1->where('type', $type);
        });
    })
    ->paginate(10);

      
      return response()->json([
          'success'=>true,
          'pagination'=>$this->paginations($data),
          'data'=>TrainingResourceUserPdfResource::collection($data),
          ]);
    }
    
    public function membershippackageup()
    {
        try {
            $membershappackages = MemberShipResourceModal::where('status','active')->where('time','yearly')->get();
             return response()->json([
                'success' => true,
                'message' => 'Get Successfully!',
                'data' => $membershappackages,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage()."-".$ex->getLine(),
            ]);
        }
    }
    
    public function notifications(){
        $notifications = Notification::where('status', 'unread')->where('student_id',Auth::user()->id)->get(['id','subject','message','created_at']);
        return response()->json([
                'success' => true,
                'message' => 'Get Successfully!',
                'data' => $notifications,
            ]);
    }
    
    public function markreadnotifications($id){
        $notifications = Notification::where('status', 'unread')->where('student_id',Auth::user()->id)->where('id',$id)->first();
        if(!$notifications){
          return response()->json([
                'success' => false,
                'message' => 'Not Found!',
            ],404);   
        }
        markAsRead($id);
        return response()->json([
                'success' => true,
                'message' => 'Updated Successfully!',
            ]);
    }
    
    public function notificationemailsend(){
        try{
        $notifications = Notification::where('email_send', 'no')->get();
            foreach ($notifications as $notification) {
                $user = Student::find($notification->student_id);
                $data = [
                    'subject' => $notification->subject,
                    'message' => $notification->message,
                    'link' => $notification->link,
                ];
                
                $user->notify(new StudentNotification($data));
                $notification->update(['email_send'=>'yes']);
            }
        }catch(\Exception $ex){
            echo $ex->getMessage();
        }
    }
    
    public function getteacheroncallterm(){
        $data = \App\ManageTermContent::where('id',3)->first()->content;
        return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'GET Successfully!',
            ]);
    }
    public function getcoupouns(Request $request)
{
    $data = Coupon::when($request->coupon_for, function($query) use ($request) {
        $query->where('coupon_for', $request->coupon_for)->orwhere('coupon_for', 'all');
    })
    ->latest()
    ->where('status', 'active')
    ->whereDate('active_from', '<=', now())
    ->whereDate('active_till', '>=', now())
    ->get([
        'id', 
        'coupon_code', 
        'discount_type', 
        'discount', 
        'max_discount', 
        'remark', 
        'active_from', 
        'active_till',
        'coupon_for',
    ]);

    return response()->json([
        'success' => true,
        'data' => $data,
        'message' => 'GET Successfully!',
    ]);
}


    public function getpopupbanner(Request $request)
    {
        $data = PromotionalBanner::first();
        $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => 'GET Successfully!',
        ]);
    }
    
    public function checkCashfree()
    {
        $order_cost_after_gst = 120;
        $api_key = ApiKey::where('id',7)->firstOrFail();
            $curl = curl_init();
            $amount = (string)round($order_cost_after_gst,2);
            $order_number = "123444444";
        $orderdata = [
           "order_amount" => $amount, 
           "order_currency" => "INR",  
           "customer_details" => [
                 "customer_id" => 1, 
                 "customer_name" => 'shalini', 
                 "customer_email" => 'shalinitripathi060@gmail.com', 
                 "customer_phone" => "9648672391" 
              ], 
           "order_meta" => [
                    "return_url" => url('/api/v1/submit-order-online-payment-cashfree?order_id='.$order_number)
                 ] 
        ]; 
                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://sandbox.cashfree.com/pg/orders',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>json_encode($orderdata),
                  CURLOPT_HTTPHEADER => array(
                     'X-Client-Secret: '.$api_key->secret_key,
                    'X-Client-Id: '.$api_key->client_key,
                    'x-api-version: 2023-08-01',
                    'Content-Type: application/json',
                    'Accept: application/json'
                  ),
                ));
                
                $response = curl_exec($curl);
                
                curl_close($curl);
                dd($response);
    }
    
    
    public function getsectioninfo($question_id, $student_test)
    { 
        $section_info = [];
        $hasSection = null;
        $sectionDetails = null;


        if ($student_test) {
            if (!empty($student_test->has_section)) {
                $hasSection = $student_test->has_section;
            }
        
            if (!empty($student_test->section_details)) {
                $sectionDetails = json_decode($student_test->section_details);
            }
        }


        if ($hasSection === null || $sectionDetails === null) {
            $test = Test::where('id', $student_test->test_id)
                        ->where('status', 'active')
                        ->firstOrFail();
        
            if ($hasSection === null) {
                $hasSection = $test->has_section;
            }
        
            if ($sectionDetails === null) {
                $sectionDetails = !empty($test->section_details) ? json_decode($test->section_details) : null;
            }
        }
        
        if ($hasSection === "yes" && $sectionDetails) {
        
            if ($sectionDetails && count($sectionDetails) > 0) {
                foreach ($sectionDetails as $sectionDetail) {
                    
                    $completedMasterCount = 0;
        
                    $sectionarr = [
                        'current_section_name' => '',
                        'current_master_name' => '',
                    ];
        
                    // Check master question
                    if (isset($sectionDetail->section_has_master_question) && $sectionDetail->section_has_master_question === "yes" && !empty($sectionDetail->section_question_details) && is_iterable($sectionDetail->section_question_details)) {
                        foreach ($sectionDetail->section_question_details as $masterDetail) {
                            
                             if (isset($masterDetail->master_question_question_ids) && is_array($masterDetail->master_question_question_ids) && in_array($question_id, $masterDetail->master_question_question_ids)) {
                                $sectionarr['current_master_name'] = $masterDetail->master_question_name ?? '';
                                break; // Assuming one match is enough
                            }
                        }
                        
                        
                    }
        
                    // Check regular section question
                    if (isset($sectionDetail->section_question_ids) && is_array($sectionDetail->section_question_ids) && in_array($question_id, $sectionDetail->section_question_ids)) {
                        $sectionarr['current_section_name'] = $sectionDetail->section_name ?? '';
                    }
        
                    // Only add to result if any relevant info is found
                    if (!empty($sectionarr['current_section_name']) || !empty($sectionarr['current_master_name'])) {
                        $section_info[] = $sectionarr;
                    }
                }
            }
        }
        return $section_info;
    }
    
    
    public function studentQuizList()
    {
        $student = Student::findOrFail(Auth::user()->id);
        $quizs = StudentQuiz::select(
                'student_quizs.*',
                DB::raw('(mark_obtained / max_mark * 100) as percentage')
            )
            ->withCount(['questions as total_question'])
            ->where('student_id', $student->id)
            ->orderByDesc('percentage')       // Sort by score
            ->orderBy('total_time_taken')     // Tie-breaker: less time = higher rank
            ->get()
            ->map(function ($item) {
                $item->time_in_mins = round($item->total_time_taken / 60, 2);
                return $item;
            });

        // --- Assign rank & position directly into $quizs ---
        $prevPercentage = null;
        $prevTime = null;
        $currentRank = 0;
        $actualPosition = 0;
        
        $positions = [
            1 => 'Champion',
            2 => 'Runner Up',
            3 => '2nd Runner Up',
        ];
        
        foreach ($quizs as $item) {
            $actualPosition++;
        
            // Handle ties (same percentage + same time)
            if ($item->percentage == $prevPercentage && $item->total_time_taken == $prevTime) {
                $item->rank = $currentRank;
            } else {
                $currentRank = $actualPosition;
                $item->rank = $currentRank;
            }
        
            // Add position title for top 3
            $item->position = $positions[$item->rank] ?? null;
        
            // Remember current values
            $prevPercentage = $item->percentage;
            $prevTime = $item->total_time_taken;
            $item->user_answer_count = $item->total_question - $item->not_attempted_question_count;
        }
                    
        
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $quizs
        ],200);
    }
    public function couponList(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'coupon_for' => 'required',
        ]);
        if($validator->passes()) {
            $coupon = Coupon::where('coupon_for',$request->coupon_for)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->get();
             return response()->json([
                'success' => true,
                'message' => 'Get Successfully!',
                'data' => $coupon
            ],200);
        }
        else
        {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ],422);
        }
    
    }
    
    public function gettaxdata($test_series_id, $type, $couponAmount)
    {
        $student = Student::findOrFail(Auth::user()->id);
        $gstArr = [];
        $gst_setting = GstSetting::where('is_gst_apply', "yes")->first();
        $admin = User::where('id',2)->firstOrFail();
         
        if($type == 'series') {
            $test_series = TestSeries::whereIn('id',explode(",",$test_series_id))->where('is_current_version',1)->where('status','active')->sum('cost_after_discount');
           $package_cost_after_discount = $test_series;
           $test_series_data = TestSeries::whereIn('id',explode(",",$test_series_id))->where('is_current_version',1)->where('status','active')->get();
           $mrp = $test_series_data->sum('cost');
            $prediscount = $test_series_data->sum('discount');
            $offer_price = $test_series_data->sum('final_price');
            $prediscountAmount = $mrp - $package_cost_after_discount;
        }
        if($type == 'single_paper') {
        //     $test = Test::whereIn('id',explode(",",$test_series_id))->where('status','active')->sum('cost_after_discount');
        //   $package_cost_after_discount =  $test;
        //   $testData = Test::whereIn('id',explode(",",$test_series_id))->where('status','active')->get();
        //   $mrp = $testData->sum('cost');
        //   $prediscount = $testData->sum('discount');
        //   $offer_price = $testData->sum('final_price');
        //   $prediscountAmount = $mrp - $package_cost_after_discount;
        
        // 10 feb (by shalini)
            $testIds = explode(",", $test_series_id);

            $package_cost_after_discount = 0;
            $mrp = 0;
            $prediscount = 0;
            $offer_price = 0;

            // Per-test free attempt map
            $freeAttemptTestIds = StudentTestAttempt::where('student_id', $student->id)
                ->whereIn('test_id', $testIds)
                ->where('purchase_type', 'free_test')
                ->where('is_free_limit_use', 1)
                ->pluck('test_id')
                ->flip();

            $tests = Test::whereIn('id', $testIds)
    ->where('status', 'active')
    ->where('is_current_version', 1)
    ->get();

            foreach ($tests as $test) {
        
                $price = $test->getEffectivePrice(
                    $freeAttemptTestIds->has($test->id)
                );
        
                // MRP (original price)
                $mrp += (float) $price['cost'];
        
                // Discount
                $prediscount += (float) $price['discount'];
        
                // Offer price (after discount)
                $offer_price += (float) $price['cost_after_discount'];
            }

            $package_cost_after_discount = $offer_price;
            $prediscountAmount = $mrp - $package_cost_after_discount;        
        }
        
        $subtotal = $package_cost_after_discount - $couponAmount;
        if($student->state_id == $admin->state_id) {
            $igst_percentage = $gst_setting->igst  ?? 0;
            $cgst_percentage = $gst_setting->cgst  ?? 0;
            $sgst_percentage = $gst_setting->sgst  ?? 0;
            $total_gst_percentage = $cgst_percentage + $sgst_percentage;
            $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
            $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
            $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
            $total_gst_amount = $sgst_amount + $cgst_amount;
            $final_amount = $package_cost_after_discount + $total_gst_amount - $couponAmount;
            $gst_type = isset($gst_setting) ? 'CGST + SGST' : null;
        } else {
            $igst_percentage = $gst_setting->igst  ?? 0;
            $cgst_percentage = $gst_setting->cgst  ?? 0;
            $sgst_percentage = $gst_setting->sgst  ?? 0;
            $total_gst_percentage = $igst_percentage;
            $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
            $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
            $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
            $total_gst_amount = $igst_amount;
            $final_amount = $package_cost_after_discount + $total_gst_amount - $couponAmount;
            $gst_type =isset($gst_setting) ? 'IGST' : null;
        }
        
        $gstArr = [
            'gst_type' => $gst_type,
            'gst_percentage' => $total_gst_percentage,
            'cgst_percentage' => $cgst_percentage,
            'sgst_percentage' => $sgst_percentage,
            'igst_percentage' => $igst_percentage,
            'cgst_amount' => $cgst_amount,
            'sgst_amount' => $sgst_amount,
            'igst_amount' => $igst_amount,
            'total_gst_amount' => $total_gst_amount,
            'mrp' => $mrp,
            'pre_discount' => $prediscount,
            'offer_price' => $offer_price,
            'subtotal' => $subtotal,
            'final_amount' => $final_amount,
            'pre_discount_amount' => $prediscountAmount,
        ];
        
        return $gstArr;

    }
    
  public function getorderByorderid(Request $request, $orderid)
{
    try {

        if (!Auth::user()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
                'data' => [],
            ], 401);
        }

        $student = Student::findOrFail(Auth::user()->id);

        $type = $request->query('order_type'); // optional

        $order = null;
        $resolvedType = null;

        $order = retry(5, function () use ($type, $student, $orderid, &$resolvedType) {

            /** =====================
             * IF TYPE IS PROVIDED
             * ===================== */
            if (!empty($type)) {

                switch ($type) {

                    case 'live-classes':
                        $resolvedType = 'live-classes';
                        return LiveClassMembershipStudent::where('student_id', $student->id)
                            ->where('order_number', $orderid)
                            ->first();

                    case 'teacher-on-call':
                        $resolvedType = 'teacher-on-call';
                        return StudentTeacherOnCallPackage::where('student_id', $student->id)
                            ->where('order_number', $orderid)
                            ->first();

                    case 'interviews':
                        $resolvedType = 'interviews';
                        return InterviewMembershipStudent::where('student_id', $student->id)
                            ->where('order_number', $orderid)
                            ->first();

                    case 'single-papers':
                    case 'test-series':
                        $resolvedType = $type;
                        return Studentpackage::where('student_id', $student->id)
                            ->where('order_number', $orderid)
                            ->first();
                }
            }

            /** =====================
             * AUTO DETECTION (NO TYPE)
             * ===================== */

            if ($order = LiveClassMembershipStudent::where('student_id', $student->id)
                    ->where('order_number', $orderid)->first()) {
                $resolvedType = 'live-classes';
                return $order;
            }

            if ($order = StudentTeacherOnCallPackage::where('student_id', $student->id)
                    ->where('order_number', $orderid)->first()) {
                $resolvedType = 'teacher-on-call';
                return $order;
            }

            if ($order = InterviewMembershipStudent::where('student_id', $student->id)
                    ->where('order_number', $orderid)->first()) {
                $resolvedType = 'interviews';
                return $order;
            }

            if ($order = Studentpackage::where('student_id', $student->id)
                    ->where('order_number', $orderid)->first()) {

                // differentiate test-series vs single-papers
                $resolvedType = $order->type === 'single_paper'
                    ? 'single-papers'
                    : 'test-series';

                return $order;
            }

            return null;

        }, 200);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Your order is being processed, please wait',
                'data' => [],
            ], 200);
        }

        // 🔥 NORMALIZATION (single source of truth)
        $normalized = normalizeOrder($order, $resolvedType);

        return response()->json([
            'success' => true,
            'message' => 'Order data',
            'data' => [
                'order_number'   => $order->order_number,
                'order_date'     => $order->created_at,
                'total_amount'   => $normalized->order_cost_after_gst,
                'payment_status' => $normalized->payment_status === 'paid'
                    ? 'Payment Success'
                    : 'Payment Failed',
                'payment_method' => $normalized->payment_method ?? '-',
                'order_type'     => match ($resolvedType) {
                    'test-series'     => 'Test Series',
                    'single-papers'   => 'Single Paper',
                    'teacher-on-call' => 'Teacher on Call',
                    'interviews'      => 'Interview Practice',
                    'live-classes'    => 'Live Classes',
                    default           => 'Unknown',
                },
            ],
        ], 200);

    } catch (\Exception $ex) {

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong',
            'error' => $ex->getMessage(),
        ], 400);
    }
}


private function normalizeApiOrder($order, $type)
{
    // Payment status mapping
    $paymentStatus = match ($order->payment_status ?? null) {
        'paid'     => 'success',
        'failed'   => 'failed',
        default    => 'pending',
    };

    // Order type label
    $orderTypeLabel = match ($type) {
        'test-series'     => 'Test Series',
        'single-papers'   => 'Single Paper',
        'live-classes'    => 'Live Classes',
        'teacher-on-call' => 'Teacher on Call',
        'interviews'      => 'Interview Practice',
        'resources'       => 'Resources Membership',
        default           => 'Order',
    };

    // Total amount
    $totalAmount = match ($type) {
        'live-classes'    => $order->total_amount_paid ?? 0,
        'interviews'      => $order->total_amount_paid ?? 0,
        default           => $order->order_cost_after_gst ?? 0,
    };

    return [
        'order_number'   => $order->order_number,
        'order_date'     => optional($order->created_at)->format('d M Y, h:i A'),
        'total_amount'   => round($totalAmount, 2),
        'payment_status' => $paymentStatus,
        'payment_method' => $order->payment_method ?? $order->online_payment_mode ?? '-',
        'order_type'     => $orderTypeLabel,
    ];
}

        
        
      
    
    
    public function getQuestionmarks($test_uuid, $type, $subQuesCount)
    {
        $student = Student::findOrFail(Auth::user()->id);
    
        $student_test = StudentTest::where('test_uuid', $test_uuid)
            ->where('student_id', $student->id)
            ->firstOrFail();
    
        $typeMap = [
            'fill_in_the_blank' => 'positive_marks_per_question_fill_in_the_blank',
            'true_false' => 'positive_marks_per_question_true_false',
            'multiple_choice' => 'positive_marks_per_question_mcq',
            'digit_numeric' => 'positive_marks_per_question_digit_numeric',
            'reasoning_subjective' => 'positive_marks_per_question_reasoning',
            'multiple_answer' => 'positive_marks_per_question_mca',
            'passage' => 'positive_marks_per_question_passage',
        ];
    
        $marks = $student_test->{$typeMap[$type] ?? ''} ?? 0;
    
        $submarks = "";
    
        if ($type === 'passage' && $subQuesCount > 0 && $marks > 0) {
            // Recommended correct formula:
            $submarks = $marks / $subQuesCount;
        }
    
        return [
            'marks' => $marks,
            'each_sub_question_marks' => $submarks,
        ];
    }
    
    
private function generateShuffledOrder($test, $student_test)
{
    $finalOrder = [];


    $hasSection = null;
    $sectionDetails = null;


    if ($student_test) {
        if (!empty($student_test->has_section)) {
            $hasSection = $student_test->has_section;
        }
    
        if (!empty($student_test->section_details)) {
            $sectionDetails = json_decode($student_test->section_details);
        }
    }
    
    if ($hasSection === null || $sectionDetails === null) {

        if ($hasSection === null) {
            $hasSection = $test->has_section;
        }

        if ($sectionDetails === null) {
            $sectionDetails = !empty($test->section_details) ? json_decode($test->section_details) : null;
        }
    }
    
    
    
    
    
    // CASE 1 — TEST WITHOUT SECTIONS → ALLOW SHUFFLING
    if ($hasSection === "no") {

        $questions = StudentTestDetail::where('student_test_id', $student_test->id)
            ->pluck('question_id')
            ->toArray();

        shuffle($questions); // only shuffle when no sections
        return array_values($questions);
    }

    // CASE 2 — TEST HAS SECTIONS → NO SHUFFLE, KEEP ORIGINAL ORDER
    $sections = $sectionDetails;

    foreach ($sections as $section) {

        // SECTION WITH MASTER QUESTIONS → maintain master order
        if (isset($section->section_has_master_question) && $section->section_has_master_question === "yes" && !empty($section->section_question_details)) {
            foreach ($section->section_question_details as $master) {
                $qList = $master->master_question_question_ids ?? [];
                $finalOrder = array_merge($finalOrder, $qList); // append in defined order
            }
        } 

        // SECTION WITHOUT MASTER QUESTIONS → maintain section_question_ids order
        else if (!empty($section->section_question_ids)) {
            $qList = $section->section_question_ids;
            $finalOrder = array_merge($finalOrder, $qList);
        }
    }

    return array_values(array_unique($finalOrder));
}


public function demoAgoraToken($channel, $uid)
{
    try {
        $appId        = env('AGORA_APP_ID');
        $appCert      = env('AGORA_APP_CERTIFICATE');
 
        $expire       = Carbon::now()->timestamp + 3600;
        $role         = RtcTokenBuilder::RolePublisher;
 
        // 🎥 RTC TOKEN (Audio/Video)
        $rtcToken = RtcTokenBuilder::buildTokenWithUserAccount(
            $appId,
            $appCert,
            $channel,
            $uid,
            $role,
            $expire
        );
 
        // 💬 RTM TOKEN (Chat)
        $rtmToken = AgoraRTM::generateToken(
            $appId,
            $appCert,
            $uid
        );
 
        return response()->json([
            'success'   => true,
            'app_id'    => $appId,
            'channel'   => $channel,
            'uid'       => $uid,
            'rtc_token' => $rtcToken,
            'rtm_token' => $rtmToken
        ]);
 
    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
            'message' => $ex->getMessage() . ' - ' . $ex->getLine()
        ]);
    }
}

    public function teacherOnCallorderdetail($order_number)  
    { 
        try {
            $student = Student::findOrFail(Auth::user()->id);
            
            $studentorder = StudentTeacherOnCallPackage::where('student_id', $student->id)
                ->where('order_number', $order_number)
                ->first();
            
            if (!$studentorder) {
                return response()->json([
                        'success' => false,
                        'message' => 'Not Found'
                    ], 404);
                
            }
            
            $studentpackage = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('order_number',$order_number)->first();
              $studentpackagedetail = StudentTeacherOnCallPackage::where('student_id',$student->id)->with('eaxamcategory:id,name')->where('order_number',$order_number)->get(); 
        //  $studentpackagedetail = Studentpackagedetail::where('student_id',$student->id)->where('studentpackage_id',$studentpackage->id)->with('eaxamcategory:id,name')->get(['id','package_name','package_cost','package_discount_amount','package_cost_after_discount','package_validity','package_expiry_date','total_number_of_tests','number_of_attempt_allowed']);
        $student_package_tests = StudentPackageTest::where('student_id',$student->id)
        ->where('test_status','active')  
        ->where('studentpackage_id',$studentpackage->id)
        ->with('studenttests')
        ->get();   
        $addonminute = StudentTeacherOnCallPackageExtraMinute::where('student_teacher_on_call_package_id',$studentpackage->id)->where('payment_status','paid')->get();
         $d1 = \App\Http\Resources\TeacherOnCallPackageResource::collection($studentpackagedetail);
         $d2 = \App\Http\Resources\TeacherOnCallPackageExtraResource::collection($addonminute);
         $datar = $d1->merge($d2);
   
           $user = User::where('id',2)->first();
           $gstsetting = SiteGstSetting::first();
             return response()->json([
                'success' => true,
                'orderdata' => [
                    'invoice_url' => $studentpackage->invoice_url ?? null,
                    'order_type'=>$studentorder->order_type ?? 'Teacher on Call',
                    'order_status'=>$studentorder->order_status,
                    'order_number'=>$studentorder->order_number,
                    'created_at'=>$studentorder->created_at,
                    // 'payment_method'=>$studentorder->payment_method,
                    'name'=>$student->name,
                    'add_on_min'=> $studentpackage->total_minutes + (count($addonminute) >0 ? ($addonminute->sum('total_minutes')) : 0),
                    'email'=>$student->email,
                    'contact'=>$student->contact,
                    'address'=>$student->address,
                    'package_cost_sum'=>$studentorder->cost + (count($addonminute) >0 ? $addonminute->sum('cost') : 0),
                    'payment_method'=>$studentpackage->online_payment_mode !="" ? "online": 'wallet',
                    
                    'online_payment_mode'=>$studentpackage->online_payment_mode,
                    'order_payment_date'=>$studentpackage->order_payment_date,
                    'payment_status'=>$studentorder->payment_status,
                    'pre_discount_sum'=> max($studentorder->discount, 0), //$studentorder->order_discount_amount + (count($addonminute) >0 ? (max($addonminute->sum('cost') - $addonminute->sum('cost_after_discount'), 0) ) : 0),
                    'subtotal'=>$studentorder->cost_after_discount + (count($addonminute) >0 ? ($addonminute->sum('cost_after_discount')) : 0),
                    'coupon_code'=>$studentpackage->coupon_code,
                    'coupon_discount'=>$studentpackage->coupon_discount + (count($addonminute) >0 ? ($addonminute->sum('order_cost_after_coupon_discount') - $addonminute->sum('cost_after_discount')) : 0) ,
                    'gst_percentage'=>$studentorder->total_gst_percentage,
                    'gst_type'=>$studentpackage->gst_type,
                    'gst_amount'=>$studentorder->total_gst_amount,//(string)round($studentorder->total_gst_amount - $studentorder->order_cost_after_discount,2) + (count($addonminute) >0 ? ($addonminute->sum('total_gst_amount')) : 0),
                    'total_amount'=>(string)$studentorder->order_cost_after_gst + (count($addonminute) >0 ? ($addonminute->sum('order_cost_after_gst')) : 0),
                    'transaction_number'=>$studentorder->transaction_number,
                    'invoice_number'=>$studentorder->invoice_number, 
                    'invoice_term'=>$gstsetting->invoice_term,
                    'studentpackagedetail' => $datar,
                    ], 
                    "companydata"=>[
                        "company_name"=>$user->company_name,
                        "address"=>$user->address,
                        "email"=>$user->email,
                        "mobile_number"=>$user->mobile_number,
                        "state"=>$user->state->name,
                        ],
                'data' => StudentPackageTestResource::collection($student_package_tests)
            ]);
        } catch (\Exception $ex) { 
            return response()->json([
                    'success' => false,
                    'msgText' =>$ex->getMessage().$ex->getLine(),
                ]);
        }
    }

 public function Notificationlist()
    {
        $student = Auth::user();

        $messages = StudentMessage::where('student_id', $student->id)
                    ->latest()
                    ->get()
                    ->map(function($msg){
                        return [
                            'id'         => $msg->id,
                            'title'      => $msg->title,
                            'content'    => $msg->content,   // contains HTML
                            'attachment' => $msg->attachment ? asset('storage/'.$msg->attachment) : null,
                            'is_read'    => $msg->is_read ?? 0,
                            'date'       => $msg->created_at->format('d M Y h:i A'),
                        ];
                    });

        return response()->json([
            'success' => true,
            'notifications' => $messages,
        ]);
    }

    public function notificationMarkRead($id)
   {
    $student = Auth::user();

    $notif = StudentMessage::where('id',$id)
              ->where('student_id',$student->id)
              ->firstOrFail();

    $notif->update(['is_read'=>1]);

    return response()->json(['success'=>true]);
    }

  public function studentFeedbackOptions()
{
    $student = Auth::user();

    // 1️⃣ Master options with IDs
    $allOptions = [
        1 => ['key' => 'Test Series',        'label' => 'Test Series'],
        2 => ['key' => 'Teacher on Call',    'label' => 'Teacher on Call'],
        3 => ['key' => 'Live Classes',       'label' => 'Live Classes'],
        4 => ['key' => 'Mockup Interviews',  'label' => 'Mockup Interviews'],
        5 => ['key' => 'Resources',          'label' => 'Resources'],
        6 => ['key' => 'PYQ',                'label' => 'PYQ'],
        7 => ['key' => 'Our Support',        'label' => 'Our Support'],
        8 => ['key' => 'Overall Experience with The Exam Time', 'label' => 'Overall Experience with The Exam Time'],
    ];

    // 2️⃣ Already used option keys by this student
    $usedOptions = \App\Feedback::where('student_id', $student->id)
        ->pluck('rated_for') // example: test_series, pyq
        ->toArray();

    // 3️⃣ Filter options (remove already used)
    $response = [];

    foreach ($allOptions as $id => $option) {
        if (!in_array($option['key'], $usedOptions)) {
            $response[] = [
                'id'    => $id,
                'key'   => $option['key'],
                'label' => $option['label'],
            ];
        }
    }

    return response()->json([
        'status' => true,
        'data'   => $response
    ]);
}

public function submitStudentLiveStreamFeedback(Request $request, $live_stream_id)
{
    DB::beginTransaction();

    try {
         $student = Auth::user();

        // ✅ Validate input
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);
        // ✅ Ensure student belongs to this live stream
        $liveStream = StudentTeacherOnCallLiveStreaming::where('live_stream_order_number', $live_stream_id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        // ✅ Create review if not exists (or fetch existing)
        $review = TeacherOnCallReview::firstOrCreate(
            [
                'student_teacher_on_call_live_streaming_id' => $liveStream->id,
            ],
            [
                'student_id'  => $student->id,
                'teacher_id'  => $liveStream->teacher_id,
                'is_approved' => 0, // pending by default
            ]
        );

        // ✅ Student can ONLY update student-side fields
        $review->update([
            'teacher_rating' => $request->rating,
            'teacher_review' => $request->review,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Student feedback submitted successfully.'
        ]);

    } catch (\Exception $ex) {
        DB::rollback();

        return response()->json([
            'success' => false,
            'message' => $ex->getMessage(),
        ]);
    }
}


public function submitLiveClassFeedback(Request $request, $live_stream_id)
{
    DB::beginTransaction();

    try {
        $student = Auth::user();

        // ✅ Validate input
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        // ✅ verify student attended the class
        $liveClass = LiveClassSchedule::where('live_stream_order_number', $live_stream_id)
            ->firstOrFail();


        // ✅ create or fetch review
        $review = LiveClassReview::firstOrCreate(
            [
                'student_teacher_on_call_live_streaming_id' => $liveClass->id,
                'student_id' => $student->id,
            ],
            [
                'teacher_id' => $liveClass->teacher_id,
                'is_approved' => 0,
            ]
        );

        // ✅ update student feedback
        $review->update([
            'student_rating' => $request->rating,
            'student_review' => $request->review,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Live class feedback submitted successfully.'
        ]);

    } catch (\Exception $e) {
        DB::rollback();

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ]);
    }
}

function filterTestsByAttemptLimit($tests)
{
    return $tests->filter(function ($test) {

        $attempt = StudentTestAttempt::where('student_id', Auth::user()->id)
            ->where('package_id', $test->studentpackage_id)
            ->where('test_id', $test->test_id)
            ->where('purchase_type', 'single_paper')
            ->latest()
            ->first();

        // Attempt nahi mila → test allow
        if (!$attempt) {
            return true;
        }

        // attempted_number >= re_attempt_number → test remove
       return $attempt->attempted_number < $attempt->re_attempt_number;
    })->values(); // ✅ Reset keys
  
}


public function processReferralOnOrder(Request $request)
{
    $request->validate([
        'order_number' => 'required|string',
    ]);

    DB::beginTransaction();

    try {

        $student = Student::find(Auth::user()->id);

        if (!$student || !$student->referred_by) {
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'No referral applicable'
            ]);
        }

        $sender = Student::where('referral_code', $student->referred_by)->first();

        if (!$sender) {
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Referral sender not found'
            ]);
        }

        $senderCredited = false;
        $receiverCredited = false;

        /*
        |--------------------------------------------------------------------------
        | SENDER CREDIT (FIRST ORDER REQUIRED)
        |--------------------------------------------------------------------------
        */
        if (
            $student->sender_first_order_required === 'yes' &&
            $student->sender_amount_status !== 'success'
        ) {

            do {
                $tx = 'REF-S-' . random_int(100000, 999999);
            } while (
                StudentWalletHistory::where('transaction_number', $tx)->exists()
            );

            StudentWalletHistory::create([
                'student_id' => $sender->id,
                'amount' => $student->sender_amount,
                'wallet_amount_before_transaction' => $sender->wallet_amount,
                'wallet_amount_after_transaction' =>
                    $sender->wallet_amount + $student->sender_amount,
                'transaction_number' => $tx,
                'remark' => 'Referral reward (sender) | Order: ' . $request->order_number,
                'transaction_status' => 'success',
                'transaction_approved' => 'yes',
            ]);

            $sender->update([
                'wallet_amount' =>
                    $sender->wallet_amount + $student->sender_amount,
            ]);

            $student->update([
                'sender_amount_status' => 'success',
            ]);

            $senderCredited = true;
        }

        /*
        |--------------------------------------------------------------------------
        | RECEIVER CREDIT (FIRST ORDER REQUIRED)
        |--------------------------------------------------------------------------
        */
        if (
            $student->receiver_first_order_required === 'yes' &&
            $student->receiver_amount_status !== 'success'
        ) {

            do {
                $tx = 'REF-R-' . random_int(100000, 999999);
            } while (
                StudentWalletHistory::where('transaction_number', $tx)->exists()
            );

            StudentWalletHistory::create([
                'student_id' => $student->id,
                'amount' => $student->receiver_amount,
                'wallet_amount_before_transaction' => $student->wallet_amount,
                'wallet_amount_after_transaction' =>
                    $student->wallet_amount + $student->receiver_amount,
                'transaction_number' => $tx,
                'remark' => 'Referral reward (receiver) | Order: ' . $request->order_number,
                'transaction_status' => 'success',
                'transaction_approved' => 'yes',
            ]);

            $student->update([
                'wallet_amount' =>
                    $student->wallet_amount + $student->receiver_amount,
                'receiver_amount_status' => 'success',
            ]);

            $receiverCredited = true;
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'sender_credited' => $senderCredited,
            'receiver_credited' => $receiverCredited,
            'message' => 'Referral processed successfully'
        ]);

    } catch (\Exception $e) {

        DB::rollBack();

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}


public function generateTestInvoice($orderId)
{
    try {
        $student = Student::findOrFail(50);

        $order = LiveClassMembershipStudent::where('id', $orderId)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $user = User::where('id', 2)->firstOrFail();


       $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
    'student' => $student,
    'order' => $order,
    'type' => 'live-classes',
    'user' => $user,
    'url' => config('app.url'),
])->setOptions([
    'defaultFont' => 'sans-serif',
    'isRemoteEnabled' => true
]);

        // 🔥 just render in browser
        return $pdf->stream('invoice_'.$order->order_number.'.pdf');

    } catch (\Exception $ex) {
        return response()->json([
            'success' => false,
            'msg' => $ex->getMessage()
        ]);
    }
}


public function createInvoiceUrl($student, $studentpackages, $type)
{
    foreach($studentpackages as $studentpackage)
    {
        if(
    $studentpackage->payment_status == "paid" &&
    empty($studentpackage->invoice_url)
)
        {
            $user = User::where('id',2)->firstOrFail();
            if($studentpackage->id == 118)
            {
                dd($studentpackage->toArray());
            }
            
          
              $pdf = PDF::loadView('admin.student.print-student-order-invoice', [
    'student' => $student,
    'order' => $studentpackage,
    'type' => $type,
    'user' => $user,
    'url' => config('app.url'),
])->setOptions([
    'defaultFont' => 'sans-serif',
    'isRemoteEnabled' => true
]);

             Storage::put('invoices/invoices'.strtolower($studentpackage->order_number).'.pdf', $pdf->output());
             $pdf_url=url('public/storage').'/invoices/invoices'.strtolower($studentpackage->order_number).'.pdf';
             $studentpackage->update([
                'invoice_url'=>'/invoices/invoices'.strtolower($studentpackage->order_number).'.pdf'
             ]);
        }
    }
    
    
}

  public function getStatus($id)
    {
        $session = InterviewScheduleDetailTeacher::where('live_stream_order_number',$id)->first();


        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found',
                'active' => false,
                'shared_by' => null
            ], 404);
        }

        return response()->json([
            'success' => true,
            'active' => (bool) $session->is_screen_sharing,
            'shared_by' => $session->screen_sharing_by
        ]);
    }
    
}