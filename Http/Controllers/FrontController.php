<?php

namespace App\Http\Controllers;

use App\AboutUs;
use App\ApiKey;
use App\Admin\BookDemoContent;
use App\AppDownloadRequest;
use App\Board;
use App\BookDemo;
use App\Blog;
use App\City;
use App\ContactUs;
use App\College; 
use App\CompetitiveCommission;
use App\ContactEnquiry;
use App\Coupon;
use App\Course;
use App\TeacherExamTypeDetail;
use App\CourseSemester;
use App\CurrentAffair;
use App\Disclaimer;
use App\EmailTemplate; 
use App\Events\LiveStreamMessage;
use App\Events\MakeAgoraCall;
use App\Events\NewChatMessage;
use App\Events\TeacherLiveClassStatusUpdate;
use App\ExamCategory;
use App\ExamFeature;
use App\Faq;
use App\Country;
use App\Feedback;
use App\FreeOffering;
use App\GeneralSetting;
use App\Grade;
use App\ContactUsAddress; 
use App\GstSetting;
Use App\Introduction;
use App\InstituteFeature;
use App\InstituteFeatureDetail;
use App\JoinTeam;
use App\LiveClassConsultation;
use App\MobileMessageTemplate;
use App\News;
use App\NewsletterSubscriber;
use App\PreviousYearTestPackage;
use App\PreviousYearTestSeries;
use App\PrivacyPolicy;
use App\Question;
use App\RefundAndCancellation;
use App\ReferralMaster;
use App\School;
use App\StudentNote;
use App\Semester;
use App\Slider;
use App\State;
use App\Student;
use App\StudentCart;
use App\Studentpackage;
use App\Studentpackagedetail;
use App\StudentPackageTest;
use App\StudentPackageTestQuestion;
use App\StudentSupportTicket;
use App\StudentSupportTicketMessage;
use App\StudentTeacherOnCallPackage;
use App\StudentTest;
use App\StudentTestDetail;
use App\StudentTestDetailQuestion;
use App\StudentPackageTestQuestionDetail;
use App\QuestionDetail;
use App\StudentTestResult;
use App\Studenttransaction;
use App\StudentWalletHistory;
use App\Subject;
use App\SupportTopic;
use App\TeamCategory;
use App\Teacher;
use App\TeacherOnCallPackage;
use App\LiveClassPackage;
use App\LiveClassSchedule;
use App\InterviewPackage;
use App\InterviewSchedule;
use App\TermsAndCondition;
use App\Test;
use App\TestDetail;
use App\TestPackage;
use App\TestPackageDetail;
use App\TestSeries;
use App\TestSeriesCategory;
use App\Testimonial;
use App\University;
use App\UpcomingExam;
use App\User;
use App\TeacherMobileNumber;
use App\HelpCentre;
use App\HelpCentreInformation;
use App\NoticeBoard;
use App\Http\Resources\StudentSupportTicketMessageResource;
use App\Http\Resources\StudentTeacherOnCallLiveStreamingMessageResource;
use App\Http\Resources\StudentTeacherOnCallLiveStreamingResource;
use App\Http\Resources\StudentTeacherOnCallPackageResource;
use App\Http\Resources\TeacherResource;
use App\StudentTeacherOnCallLiveStreaming;
use App\StudentTeacherOnCallLiveStreamingMessage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Storage;
use App\Classes\AgoraDynamicKey\RtcTokenBuilder;
use App\StudentTestCode;
use App\TeacherLiveCounsellingDetail;
use App\TeacherOnCallReview;
use PDF; 
use Razorpay\Api\Api;
use Session;
use Jenssegers\Agent\Agent;
use Stevebauman\Location\Facades\Location;
use Torann\GeoIP\Facades\GeoIP;
use Socialite;
use App\TeacherInterviewDetail; 
use App\TeacherLiveClassDetail; 
class FrontController extends Controller
{  
    public function index(Request $request)
    {    
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $tests = Test::where('status','active')->get();
        $packages = TestPackage::where('status','active')->get();
        $sliders = Slider::where('status','active')->get();
        $introduction = Introduction::first();
        $free_offering = FreeOffering::first();
        $institute_feature = InstituteFeature::first();
        $institute_feature_details = InstituteFeatureDetail::where('status','active')->get();
        $exam_feature = ExamFeature::first();
        $faqs = Faq::where('status','active')->get();
        $live_class_consultation = LiveClassConsultation::first();
        $testimonials = Testimonial::where('status','active')->get();
        $parent_exam_categories = ExamCategory::whereNull('parent_id')->where('show_as_popular','yes')->where('status','active')->get();
        $popular_exam_categories = ExamCategory::where('show_as_popular','yes')->where('status','active')->get();
        $popular_test_series = TestSeries::where('show_as_popular','yes')->where('status','active')->withCount(['test_series_details'])->get();
        $boards = Board::where('status','active')->get();
        $universities = University::where('status','active')->get();
        $courses = Course::withCount('subjects')->where('status','active')->get();
        $grades = Grade::where('status','active') ->get();
        $premium_course_test_packages = TestPackage::where('exam_type','course_wise')->where('test_type','paid')->where('show_as_featured','yes')->where('status','active')->get();
        $premium_board_test_packages = TestPackage::where('exam_type','board_wise')->where('test_type','paid')->where('show_as_featured','yes')->where('status','active')->get();
        $premium_test_series_packages = TestSeries::where('test_type','paid')->where('show_as_popular','yes')->where('status','active')->get();
        $feedbacks = Feedback::where('status','active')->get();
         $notice_boards = NoticeBoard::latest()->where('status','active')->get();
        $referral_code = $request->r;
        return view('front.index')->with([
            'states' => $states,
            'courses' => $courses,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'boards' => $boards,
            'universities' => $universities,
            'tests' => $tests,
            'packages'=> $packages,
            'sliders' => $sliders,
            'introduction' => $introduction,
            'free_offering' =>$free_offering,
            'institute_feature' => $institute_feature,
            'institute_feature_details' => $institute_feature_details,
            'exam_feature' => $exam_feature,
            'faqs' => $faqs,
            'live_class_consultation' => $live_class_consultation,
            'testimonials' => $testimonials,
            'header_competitive_commissions' => $header_competitive_commissions,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'parent_exam_categories' => $parent_exam_categories,
            'popular_exam_categories' => $popular_exam_categories,
            'popular_test_series' => $popular_test_series,
            'premium_course_test_packages' => $premium_course_test_packages,
            'premium_board_test_packages' => $premium_board_test_packages,
            'premium_test_series_packages' => $premium_test_series_packages,
            'grades' => $grades,
            'footer_blogs' => $footer_blogs,
            'feedbacks' => $feedbacks,
            'referral_code' => $referral_code,
            'notice_boards' => $notice_boards,
        ]);
    }
    public function aboutus()
    {     
        // common start  
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $aboutus=AboutUs::first();
        return view('front.about-us')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'aboutus' => $aboutus
        ]);
    }
    public function contactus()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $contacts = ContactUsAddress::all();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        return view('front.contact-us')->with([
            'states' => $states,
            'contacts' => $contacts,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
        ]);
    }
   public function submitcontactus(Request $request)
    {
         $validator = Validator::make($request->all(), [
            'name'=>'required',
            'email'=>'required|email',
            'contact'=>'required|digits:10',
            'subject'=>'required',
            'message'=>'required'
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try{
            ContactEnquiry::create([
                'name'=>$request->name,
                'email'=>$request->email,
                'contact'=>$request->contact,
                'subject'=>$request->subject,
                'message'=>$request->message
            ]);
           return response()->json([
                            'success' => true,
                            'msgText' => 'Added Successfully!',
                        ]);
        } catch(\Exception $ex) {
             return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
    }
}

    public function forgotpassword(Request $request)
    {
        if (is_numeric($request->input)) {
            $validator = Validator::make($request->all(), [
                'input' => 'required|digits:10',
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'input' => 'required|email',
            ]);
        }
        if($validator->passes()){
            if (is_numeric($request->input)) {
                $student=Student::where('contact',$request->input)->first();
            } else {
                $student=Student::where('email',$request->input)->first();
            }
            if($student){
                $otp=random_int(100000,999999);
                $student->update([
                    'otp'=>$otp
                ]);
                $mobile_number = $student->contact;
                $message="$otp is the OTP (One Time Password) to reset your Password at The Exam Time, Do not share this with anyone. Thanks Admin Web Mingo";
                $dlt_id = '1307169579363968438';
                $request_parameter = array(
                    'authkey'   => '133780AWLy8zZpC690b124aP1',
                    'mobiles'   => $mobile_number,
                    'message'   => urlencode($message),
                    'sender'    => 'WMINGO',
                    'route'     => '4',
                    'country'   => '91',
                    'unicode'   => '1',
                );
                $url = "http://sms.webmingo.in/api/sendhttp.php?";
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
                    return response()->json([
                    'msgCode' => '200',
                    'url' => $url,
                    'msgText' => 'OTP has been sent to your registered mobile number',
                    // 'otp' => $otp,
                ]);
                    // return true;
                } catch (\Exception $e) {
                    dd($e->getMessage());
                }
                // $sms = array(
                //     'reciever'=>$student->contact,
                //     'sms'=>$message);
                // $curl = curl_init();
                // curl_setopt_array($curl, array(
                //     CURLOPT_URL => "http://api.msg91.com/api/sendhttp.php?route=4&sender=EXAMTR&mobiles=".$sms["reciever"]."&authkey=334224AmKnuIUJXIg5efc109fP1&message=".urlencode($sms["sms"])."&country=91",
                //     CURLOPT_RETURNTRANSFER => true,
                //     CURLOPT_ENCODING => "",
                //     CURLOPT_MAXREDIRS => 10,
                //     CURLOPT_TIMEOUT => 30,
                //     CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                //     CURLOPT_CUSTOMREQUEST => "GET",
                //     CURLOPT_SSL_VERIFYHOST => 0,
                //     CURLOPT_SSL_VERIFYPEER => 0,
                // ));
                // $response = curl_exec($curl);
                // $err = curl_error($curl);
                // curl_close($curl);
                // return response()->json([
                //     'msgCode' => '200',
                //     'msgText' => 'OTP has been sent to your registered mobile number',
                //     'otp' => $otp,
                // ]);
            } else {
                return response()->json([
                    'msgCode' => '401',
                    'errors' => [
                        'input'=>[
                            '0'=>'No Student Found',
                        ]
                    ]
                ]);
            }
        } else{
            return response()->json([
                'msgCode'=>'401',
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function resetpassword(Request $request)
    {
        if (is_numeric($request->input)) {
            $validator = Validator::make($request->all(), [
                'otp'=>'required',
                'password'=>'required|min:8|max:20|confirmed',
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'otp'=>'required',
                'password'=>'required|min:8|max:20|confirmed',
            ]);
        }
        if($validator->passes()){
            if (is_numeric($request->input)) {
                $student=Student::where('contact',$request->input)->first();
            } else {
                $student=Student::where('email',$request->input)->first();
            }
            if($student){
                if($request->otp == $student->otp){
                    $student->update([
                        'password'=>Hash::make($request->password)
                    ]);
                    return response()->json([
                        'msgCode' => '200',
                        'msgText' => 'Password Reset Successfull'
                    ]);
                } else {
                    return response()->json([
                        'msgCode' => '401',
                        'errors' => [
                            'otp'=>[
                                '0'=>'Enter Correct Otp',
                            ]
                        ]
                    ]);
                }
            } else {
                return response()->json([
                    'msgCode' => '401',
                    'errors' => [
                        'otp'=>[
                            '0'=>'Unable to Reset Password, Try Later',
                        ]
                    ]
                ]);
            }
        } else{
            return response()->json([
                'msgCode'=>'401',
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function resendotp(Request $request)
    {
        if (is_numeric($request->input)) {
            $student=Student::where('contact',$request->input)->first();
        } else {
            $student=Student::where('email',$request->input)->first();
        }
        if($student){
            $otp=random_int(100000,999999);
            $student->update([
                'otp'=>$otp
            ]);
            // $message="Use OTP ".$otp." to Reset password";
            // $sms = array(
            //     'reciever'=>$student->contact,
            //     'sms'=>$message);
            // $curl = curl_init();
            // curl_setopt_array($curl, array(
            //     CURLOPT_URL => "http://api.msg91.com/api/sendhttp.php?route=4&sender=EXAMTR&mobiles=".$sms["reciever"]."&authkey=334224AmKnuIUJXIg5efc109fP1&message=".urlencode($sms["sms"])."&country=91",
            //     CURLOPT_RETURNTRANSFER => true,
            //     CURLOPT_ENCODING => "",
            //     CURLOPT_MAXREDIRS => 10,
            //     CURLOPT_TIMEOUT => 30,
            //     CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            //     CURLOPT_CUSTOMREQUEST => "GET",
            //     CURLOPT_SSL_VERIFYHOST => 0,
            //     CURLOPT_SSL_VERIFYPEER => 0,
            // ));
            // $response = curl_exec($curl);
            // $err = curl_error($curl);
            // curl_close($curl);
            $mobile_number = $student->contact;
                $message="$otp is the OTP (One Time Password) to reset your Password at The Exam Time, Do not share this with anyone. Thanks Admin Web Mingo";
                $dlt_id = '1307169579363968438';
                $request_parameter = array(
                    'authkey'   => '133780AWLy8zZpC690b124aP1',
                    'mobiles'   => $mobile_number,
                    'message'   => urlencode($message),
                    'sender'    => 'WMINGO',
                    'route'     => '4',
                    'country'   => '91',
                    'unicode'   => '1',
                );
                $url = "http://sms.webmingo.in/api/sendhttp.php?";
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
                    return response()->json([
                'msgCode' => '200',
                'msgText' => 'OTP has been resent to your registered mobile number',
            ]);
                    // return true;
                } catch (\Exception $e) {
                    dd($e->getMessage());
                }
            
        } else {
            return response()->json([
                'msgCode' => '401',
                'msgText' => 'Unable to Resend OTP, Try later',
            ]);
        }
    }

    public function logout()
    {
        $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student->update([
                'session_identifier'=>NULL,
                ]);
        Auth::logout();
        return redirect(route('/'))->with('success','Logged Out');
    }

    public function login(Request $request)
    {
        if (is_numeric($request->input)) {
            $validator = Validator::make($request->all(), [
                'input' => 'required|digits:10',
                'password'=>'required'
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'input' => 'required|email',
                'password'=>'required'
            ]);
        }
        if($validator->passes()){
            try {
                if (is_numeric($request->input)) {
                    $student = Student::where('contact',$request->input)->first();
                    if(isset($student)){
                        if($student->status == "block"){
                         return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'input' => [
                                    'Your Account is Blocked'
                                ]
                            ]
                        ]);   
                        }
                    }
                    if (Auth::guard('student')->attempt(['contact' => $request->input, 'password' => $request->password])) {
                        $session = Str::random(40);
                        // $currentUserInfo = Location::get($request->ip());
                        // $agent = new \Jenssegers\Agent\Agent;
                        $devicetype = "";
                        // if(Agent::isMobile()){
                        //     $devicetype= "Mobile";
                        // }
                        // if(Agent::isDesktop()){
                        //     $devicetype= "Desktop";
                        // }
                        // if(Agent::isTablet()){
                        //     $devicetype= "Tablet";
                        // }
                        // if(Agent::isPhone()){
                        //     $devicetype= "Phone";
                        // }
                        $currentUserInfo = GeoIP::getLocation($request->ip());
                        Student::where('id',Auth::guard('student')->user()->id)->update([
                            'session_identifier' => $session,
                            'device_type'=>Agent::platform(),
                            'device_name'=>Agent::device(),
                            'location'=>$currentUserInfo->country.",".$currentUserInfo->state_name.",".$currentUserInfo->city,
                            'ip'=>$request->ip(),
                            'loggedin_at'=>date('Y-m-d H:i:s'),
                            ]);
                        Session::put('session_identifier', $session);
                        $student_carts = $request->session()->get('cart');
                        if(empty($student_carts)) {

                        } else {
                            foreach($student_carts as $student_cart) {
                                StudentCart::create([
                                    'student_id' => Auth::guard('student')->user()->id,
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
                        }
                        $request->session()->forget('cart');
                        return response()->json([
                            'success' => true,
                            'msgText' => 'Log-in Successfull',
                        ]);
                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'input' => [
                                    'Enter Correct Credential'
                                ]
                            ]
                        ]);
                    }
                } else {
                    $student = Student::where('email',$request->input)->first();
                    if(isset($student)){
                        if($student->status == "block"){
                         return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'input' => [
                                    'Your Account is Blocked'
                                ]
                            ]
                        ]);   
                        }
                    }
                    if (Auth::guard('student')->attempt(['email' => $request->input, 'password' => $request->password])) {
                        $session = Str::random(40);
                        $devicetype = "";
                        
                        // if(Agent::isMobile()){
                        //     $devicetype= "Mobile";
                        // }
                        // if(Agent::isDesktop()){
                        //     $devicetype= "Desktop";
                        // }
                        // if(Agent::isTablet()){
                        //     $devicetype= "Tablet";
                        // }
                        // if(Agent::isPhone()){
                        //     $devicetype= "Phone";
                        // }
                        $agent = new Agent();
                        $currentUserInfo = GeoIP::getLocation($request->ip());
                        Student::where('id',Auth::guard('student')->user()->id)->update([
                            'session_identifier' => $session,
                            'device_type'=> $agent->platform(),
                            'device_name'=> $agent->device(),
                            'location'=>$currentUserInfo->country.",".$currentUserInfo->state_name.",".$currentUserInfo->city,
                            'ip'=>$request->ip(),
                            'loggedin_at'=>date('Y-m-d H:i:s'),
                            ]);
                            Session::put('session_identifier', $session);
                        $student_carts = $request->session()->get('cart');
                        if(empty($student_carts)) {

                        } else {
                            foreach($student_carts as $student_cart) {
                                StudentCart::create([
                                    'student_id' => Auth::guard('student')->user()->id,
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
                        }
                        $request->session()->forget('cart');
                        return response()->json([
                            'success' => true,
                            'msgText' => 'Log-in Successfull',
                        ]);
                    } else {
                        return response()->json([
                            'success' => false,
                            'code' => 422,
                            'errors' => [
                                'input' => [
                                    'Enter Correct Credential'
                                ]
                            ]
                        ]);
                    }
                }
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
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

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|min:5|max:255',
            'email' => 'required|email|unique:students',
            'contact' => 'required|digits:10|unique:students',
            'password' => 'required|min:8|max:20',
            'state'=>'required',
            'city'=>'required',
            'referral_code' => 'nullable',
            'termsandcondition'=>'required',
        ]);
        if ($validator->passes()) {
            DB::beginTransaction();
            try {
                while(true) {
                    $registration_number='SRN-'.random_int(1000000, 9999999);
                    if (!Student::where('registration_number',$registration_number)->exists()) {
                        break;
                    }
                }
                $get_name = mb_substr(str_replace(' ', '', $request->name), 0, 5);
                $get_contact = mb_substr($request->contact,-5);
                $studentData=array(
                    'name' => $request->name,
                    'contact' => $request->contact,
                    'email' => $request->email,
                    'dob' => Null,
                    'gender' => Null,
                    'address' => Null,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'password' => Hash::make($request->password),
                    'registration_number' => $registration_number,
                    'referral_code' => $get_name.$get_contact,
                    'wallet_amount' => 0,
                    'status' => 'active',
                );
                $student = Student::create($studentData);
                $referred_by = Student::where('referral_code',$request->referral_code)->first();
                if(isset($referred_by)) {
                    $referral_master = ReferralMaster::where('status','active')->firstOrFail();
                    $student->update([
                        'referred_by' => $referred_by->referral_code ?? Null,
                        'sender_amount' => $referral_master->sender_amount,
                        'sender_first_order_required' => $referral_master->sender_first_order_required,
                        'receiver_amount' => $referral_master->receiver_amount,
                        'receiver_first_order_required' => $referral_master->receiver_first_order_required,
                    ]);
                    if($referral_master->sender_first_order_required == 'no') {
                        while(true) {
                            $transaction_number='ONL-'.random_int(100000, 999999);
                            if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                break;
                            }
                        }
                        StudentWalletHistory::create([
                            'student_id' => $referred_by->id,
                            'amount' => $referral_master->sender_amount,
                            'wallet_amount_before_transaction' => $referred_by->wallet_amount,
                            'wallet_amount_after_transaction' => $referred_by->wallet_amount + $referral_master->sender_amount,
                            'transaction_number' => $transaction_number,
                            'remark' => 'Referral Amount Credit to wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);
                        $referred_by->update([
                            'wallet_amount' => $referred_by->wallet_amount + $referral_master->sender_amount,
                        ]);
                        $student->update([
                            'sender_amount_status' => 'success',
                        ]);
                    }
                    if($referral_master->receiver_first_order_required == 'no') {
                        while(true) {
                            $transaction_number='ONL-'.random_int(100000, 999999);
                            if (!StudentWalletHistory::where('transaction_number',$transaction_number)->exists()) {
                                break;
                            }
                        }
                        StudentWalletHistory::create([
                            'student_id' => $student->id,
                            'amount' => $referral_master->receiver_amount,
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' => $student->wallet_amount + $referral_master->sender_amount,
                            'transaction_number' => $transaction_number,
                            'remark' => 'Referral Amount Credit to wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        ]);
                        $student->update([
                            'wallet_amount' => $student->wallet_amount + $referral_master->sender_amount,
                            'receiver_amount_status' => 'success',
                        ]);
                    }
                }
                $mobile_message_template = MobileMessageTemplate::where('id',1)->where('status','active')->first();
                if($mobile_message_template) {

                }
                $email_template = EmailTemplate::where('id',1)->where('status','active')->first();
                if($email_template) {

                }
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
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function fetchcitybystate($id)
    {
        try{
            $state=State::findOrFail($id);
            $cities=City::where('state_id',$state->id)->get();
            return response()->json([
                "msgCode" => "200",
                "html" => view('front.ajax.city-options')->with('cities',$cities)->render(),
            ]);
        }
        catch(\Illuminate\Database\Eloquent\ModelNotFoundException $ex){
            return response()->json([
                'msgCode' => '400',
                'msgText' => 'Data Not found by id#' . $id,
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'msgCode' => '400',
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function dashboard()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $notice_boards = NoticeBoard::latest()->where('status','active')->get();
        return view('front.student-dashboard')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'notice_boards' => $notice_boards,
        ]);
    }

    public function uploadProfileImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image',
        ]);
        if ($validator->passes()) {
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student->update([
                    'image' => $request->image->store('student/'.$student->registration_number.'/profile'),
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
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

    public function profile()
    {
        try {
            
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            
            $states = State::where('country_id','101')->get();
            
            $cities = City::where('state_id',$student->state_id)->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            return view('front.student-profile')->with([
                'states'=>$states,
                'cities'=>$cities,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function updateprofile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            "email"=>["required",Rule::unique('students','email')->ignore(Auth::user()->id),"email"],
            "contact"=>["required",Rule::unique('students','contact')->ignore(Auth::user()->id),"digits:10"],
            'gender' => 'required',
            'date_of_birth' => 'required',
            'address'=>'required',
            'state'=>'required',
            'city'=>'required',
        ]);
        if ($validator->passes()) {
            try {
                $student=Student::findOrFail(Auth::guard('student')->user()->id);
                $student->update([
                    'name'=>$request->name,
                    'email'=>$request->email,
                    'contact'=>$request->contact,
                    'gender'=>$request->gender,
                    'dob'=>$request->date_of_birth,
                    'address'=>$request->address,
                    'state_id'=>$request->state,
                    'city_id'=>$request->city,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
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

    public function changepassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'oldpassword' => 'required',
            'password' => 'required|min:8|max:20|confirmed',
        ]);
        if ($validator->passes()) {
            try {
                $student=Student::findOrFail(Auth::guard('student')->user()->id);
                if(Hash::check($request->oldpassword, Auth::user()->password)) {
                    $student->update([
                        'password'=>Hash::make($request->password),
                    ]);
                    return response()->json([
                        'success' => true,
                        'msgText' => 'Update Successfull',
                    ]);
                } else {
                    return response()->json([
                        'success'=>false,
                        'code' => 422,
                        'errors' => [
                            'oldpassword'=>[
                                'Old Password did not match',
                            ]
                        ]
                    ]);
                }
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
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

    public function purchasepackage(Request $request,$id)
    {
        DB::beginTransaction();
        try{
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            $package=Testpackage::findOrFail($id);
            $transaction_number=Str::uuid();
            $studentpackage=Studentpackage::create([
                'student_id'=>$student->id,
                'testpackage_id'=>$package->id,
                'price'=>$package->price,
                'discount'=>$package->discount,
                'priceafterdiscount'=>$package->priceafterdiscount,
                'transaction_number'=>$transaction_number,
                'validity'=>$package->validity,
                'startdate'=>now(),
                'expirydate'=>now()->addDays($package->validity)
            ]);
            $testpackagedetailData=array();
            $dateTime=date('Y-m-d H:i:s');
            if(isset($package->testpackagedetails) && count($package->testpackagedetails)) {
                foreach($package->testpackagedetails as $testpackagedetail) {
                    $testpackagedetailData[]=array(
                        'studentpackage_id'=>$studentpackage->id,
                        'test_id'=>$testpackagedetail->test_id,
                        'created_at'=>$dateTime,
                        'updated_at'=>$dateTime,
                    );
                }
            }
            Studentpackagedetail::insert($testpackagedetailData);
            Studenttransaction::create([
                'student_id'=>$student->id,
                'amount'=>$package->priceafterdiscount,
                'purpose'=>'Purchase Package -'.$package->name,
                'type'=>'Debit',
                'transaction_number'=>$transaction_number,
                'status'=>'pending'
            ]);
            DB::commit();
            return redirect(route('thank-you-purchase',$studentpackage->transaction_number));
        } catch(\Exception $ex) {
            DB::rollback();
            return redirect()->back()->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function thankyoupurchase($id)
    {
        try{
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            $studentpackage=Studentpackage::where('student_id',$student->id)->where('transaction_number',$id)->firstOrFail();
            return view('front.thank-you-package')->with('studentpackage',$studentpackage);
        } catch (\Exception $ex) {
            return redirect()->back()->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function studenttest()
    {
        try {
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            $studentpackages=Studentpackage::where('student_id',$student->id)->where('order_status','active')->pluck('id')->toArray();
            // $studentpackagedetails=Studentpackagedetail::whereIn('studentpackage_id',$studentpackages)->pluck('id')->toArray();
            $student_package_tests = StudentPackageTest::whereIn('studentpackage_id',$studentpackages)->paginate(9);
            return view('front.student-tests')->with([
                'student_package_tests' => $student_package_tests
            ]);
        } catch (\Exception $ex) {

        }
    }
    
    public function blogs()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $blogs=Blog::where('status','active')->get();
        return view('front.blogs')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'blogs'=>$blogs,
        ]);
    }
    
    public function addMoreTeacherRowsTeacherinterview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'boards' => 'required_if:exam_type,board_wise',
            'universities' => 'required_if:exam_type,course_wise',
            'competitive_commission' => 'required_if:exam_type,category_wise',
        ]);
        if($validator->passes()) {
            try {
                $exam_type = $request->exam_type;
                $boards = Null;
                $universities = Null;
                $exam_categories = Null;
                
                if($exam_type == 'board_wise') {
                    $board_ids = explode(',',$request->boards);
                    $boards = Board::whereNotIn('id',$board_ids)->get();
                } elseif ($exam_type == 'course_wise') {
                    $university_ids = explode(',',$request->universities);
                    $universities = University::whereNotIn('id',$university_ids)->get();
                } elseif ($exam_type == 'category_wise') {
                    $exam_category_ids = explode(',',$request->competitive_commission);
                    $exam_categories = \App\CompetitiveCommission::whereNotIn('id',$exam_category_ids)->get();
                }
                return response()->json([
                    "success" => true,
                    "html" => view('admin.teacher.ajax.add-more-teacher-rows-teacher-interview')->with([
                        'exam_type' => $exam_type,
                        'boards' => $boards,
                        'universities' => $universities,
                        'exam_categories' => $exam_categories,
                    ])->render(),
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
     public function addMoreTeacherRowsTeacherliveclass(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'boards' => 'required_if:exam_type,board_wise',
            'universities' => 'required_if:exam_type,course_wise',
            'exam_categories' => 'required_if:exam_type,category_wise',
        ]);
        if($validator->passes()) {
            try {
                $exam_type = $request->exam_type;
                $boards = Null;
                $universities = Null;
                $exam_categories = Null;
                
                if($exam_type == 'board_wise') {
                    $board_ids = explode(',',$request->boards);
                    $boards = Board::whereNotIn('id',$board_ids)->get();
                } elseif ($exam_type == 'course_wise') {
                    $university_ids = explode(',',$request->universities);
                    $universities = University::whereNotIn('id',$university_ids)->get();
                } elseif ($exam_type == 'category_wise') {
                    $exam_category_ids = explode(',',$request->exam_categories);
                    $exam_categories = ExamCategory::whereNotIn('id',$exam_category_ids)->whereNull('parent_id')->get();
                }
                return response()->json([
                    "success" => true,
                    "html" => view('admin.teacher.ajax.add-more-teacher-rows-teacher-live-class')->with([
                        'exam_type' => $exam_type,
                        'boards' => $boards,
                        'universities' => $universities,
                        'exam_categories' => $exam_categories,
                    ])->render(),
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
 public function addTeacherLiveClasDetail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'teacher' => 'required',
            'boards' => 'nullable',
            'class_subjects' => 'nullable',
            'universities' => 'nullable',
            'courses' => 'nullable',
            'semester_subjects' => 'nullable',
            'exam_categories' => 'nullable',
            'exam_subcategories' => 'nullable',
            // 'remuneration_type_for_live_class' => 'required',
            // 'remuneration_amount_for_live_class' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $board_details = json_decode($request->board_details);
                $university_details = json_decode($request->university_details);
                $exam_category_details = json_decode($request->exam_category_details);
                $teacher = Teacher::findOrFail($request->teacher);
                $teacher->update([
                    // 'remuneration_type_for_live_class' => $request->remuneration_type_for_live_class,
                    // 'remuneration_amount_for_live_class' => $request->remuneration_amount_for_live_class,
                    'board_details_teacher_live_class' => $board_details,
                    'university_details_teacher_live_class' => $university_details,
                    //  'exam_category_id' => $request->exam_categories,
                    'exam_category_details_teacher_live_class' => $exam_category_details,
                ]);
                TeacherLiveClassDetail::where('teacher_id',$teacher->id)->delete();
                foreach($board_details as $board_detail) {
                    foreach($board_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($subject) {
                            $boardData = array(
                                'teacher_id' => $teacher->id,
                                'board_id' => $board_detail->board_id,
                                'grade_id' => $subject->grade_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherLiveClassDetail::create($boardData);
                        }
                    }
                }
                foreach($university_details as $university_detail) {
                    foreach($university_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($university_detail->course_id && $subject) {
                            $universityData = array(
                                'teacher_id' => $teacher->id,
                                'university_id' => $university_detail->university_id,
                                'course_id' => $university_detail->course_id,
                                'semester_id' => $subject->semester_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherLiveClassDetail::create($universityData);
                        }
                    }
                }
                foreach($exam_category_details as $exam_category_detail) {
                    foreach($exam_category_detail->exam_subcategory_ids as $exam_subcategory_id) {
                        $exam_category = ExamCategory::where('id',$exam_subcategory_id)->first();
                        if($exam_category) {
                            $ExamCategoryData = array(
                                'teacher_id' => $teacher->id,
                                'parent_exam_category_id' => $exam_category_detail->exam_category_id,
                                'exam_category_id' => $exam_category->id,
                            );
                            TeacherLiveClassDetail::create($ExamCategoryData);
                        }
                    }
                }
                DB::commit();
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
    public function addTeacherInterviewDetail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'teacher' => 'required',
            'boards' => 'nullable',
            'class_subjects' => 'nullable',
            'universities' => 'nullable',
            'courses' => 'nullable',
            'semester_subjects' => 'nullable',
            'exam_categories' => 'nullable',
            'exam_subcategories' => 'nullable',
            'remuneration_type_for_interview' => 'required',
            'remuneration_amount_for_interview' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $board_details = json_decode($request->board_details);
                $university_details = json_decode($request->university_details);
                $competitive_commission_details = json_decode($request->competitive_commission_details);
                $teacher = Teacher::findOrFail($request->teacher);
                $teacher->update([
                    'remuneration_type_for_interview' => $request->remuneration_type_for_interview,
                    'remuneration_amount_for_interview' => $request->remuneration_amount_for_interview,
                    'board_details_teacher_interview' => $board_details,
                    'university_details_teacher_interview' => $university_details,
                    //  'exam_category_id' => $request->exam_categories,
                    'exam_category_details_teacher_interview' => $competitive_commission_details,
                ]);
                TeacherInterviewDetail::where('teacher_id',$teacher->id)->delete();
                foreach($board_details as $board_detail) {
                    foreach($board_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($subject) {
                            $boardData = array(
                                'teacher_id' => $teacher->id,
                                'board_id' => $board_detail->board_id,
                                'grade_id' => $subject->grade_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherInterviewDetail::create($boardData);
                        }
                    }
                }
                foreach($university_details as $university_detail) {
                    foreach($university_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($university_detail->course_id && $subject) {
                            $universityData = array(
                                'teacher_id' => $teacher->id,
                                'university_id' => $university_detail->university_id,
                                'course_id' => $university_detail->course_id,
                                'semester_id' => $subject->semester_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherInterviewDetail::create($universityData);
                        }
                    }
                }
                foreach($competitive_commission_details as $competitive_commission_detail) {
                    // foreach($exam_category_detail->exam_subcategory_ids as $exam_subcategory_id) {
                    //     $exam_category = ExamCategory::where('id',$exam_subcategory_id)->first();
                        if($competitive_commission_detail) {
                            $ExamCategoryData = array(
                                'teacher_id' => $teacher->id,
                                // 'parent_exam_category_id' => $exam_category_detail->exam_category_id,
                                // 'exam_category_id' => $exam_category->id,
                                'competitive_commission_id' => $competitive_commission_detail->competitive_commission_id,
                            );
                            TeacherInterviewDetail::create($ExamCategoryData);
                        }
                    // }
                }
                DB::commit();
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
    public function blogdetail($slug)
    {
        try{
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $blog=Blog::where('slug',$slug)->where('status','active')->firstOrFail();
            return view('front.blog-detail')->with([
                'states'=>$states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'blog'=>$blog,
            ]);
        } catch(\Exception $ex) {

        }
    }

    public function faqs()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $faqs=Faq::where('status','active')->get();
        return view('front.faqs')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'faqs'=>$faqs,
        ]);
    }

    public function termsandcondition()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        
        $footer_blogs = Blog::where('status','active')->get();
        
        // common end
        $content=TermsAndCondition::first();
        return view('front.terms-and-conditions')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'content'=>$content
        ]);
    }

    public function refundandcancellation()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $content=RefundAndCancellation::first();
        return view('front.refund-and-cancellation')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'content'=>$content
        ]);
    }

    public function privacypolicy()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
       
        $content=PrivacyPolicy::first();
         
        return view('front.privacy-policy')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'content'=>$content
        ]);
    }

    public function disclaimer()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $content=Disclaimer::first();
        return view('front.disclaimer')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'content'=>$content
        ]);
    }

    public function studentmembership()
    {
        try{
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            $studentpackages=Studentpackage::where('student_id',$student->id)->get();
            // $activestudentpackages=Studentpackage::where('student_id',$student->id)->where('packagestatus','active')->get();
            // $studenttransactions=Studenttransaction::where('student_id',$student->id)->get();
            return view('front.student-membership')->with([
                'states'=>$states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'studentpackages'=>$studentpackages,
                // 'activestudentpackages'=>$activestudentpackages,
                // 'studenttransactions'=>$studenttransactions,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentmembershiprenew($id)
    {
        try{
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            $studentpackage=Studentpackage::where('student_id',$student->id)->where('id',$id)->firstOrFail();
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.student-membership-renew')->with([
                    'studentpackage'=>$studentpackage
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function studentmembershiprenewsubmit(Request $request,$id)
    {
        DB::beginTransaction();
        try{
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            $studentpackage=Studentpackage::where('student_id',$student->id)->where('id',$id)->firstOrFail();
            $testpackage=Testpackage::findOrFail($studentpackage->testpackage_id);
            $transaction_number=Str::uuid();
            Studentpackage::create([
                'student_id'=>$student->id,
                'testpackage_id'=>$testpackage->id,
                'price'=>$testpackage->price,
                'discount'=>$testpackage->discount,
                'priceafterdiscount'=>$testpackage->priceafterdiscount,
                'transaction_number'=>$transaction_number,
                'validity'=>$testpackage->validity,
                'startdate'=>Carbon::parse($studentpackage->expirydate)->addDays(1),
                'expirydate'=>Carbon::parse($studentpackage->expirydate)->addDays($testpackage->validity+1),
                'packagestatus'=>'active',
                'status'=>'approved'
            ]);
            $testpackagedetailData=array();
            $dateTime=date('Y-m-d H:i:s');
            if(isset($testpackage->testpackagedetails) && count($testpackage->testpackagedetails)) {
                foreach($testpackage->testpackagedetails as $testpackagedetail) {
                    $testpackagedetailData[]=array(
                        'studentpackage_id'=>$studentpackage->id,
                        'test_id'=>$testpackagedetail->test_id,
                        'created_at'=>$dateTime,
                        'updated_at'=>$dateTime,
                    );
                }
            }
            Studentpackagedetail::insert($testpackagedetailData);
            Studenttransaction::create([
                'student_id'=>$student->id,
                'amount'=>$testpackage->priceafterdiscount,
                'purpose'=>'Renew Package -'.$testpackage->name,
                'type'=>'Debit',
                'transaction_number'=>$transaction_number,
                'status'=>'Success'
            ]);
            $studentpackage->update([
                'packagestatus'=>'renewed',
            ]);
            DB::commit();
            return response()->json([
                "success" => true,
            ]);
        }
        catch(\Exception $ex){
            DB::rollback();
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function generateresult($id)
    {
        DB::beginTransaction();
        try {
            $student=Student::findOrFail(Auth::guard('student')->user()->id);
            $studenttest=Studenttest::where('id',$id)->where('student_id',$student->id)->firstOrFail();
            if (is_null($studenttest->resultdatetime)) {
                $data=array(
                    'studenttest_id'=>$studenttest->id,
                    'totalquestions'=>$studenttest->totalquestions,
                    'totalmarks'=>$studenttest->totalmarks,
                    'totalattempted'=>Studenttestdetail::where('studenttest_id',$studenttest->id)->Attempted()->count(),
                    'totalnotattempted'=>Studenttestdetail::where('studenttest_id',$studenttest->id)->Notattempted()->count(),
                );
                $totalcorrect=0;
                $totalincorrect=0;
                if (isset($studenttest->studenttestdetails) && count($studenttest->studenttestdetails)>0) {
                    foreach($studenttest->studenttestdetails as $studenttestdetail) {
                        if($studenttestdetail->questiontype=='singlequestion') {
                            if($studenttestdetail->correctanswer==$studenttestdetail->answergiven) {
                                $totalcorrect += 1;
                            } else {
                                $totalincorrect += 1;
                            }
                        } elseif($studenttestdetail->questiontype=='multiplequestion') {
                            if($studenttestdetail->correctanswer==$studenttestdetail->answergiven) {
                                $totalcorrect += 1;
                            } else {
                                $totalincorrect += 1;
                            }
                        } elseif($studenttestdetail->questiontype=='digitnumeric') {
                            $correctanswer=explode('|',$studenttestdetail->correctanswer);
                            if(count($correctanswer)>1) {
                                if($correctanswer[0]<=$studenttestdetail->answergiven && $correctanswer[1]>=$studenttestdetail->answergiven) {
                                    $totalcorrect += 1;
                                } else {
                                    $totalincorrect += 1;
                                }
                            } else {
                                if($studenttestdetail->correctanswer==$studenttestdetail->answergiven) {
                                    $totalcorrect += 1;
                                } else {
                                    $totalincorrect += 1;
                                }
                            }
                        } elseif($studenttestdetail->questiontype=='truefalse') {
                            if($studenttestdetail->correctanswer==$studenttestdetail->answergiven) {
                                $totalcorrect += 1;
                            } else {
                                $totalincorrect += 1;
                            }
                        } elseif($studenttestdetail->questiontype=='passage') {

                        }
                    }
                }
                if($studenttest->scoringtype=='normal'){
                    $data['totalmarksobtained']=$totalcorrect*$studenttest->positivemark;
                    $data['totalmarksdeducted']=$totalincorrect*$studenttest->negativemark;
                } else {
                    $data['totalmarksobtained']=$totalcorrect*$studenttest->partialpositivemark;
                    $data['totalmarksdeducted']=$totalincorrect*$studenttest->partialnegativemark;
                }
                $data['totalcorrect']=$totalcorrect;
                $data['totalincorrect']=$totalincorrect;
                // Calculate result for single answer question End
                // Studenttestresult::create($data);
                dd($data);
                $resultstatus='generated';
            }
        } catch(\Exception $ex) {
            DB::rollback();
            dd($ex->getMessage());
        }
    }

    public function submitapplinkrequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact_number' => 'required|digits:10',
        ]);
        if ($validator->passes()) {
            try {
                AppDownloadRequest::create([
                    'contact' => $request->contact_number,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function submitnewslettersubscriberequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);
        if ($validator->passes()) {
            try {
                NewsletterSubscriber::create([
                    'email' => $request->email,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function submitaddfeedbackform(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'content' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                Feedback::create([
                    'student_id' => $student->id,
                    'name' => $student->name,
                    'type' => $request->type,
                    'content' => $request->content,
                ]);
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    public function examcategories()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        return view('front.exam-category')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'exam_categories' => $exam_categories,
        ]);
    }

    public function fetchexamcategorysidepanelsubcategories($id)
    {
        try {
            $exam_category = ExamCategory::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.exam-category-side-panel-subcategories')->with([
                    'exam_category' => $exam_category,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function examcategory($slug,$parent_slug=Null)
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
       
        $exam_category = ExamCategory::where('slug',$slug)->where('status','active')->firstOrFail();
       
        $parent_exam_categories = ExamCategory::where('competitive_commission_id',$exam_category->competitive_commission->id)->where('status','active')->whereNull('parent_id')->get();
         
        $selected_parent_exam_category = ExamCategory::where('slug',$parent_slug)->where('status','active')->first();


        $feedbacks = Feedback::where('status','active')->get();
         
        return view('front.exam-subcategory')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'selected_parent_exam_category' => $selected_parent_exam_category,
            'exam_category' => $exam_category,
            'parent_exam_categories' => $parent_exam_categories,
            'feedbacks' => $feedbacks,
        ]);
    }

    public function fetchFrontTestSeriesByExamCategory(Request $request)
    {
        try{
            $exam_category_ids = array_filter(explode(',',$request->exam_category_ids));
            $exam_categories = ExamCategory::whereIn('id',$exam_category_ids)->where('status','active')->get();
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.test-series-list')->with([
                    'exam_categories' => $exam_categories,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function examcategorydetail($slug)
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $exam_category = ExamCategory::where('slug',$slug)->where('status','active')->firstOrFail();
        return view('front.exam-category-detail')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
        ]);
    }

    public function testseries()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        return view('front.test-series')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
        ]);
    }

    public function testseriesdetail($exam_category_slug,$test_series_category_slug)
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $upcoming_exams = UpcomingExam::where('status','active')->get();
        $national_upcoming_exams = UpcomingExam::where('examination_level','national_level')->where('status','active')->get();
        $state_upcoming_exams = UpcomingExam::where('examination_level','state_level')->where('status','active')->get();
        $popular_exam_categories = ExamCategory::where('popularexam','yes')->where('status','active')->whereNull('parent_id')->get();
        $popular_test_series = TestSeries::where('show_as_popular','yes')->where('status','active')->withCount(['test_series_details','free_tests'])->get();
        $exam_category = ExamCategory::where('slug',$exam_category_slug)->where('status','active')->firstOrFail();
        $free_test_in_exam_categories = Test::where('exam_type','category_wise')
        ->where('exam_category_id',$exam_category->id)
        ->where('testmode','free')
        ->where('status','active')
        ->where('disabled','no')
        ->get();
        $test_series_category = TestSeriesCategory::where('slug',$test_series_category_slug)->where('status','active')->firstOrFail();
        $premium_test_series = TestSeries::where('exam_category_id',$exam_category->id)
        ->where('test_series_category_id',$test_series_category->id)
        ->where('test_type','paid')
        ->where('status','active')
        ->where('disabled','no')
        ->get();
        $prev_year_test_series = PreviousYearTestSeries::where('exam_category_id',$exam_category->id)
        ->where('test_series_category_id',$test_series_category->id)
        ->where('status','active')
        ->where('disabled','no')
        ->get();
        $prev_year_tests = Test::where('exam_category_id',$exam_category->id)
        ->where('exam_type','category_wise')
        ->where('paper_type','previous_year')
        ->where('status','active')
        ->where('disabled','no')
        ->get();
        return view('front.test-series-detail')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'upcoming_exams' => $upcoming_exams,
            'national_upcoming_exams' => $national_upcoming_exams,
            'state_upcoming_exams' => $state_upcoming_exams,
            'popular_exam_categories' => $popular_exam_categories,
            'popular_test_series' => $popular_test_series,
            'exam_category' => $exam_category,
            'free_test_in_exam_categories' => $free_test_in_exam_categories,
            'test_series_category' => $test_series_category,
            'premium_test_series' => $premium_test_series,
            'prev_year_test_series' => $prev_year_test_series,
            'prev_year_tests' => $prev_year_tests,
        ]);
    }

    public function fetchTestSeriesDetailSidePanel($exam_category_id,$test_series_category_id,$test_series_id)
    {
        try {
            $exam_category = ExamCategory::findOrFail($exam_category_id);
            $test_series_category = TestSeriesCategory::findOrFail($test_series_category_id);
            $test_series = TestSeries::findOrFail($test_series_id);
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.test-series-detail-side-panel')->with([
                    'exam_category' => $exam_category,
                    'test_series_category' => $test_series_category,
                    'test_series' => $test_series,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function news()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $news = News::where('status','active')->paginate(10);
        return view('front.news')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'news' => $news
        ]);
    }

    public function newsdetail($slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $news_detail = News::where('slug',$slug)->where('status','active')->firstOrFail();
            $related_news = News::where('id','!=',$news_detail->id)->where('status','active')->orderBy('id','DESC')->limit(2)->get();
            $upcoming_exams = UpcomingExam::where('status','active')->orderBy('id','DESC')->limit(2)->get();
            $exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->orderBy('id','DESC')->limit(2)->get();
            return view('front.news-detail')->with([
                'states'=>$states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'news_detail' => $news_detail,
                'related_news' => $related_news,
                'upcoming_exams' => $upcoming_exams,
                'exam_categories' => $exam_categories,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function currentaffairs() 
    { 
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $current_affairs = CurrentAffair::where('status','active')->paginate(10);
        return view('front.current-affairs')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'current_affairs' => $current_affairs,
        ]);
    }
    public function filtercuurentaffair(Request $request){
         $inputDate = $request->input('date');
        $inputMonth = $request->input('month');
        $inputYear = $request->input('year');
        $monthNumber = date('m', strtotime($inputMonth));
         $formattedDate = "$inputYear-$monthNumber-$inputDate";
         if ($inputDate == 0) {
             $formattedDateStart = "$inputYear-$monthNumber-01";
        $lastDayOfMonth = date('t', strtotime($formattedDateStart));
        $formattedDateEnd = "$inputYear-$monthNumber-$lastDayOfMonth";
        $current_affairs = CurrentAffair::where('status','active')->whereBetween('date', [$formattedDateStart, $formattedDateEnd])->paginate(10);
         }else{
             
             $current_affairs = CurrentAffair::where('status','active')->whereDate('date',$formattedDate)->paginate(10);
         }
        
        return response()->json([
            'html'=>view('front.ajax.current-affairs')->with([
            'current_affairs' => $current_affairs,
        ])->render()
            ]);
    }

    public function currentaffairsdetail($slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end 
            $current_affair = CurrentAffair::where('slug',$slug)->where('status','active')->firstOrFail();
            $upcoming_exams = UpcomingExam::where('status','active')->orderBy('id','DESC')->limit(2)->get();
            $exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->orderBy('id','DESC')->limit(2)->get();
            $related_current_affairs = CurrentAffair::where('id','!=',$current_affair->id)->where('status','active')->limit(2)->get();
            return view('front.current-affairs-detail')->with([
                'states'=>$states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'current_affair' => $current_affair,
                'upcoming_exams' => $upcoming_exams,
                'exam_categories' => $exam_categories,
                'related_current_affairs' => $related_current_affairs,
            ]);
        } catch (\Exception $ex) {
        }
    }

    public function upcomingexams()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        return view('front.upcoming-exams')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'exam_categories' => $exam_categories,
        ]);
    }

    public function freetests()
    { 
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        return view('front.free-tests')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
        ]);
    }

    public function fetchupcomingexamtablebyexamcategory(Request $request)
    {
        try {
            if($request->filled('exam_category_id')) {
                $exam_category = ExamCategory::findOrFail($request->exam_category_id);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $upcoming_exams = UpcomingExam::whereIn('exam_category_id',$allchildcategories)->where('status','active')->get();
            } else {
                $exam_category = ExamCategory::findOrFail($request->parent_exam_category_id);
                $allchilds[]=$exam_category->getAllChildren()->pluck('id')->toArray();
                $allchilds = Arr::prepend($allchilds,$exam_category->id);
                $allchildcategories = Arr::flatten($allchilds);
                $upcoming_exams = UpcomingExam::whereIn('exam_category_id',$allchildcategories)->where('status','active')->get();
            }
            return response()->json([
                'success' => true,
                'html' => view('front.ajax.upcoming-exams')->with([
                    'upcoming_exams' => $upcoming_exams,
                ])->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function grades()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $boards = Board::where('status','active')->with(['grades'])->get();
            return view('front.grades')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'boards' => $boards,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function gradedetail($board_slug,$grade_slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $faqs = Faq::where('status','active')->get();
            $testimonials = Testimonial::where('status','active')->get();
            $board = Board::where('slug',$board_slug)->where('status','active')->firstOrFail();
            $grade = Grade::where('slug',$grade_slug)->where('status','active')->firstOrFail();
            $free_tests = Test::where('exam_type','board_wise')
            ->where('board_id',$board->id)
            ->where('grade_id',$grade->id)
            ->where('testmode','free')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
            $premium_test_packages = Testpackage::where('board_id',$board->id)
            ->where('grade_id',$grade->id)
            ->where('test_type','paid')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
            $paid_tests = Test::where('exam_type','board_wise')
            ->where('board_id',$board->id)
            ->where('grade_id',$grade->id)
            ->where('testmode','paid')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
            $schools = School::where('board_id',$board->id)->where('status','active')->limit(10)->get();
            $prev_year_test_packages = PreviousYearTestPackage::where('board_id',$board->id)
            ->where('exam_type','board_wise')
            ->where('grade_id',$grade->id)
            ->where('status','active')
            ->where('disabled','no')
            ->get();
            $prev_year_tests = Test::where('board_id',$board->id)
            ->where('exam_type','board_wise')
            ->where('grade_id',$grade->id)
            ->where('paper_type','previous_year')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
            $subjects = Subject::where('board_id',$board->id)->where('grade_id',$grade->id)->where('status','active')->where('disabled','no')->get();
            $feedbacks = Feedback::where('status','active')->get();
            return view('front.grade-detail')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'faqs' => $faqs,
                'testimonials' => $testimonials,
                'board' => $board,
                'grade' => $grade,
                'free_tests' => $free_tests,
                'paid_tests' => $paid_tests,
                'premium_test_packages' => $premium_test_packages,
                'schools' => $schools,
                'prev_year_test_packages' => $prev_year_test_packages,
                'prev_year_tests' => $prev_year_tests,
                'subjects' => $subjects,
                'feedbacks' => $feedbacks,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchBoardSinglePaperBySelections(Request $request)
    {
        try {
            $subject = $request->subject;
            $sort_by = $request->sort_by;
            $board = Board::findOrFail($request->board);
            $grade = Grade::findOrFail($request->grade);
            $paid_tests = Test::where('exam_type','board_wise')
            ->where('board_id',$board->id)
            ->where('grade_id',$grade->id)
            ->when($subject,function($query1,$subject_id){
                return $query1->where('subject_id',$subject_id);
            })
            ->when($sort_by == 'latest',function($query2,$sort){
                return $query2->latest('id');
            })
            ->when($sort_by == 'ASC',function($query3,$sort){
                return $query3->orderBy('cost_after_discount','ASC');
            })
            ->when($sort_by == 'DESC',function($query4,$sort){
                return $query4->orderBy('cost_after_discount','DESC');
            })
            ->where('testmode','paid')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.single-paper-filter-options')->with([
                    'paid_tests' => $paid_tests,
                ])->render(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchTestPackageDetailSidePanel($board_id,$grade_id,$test_package_id)
    {
        try {
            $board = Board::findOrFail($board_id);
            $grade = Grade::findOrFail($grade_id);
            $test_package = Testpackage::findOrFail($test_package_id);
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.test-package-detail-side-panel')->with([
                    'board' => $board,
                    'grade' => $grade,
                    'test_package' => $test_package,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function courses()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $universities = University::with(['courses'])->where('status','active')->get();
            return view('front.courses')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'universities' => $universities,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function coursedetail($university_slug,$course_slug)
    {
        try {
                // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $university = University::where('slug',$university_slug)->firstOrFail();
            $course = Course::where('slug',$course_slug)->firstOrFail();
            $feedbacks = Feedback::where('status','active')->get();
            return view('front.course-detail')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'university' => $university,
                'course' => $course,
                'feedbacks' => $feedbacks,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchFrontSemestersByUniversityAndCourse($university_id,$course_id)
    {
        try{
            $university = University::findOrFail($university_id);
            $course = Course::findOrFail($course_id);
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.semester-list')->with([
                    'course' => $course,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function semesterDetail($course_slug,$semester_slug)
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $course = Course::where('slug',$course_slug)->firstOrFail();
        $semester = Semester::where('slug',$semester_slug)->firstOrFail();
        $free_tests= Test::where('exam_type','course_wise')
            ->where('course_id',$course->id)
            ->where('semester_id',$semester->id)
            ->where('testmode','free')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
        $premium_tests= Test::where('exam_type','course_wise')
            ->where('course_id',$course->id)
            ->where('semester_id',$semester->id)
            ->where('testmode','paid')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
        $premium_test_packages = Testpackage::where('course_id',$course->id)
            ->where('semester_id',$semester->id)
            ->where('test_type','paid')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
        $universities = University::where('status','active')->limit(10)->get();
        $colleges = College::where('university_id',$course->university_id)->where('status','active')->limit(10)->get();
        $faqs = Faq::where('status','active')->get();
        $testimonials = Testimonial::where('status','active')->get();
        $prev_year_test_packages = PreviousYearTestPackage::where('course_id',$course->id)
            ->where('exam_type','course_wise')
            ->where('semester_id',$semester->id)
            ->where('status','active')
            ->where('disabled','no')
            ->get();
        $prev_year_tests = Test::where('course_id',$course->id)
            ->where('exam_type','course_wise')
            ->where('semester_id',$semester->id)
            ->where('paper_type','previous_year')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
        $subjects = Subject::where('course_id',$course->id)->where('semester_id',$semester->id)->where('status','active')->where('disabled','no')->get();
        return view('front.semester-detail')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'course' => $course,
            'semester' => $semester,
            'free_tests' => $free_tests,
            'premium_tests' => $premium_tests,
            'premium_test_packages' => $premium_test_packages,
            'universities' => $universities,
            'colleges' => $colleges,
            'faqs' => $faqs,
            'testimonials' => $testimonials,
            'prev_year_test_packages' => $prev_year_test_packages,
            'prev_year_tests' => $prev_year_tests,
            'subjects' => $subjects,
        ]);
    }

    public function fetchCourseSinglePaperBySelections(Request $request)
    {
        try {
            $subject = $request->subject;
            $sort_by = $request->sort_by;
            $course = Course::findOrFail($request->course);
            $semester = Semester::findOrFail($request->semester);
            $paid_tests = Test::where('exam_type','course_wise')
            ->where('course_id',$course->id)
            ->where('semester_id',$semester->id)
            ->when($subject,function($query1,$subject_id){
                return $query1->where('subject_id',$subject_id);
            })
            ->when($sort_by == 'latest',function($query2,$sort){
                return $query2->latest('id');
            })
            ->when($sort_by == 'ASC',function($query3,$sort){
                return $query3->orderBy('cost_after_discount','ASC');
            })
            ->when($sort_by == 'DESC',function($query4,$sort){
                return $query4->orderBy('cost_after_discount','DESC');
            })
            ->where('testmode','paid')
            ->where('status','active')
            ->where('disabled','no')
            ->get();
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.single-paper-filter-options')->with([
                    'paid_tests' => $paid_tests,
                ])->render(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchCourseTestPackageDetailSidePanel($course_id,$semester_id,$test_package_id)
    {
        try {
            $course = Course::findOrFail($course_id);
            $semester = Semester::findOrFail($semester_id);
            $test_package = Testpackage::findOrFail($test_package_id);
            return response()->json([
                "success" => true,
                "html" => view('front.ajax.course-test-package-detail-side-panel')->with([
                    'course' => $course,
                    'semester' => $semester,
                    'test_package' => $test_package,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function cart(Request $request)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Null;
            $student_carts = Null;
            if(Auth::guard('student')->check()) {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student_carts = StudentCart::where('student_id',$student->id)->get();
                if($student_carts->count() == 0) {
                    return redirect(route('/'))->with('error','Cart Empty');
                }
            } else {
                $student_carts = $request->session()->get('cart');
                if(empty($student_carts)) {
                    return redirect(route('/'))->with('error','Cart Empty');
                }
            }
            return view('front.cart')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_carts' => $student_carts,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function addToCart(Request $request)
    { 
        try {
            $request->validate([
                'type' => 'required'
            ]);
            if(Auth::guard('student')->check()) {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                if($request->type == 'package') {
                    $test_package = Testpackage::where('id',$request->testpackage_id)->where('status','active')->firstOrFail();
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
                    ]);
                }
                if($request->type == 'series') {
                    $test_series = TestSeries::where('id',$request->test_series_id)->where('status','active')->firstOrFail();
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
                        'test_series_category_id' => $test_series->test_series_category_id,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                        'cost' => $test_series->cost,
                        'discount' => $test_series->discount,
                        'cost_after_discount' => $test_series->cost_after_discount,
                        'data_details' => $test_series->data_details,
                    ]);
                }
                if($request->type == 'single_paper') {
                    $test = Test::where('id',$request->test_id)->where('status','active')->firstOrFail();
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
                        'data_details' => Null,
                    ]);
                }
                if($request->type == 'prev_single_paper') {
                    $test = Test::where('id',$request->test_id)->where('paper_type','previous_year')->where('status','active')->where('disabled','no')->firstOrFail();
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
                        'previous_year' => $test->previous_year,
                        'data_details' => Null,
                    ]);
                }
                if($request->type == 'prev_single_paper_pdf') {
                    $test = Test::where('id',$request->test_id)->where('paper_type','previous_year')->where('status','active')->where('disabled','no')->firstOrFail();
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
                        'cost' => $test->pdf_cost,
                        'discount' => 0,
                        'cost_after_discount' => $test->pdf_cost,
                        'previous_year' => $test->previous_year,
                        'data_details' => Null,
                    ]);
                }
            } else {
                $cartArray = array();
                if($request->type == 'package') {
                    $test_package = Testpackage::where('id',$request->testpackage_id)->where('status','active')->firstOrFail();
                    $cartArray = array(
                        'id' => Str::uuid(),
                        'student_id' => Null,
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
                    );
                }
                if($request->type == 'series') {
                    $test_series = TestSeries::where('id',$request->test_series_id)->where('status','active')->firstOrFail();
                    $cartArray = array(
                        'id' => Str::uuid(),
                        'student_id' => Null,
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
                        'test_series_category_id' => $test_series->test_series_category_id,
                        'previous_year_test_package_id' => Null,
                        'previous_year_test_series_id' => Null,
                        'cost' => $test_series->cost,
                        'discount' => $test_series->discount,
                        'cost_after_discount' => $test_series->cost_after_discount,
                        'data_details' => $test_series->data_details,
                    );
                }
                if($request->type == 'single_paper') {
                    $test = Test::where('id',$request->test_id)->where('status','active')->firstOrFail();
                    $cartArray = array(
                        'id' => Str::uuid(),
                        'student_id' => Null,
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
                        'data_details' => Null,
                    );
                }
                if($request->type == 'prev_single_paper') {
                    $test = Test::where('id',$request->test_id)->where('paper_type','previous_year')->where('status','active')->where('disabled','no')->firstOrFail();
                    $cartArray = array(
                        'id' => Str::uuid(),
                        'student_id' => Null,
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
                        'previous_year' => $test->previous_year,
                        'data_details' => Null,
                    );
                }
                if($request->type == 'prev_single_paper_pdf') {
                    $test = Test::where('id',$request->test_id)->where('paper_type','previous_year')->where('status','active')->where('disabled','no')->firstOrFail();
                    $cartArray = array(
                        'id' => Str::uuid(),
                        'student_id' => Null,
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
                        'cost' => $test->pdf_cost,
                        'discount' => 0,
                        'cost_after_discount' => $test->pdf_cost,
                        'previous_year' => $test->previous_year,
                        'data_details' => Null,
                    );
                }
                $request->session()->push('cart', $cartArray);
            }
            return redirect(route('cart'))->with('success','Add to cart');
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function removeFromCart(Request $request,$id)
    {
        try {
            if(Auth::guard('student')->check()) {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student_cart = StudentCart::where('student_id',$student->id)->where('id',$id)->firstOrFail();
                $student_cart->delete();
            } else {
                $student_carts = $request->session()->get('cart');
                for($i=0;$i<count($student_carts);$i++) {
                    if($id == $student_carts[$i]['id']) {
                        unset($student_carts[$i]);
                    }
                }
                $request->session()->forget('cart');
                $request->session()->put('cart', array_values($student_carts));
            }
            return redirect(route('cart'))->with('success','Removed From cart');
        } catch (\Exception $ex) {

        }
    }

    public function payment()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $student_carts->SUM('cost_after_discount');
            $gst_setting = GstSetting::first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'CGST + SGST';
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'IGST';
            }
            if($student_carts->count() == 0) {
                return redirect(route('/'))->with('error','Cart Empty');
            }
            return view('front.payment')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_carts' => $student_carts,
                'gst_setting' => $gst_setting,
                'admin' => $admin,
                'total_gst_percentage' => round($total_gst_percentage,2),
                'total_gst_amount' => round($total_gst_amount,2),
                'final_amount' => round($final_amount,2),
                'gst_type' => $gst_type,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function applyCoupon(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'coupon_code' => 'required',
        ]);
        if($validator->passes()) {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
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
                if($subtotal > $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
                    if($coupon->discount_type == 'percentage') {
                        $discount = $subtotal - ($subtotal*($coupon->discount)/100);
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
            ]);
        }
    }

    public function submitOrderOnlinePayment(Request $request)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            if($request->has('razorpay_payment_id')) {
                $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = $request->online_payment_mode;
                if($online_payment_mode == 'razorpay') {
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $transaction_number = $razorpay_order_id;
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
                    'transaction_detail' => json_encode($payment_detail),
                    'order_activation_date' => now(),
                    'order_payment_date' => now()
                ]);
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
                StudentCart::where('student_id',$student->id)->delete();
                DB::commit();
                return response()->json([
                    'success' => true,
                    'order_number' => $student_package->order_number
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
                	    $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $student_package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'order_status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $tracking_id,
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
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
                        StudentCart::where('student_id',$student->id)->delete();
                        DB::commit();
                	    return redirect(route('invoice',$order_id));		
                	}
                	else if($order_status==="Aborted")
                	{

                	     
                	     return redirect()->url('payment')->with('alert', $message);	
                	}
                	else if($order_status==="Failure")
                	{
                	   return redirect()->url('payment')->with('alert', $message);
                	}
                	else
                	{
                	    return redirect()->url('payment')->with('alert', $message);
                	
                	}
            }else {
                if($request->filled('key')) {
                    $key = $request->key;
                    $salt = $request->salt;
                    $txnid = $request->txnid;
                    $amount = $request->amount;
                    $productInfo = $request->productinfo;
                    $firstname = $request->firstname;
                    $email = $request->email;
                    $udf5 = $request->udf5;
                    $mihpayid = $request->mihpayid;
                    $status = $request->status;
                    $resphash = $request->hash;
                    //Calculate response hash to verify	
                    $keyString 	  		=  	$key.'|'.$txnid.'|'.$amount.'|'.$productInfo.'|'.$firstname.'|'.$email.'|||||'.$udf5.'|||||';
                    $keyArray 	  		= 	explode("|",$keyString);
                    $reverseKeyArray 	= 	array_reverse($keyArray);
                    $reverseKeyString	=	implode("|",$reverseKeyArray);
                    $CalcHashString 	= 	strtolower(hash('sha512', $salt.'|'.$status.'|'.$reverseKeyString));
                    // if ($status == 'success'  && $resphash == $CalcHashString) {
                    if ($status == 'success') {
                        $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$udf5)->firstOrFail();
                        $student_package->update([
                            'online_payment_mode' => 'payumoney',
                            'payment_status' => 'paid',
                            'order_status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $txnid,
                            'transaction_detail' => json_encode($request->all()),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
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
                        StudentCart::where('student_id',$student->id)->delete();
                        DB::commit();
                        return redirect(route('invoice',$udf5));
                    }
                    else {
                        //tampered or failed
                        $msg = "Payment failed for Hasn not verified...";
                    } 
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
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student_carts = StudentCart::where('student_id',$student->id)->get();
                $coupon = Coupon::where('coupon_code',$request->coupon_code)->where('number_of_use_remaining','>',0)->where('status','active')->whereDate('active_from','<=',now())->whereDate('active_till','>=',now())->first();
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
                    if($subtotal > $coupon->subtotal_range_begin && $subtotal < $coupon->subtotal_range_end) {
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
                        $coupon->update([
                            'number_used' => $coupon->number_used + 1,
                            'number_of_use_remaining' => $coupon->number_of_use_remaining - 1,
                        ]);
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
                $gst_setting = GstSetting::first();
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
                    $cgst_percentage = $gst_setting->cgst;
                    $sgst_percentage = $gst_setting->sgst;
                    $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                    $sgst_amount = $order_cost_after_coupon_discount * ($sgst_percentage/100);
                    $cgst_amount = $order_cost_after_coupon_discount * ($cgst_percentage/100);
                    $total_gst_amount = $sgst_amount + $cgst_amount;
                    $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                    $studentPackageData['gst_type'] = 'CGST + SGST';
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
                    $igst_percentage = $gst_setting->igst;
                    $total_gst_percentage = $igst_percentage;
                    $igst_amount = $order_cost_after_coupon_discount * ($igst_percentage/100);
                    $total_gst_amount = $igst_amount;
                    $order_cost_after_gst = $order_cost_after_coupon_discount + $total_gst_amount;
                    $studentPackageData['gst_type'] = 'IGST';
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
                    $studentPackageData['payment_status'] = 'pending';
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
                        $studentPackageData['transaction_number'] = Str::uuid();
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
                                        'test_result_system' => $test->testresultsystem,
                                        'testmode' => $test->testmode,
                                        'cost' => $test->cost,
                                        'discount' => $test->discount,
                                        'cost_after_discount' => $test->cost_after_discount,
                                        'pdf_cost' => $test->pdf_cost,
                                        'pdf' => $test->generate_pdf,
                                        'security_mode' => $test->securitymode,
                                        'question_shuffling' => $test->question_shuffling,
                                        're_attempt_allowed' => $test->allow_re_attempt,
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
                                    $question_ids = Testdetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                                    $questions = Question::whereIn('id',$question_ids)->get();
                                    if(isset($questions) && count($questions)>0) {
                                        foreach($questions as $question) {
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
                                                'questiontype' => $question->questiontype,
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
                                                'optiona' => $question->optiona,
                                                'optionb' => $question->optionb,
                                                'optionc' => $question->optionc,
                                                'optiond' => $question->optiond,
                                                'optione' => $question->optione,
                                                'solution' => $question->solution,
                                                'passagequestiontype' => $question->passage_question_type,
                                                'answer_format' => $question->answer_format,
                                                'has_year' => $question->has_year,
                                                'year' => $question->year,
                                                'positive_mark' => $question->negative_mark,
                                                'negative_mark' => $question->negative_mark,
                                                'question_id' => $question->id,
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
                            $series = TestSeries::findOrFail($student_cart->test_series_id);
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
                                'test_series_category_id' => $series->test_series_category_id,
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
                                        're_attempt_allowed' => $test->reattempt,
                                        're_attempt_number' => $test->reattemptnumber,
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
                                    $question_ids = Testdetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                                    $questions = Question::whereIn('id',$question_ids)->get();
                                    if(isset($questions) && count($questions)>0) {
                                        foreach($questions as $question) {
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
                            $studentPackageDetailTestsData = array(
                                'student_id' => $student->id,
                                'studentpackage_id' => $studentpackage->id,
                                'studentpackagedetail_id' => Null,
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
                                'test_result_system' => $test->testresultsystem,
                                'testmode' => $test->testmode,
                                'cost' => $test->cost,
                                'discount' => $test->discount,
                                'cost_after_discount' => $test->cost_after_discount,
                                'pdf_cost' => $test->pdf_cost,
                                'pdf' => $test->generate_pdf,
                                'security_mode' => $test->securitymode,
                                'question_shuffling' => $test->questionshuffling,
                                're_attempt_allowed' => $test->reattempt,
                                're_attempt_number' => $test->reattemptnumber,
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
                            $question_ids = Testdetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                            $questions = Question::whereIn('id',$question_ids)->get();
                            if(isset($questions) && count($questions)>0) {
                                foreach($questions as $question) {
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
                                        'questiontype' => $question->questiontype,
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
                                        'optiona' => $question->optiona,
                                        'optionb' => $question->optionb,
                                        'optionc' => $question->optionc,
                                        'optiond' => $question->optiond,
                                        'optione' => $question->optione,
                                        'solution' => $question->solution,
                                        'passagequestiontype' => $question->passage_question_type,
                                        'answer_format' => $question->answer_format,
                                        'has_year' => $question->has_year,
                                        'year' => $question->year,
                                        "question_id"=>$question->id,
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
                                'test_result_system' => $test->testresultsystem,
                                'testmode' => $test->testmode,
                                'cost' => $test->cost,
                                'discount' => $test->discount,
                                'cost_after_discount' => $test->cost_after_discount,
                                'pdf_cost' => $test->pdf_cost,
                                'pdf' => $test->generate_pdf,
                                'security_mode' => $test->securitymode,
                                'question_shuffling' => $test->questionshuffling,
                                're_attempt_allowed' => $test->reattempt,
                                're_attempt_number' => $test->reattemptnumber,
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
                            $question_ids = Testdetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                            $questions = Question::whereIn('id',$question_ids)->get();
                            if(isset($questions) && count($questions)>0) {
                                foreach($questions as $question) {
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
                                        'questiontype' => $question->questiontype,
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
                                        'optiona' => $question->optiona,
                                        'optionb' => $question->optionb,
                                        'optionc' => $question->optionc,
                                        'optiond' => $question->optiond,
                                        'optione' => $question->optione,
                                        'solution' => $question->solution,
                                        'passagequestiontype' => $question->passage_question_type,
                                        'answer_format' => $question->answer_format,
                                        'has_year' => $question->has_year,
                                        'year' => $question->year,
                                        "question_id"=>$question->id,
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
                                'test_result_system' => $test->testresultsystem,
                                'testmode' => $test->testmode,
                                'cost' => $test->cost,
                                'discount' => $test->discount,
                                'cost_after_discount' => $test->cost_after_discount,
                                'pdf_cost' => $test->pdf_cost,
                                'pdf' => $test->generate_pdf,
                                'security_mode' => $test->securitymode,
                                'question_shuffling' => $test->questionshuffling,
                                're_attempt_allowed' => $test->reattempt,
                                're_attempt_number' => $test->reattemptnumber,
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
                            $question_ids = Testdetail::where('test_id',$test->id)->pluck('question_id')->toArray();
                            $questions = Question::whereIn('id',$question_ids)->get();
                            if(isset($questions) && count($questions)>0) {
                                foreach($questions as $question) {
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
                                        'questiontype' => $question->questiontype,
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
                                        'optiona' => $question->optiona,
                                        'optionb' => $question->optionb,
                                        'optionc' => $question->optionc,
                                        'optiond' => $question->optiond,
                                        'optione' => $question->optione,
                                        'solution' => $question->solution,
                                        'passagequestiontype' => $question->passage_question_type,
                                        'answer_format' => $question->answer_format,
                                        'has_year' => $question->has_year,
                                        'year' => $question->year,
                                        "question_id"=>$question->id,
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
                    DB::commit();
                    return response()->json([
                        'success' => true,
                        'payment_method' => 'wallet',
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
                                "redirect_url" => url('/submit-order-online-payment'),
                                "cancel_url" => url('/submit-order-online-payment'),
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
  
    public function invoice($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $admin = User::where('id',2)->firstOrFail();
            return view('front.invoice')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_package' => $student_package,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function printInvoice($order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $user = User::where('id',2)->firstOrFail();
            $pdf = PDF::loadView('admin.print-student-order-invoice', [
                'student' => $student,
                'student_package' => $student_package,
                'user' => $user,
            ]);
            return $pdf->download('order-invoice.pdf');
        } catch (\Exception $ex) {
            return redirect(route('/'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function academicResource($board_slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $board = Board::where('slug',$board_slug)->where('status','active')->firstOrFail();
            return view('front.academic-resource')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'board' => $board,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function universityResource($university_slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $university = University::where('slug',$university_slug)->where('status','active')->firstOrFail();
            return view('front.university-resource')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'university' => $university,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function competitiveResource($exam_category_slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $exam_category = ExamCategory::where('slug',$exam_category_slug)->where('status','active')->firstOrFail();
            return view('front.competitive-resource')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'exam_category' => $exam_category,
            ]);
        } catch (\Exception $ex) {

        }
    }
    
    public function membershippackage()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $membershappackages = \App\MemberShipResourceModal::where('status','active')->get();
            return view('front.membership-package')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'membershappackages' => $membershappackages,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function academicTrainingResource($board_slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $board = Board::where('slug',$board_slug)->where('status','active')->firstOrFail();
            return view('front.academic-training-resource')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'board' => $board,
            ]);
        } catch(\Exception $ex) {

        }
    }

    public function universityTrainingResource($university_slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $university = University::where('slug',$university_slug)->where('status','active')->firstOrFail();
            return view('front.university-training-resource')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'university' => $university,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function competitiveTrainingResource($exam_category_slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $exam_category = ExamCategory::where('slug',$exam_category_slug)->where('status','active')->firstOrFail();
            return view('front.competitive-training-resource')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'exam_category' => $exam_category,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function allUpcomingExams()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $upcoming_exams = UpcomingExam::where('status','active')->get();
        return view('front.all-upcoming-exams')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'upcoming_exams' => $upcoming_exams
        ]);
    }

    public function allNationalExams()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $national_upcoming_exams = UpcomingExam::where('examination_level','national_level')->where('status','active')->get();
        return view('front.all-national-exams')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'national_upcoming_exams' => $national_upcoming_exams
        ]);
    }

    public function allStateExams()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $state_upcoming_exams = UpcomingExam::where('examination_level','state_level')->where('status','active')->get();
        return view('front.all-state-exams')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'state_upcoming_exams' => $state_upcoming_exams
        ]);
    }

    public function allUniversities()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $universities = University::where('status','active')->get();
        return view('front.all-universities')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'universities' => $universities,
        ]);
    }

    public function allColleges()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $colleges = College::where('status','active')->get();
        return view('front.all-colleges')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'colleges' => $colleges,
        ]);
    }

    public function allSchools()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $schools = School::where('status','active')->get();
        return view('front.all-schools')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'schools' => $schools,
        ]);
    }

    public function schoolDetail($slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $school = School::where('slug',$slug)->where('status','active')->firstOrFail();
            return view('front.school-detail')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'school' => $school,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function collegeDetail($slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $college = College::where('slug',$slug)->where('status','active')->firstOrFail();
            return view('front.college-detail')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'college' => $college,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function universityDetail($slug)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $university = University::where('slug',$slug)->where('status','active')->firstOrFail();
            return view('front.university-detail')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'university' => $university,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentOrders(Request $request)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $studentpackages = Studentpackage::where('student_id',$student->id)->orderBy('id','desc')->paginate(10,['*'], 'page');
            $student_orders = StudentTeacherOnCallPackage::where('student_id',$student->id)->orderBy('id','desc')->paginate(10,['*'], 'teacher_call');
            $student_orders->setPageName('teacher_call');
            $tab = $request->tab;
            $review = $request->review;
            $stream = $request->stream;
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$stream)->where('call_status','answered')->first();
            $teacher_on_call_review = TeacherOnCallReview::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id ?? Null)->where('student_id',$student->id)->whereNull('teacher_rating')->whereNull('teacher_review')->first();
            $memberships = \App\TrainingResourceMemberShipUserModal::where('student_id',$student->id)->orderBy('id','desc')->paginate(10,['*'], 'membership');
            $liveclassmemberships = \App\LiveClassMembershipStudent::where('student_id',$student->id)->orderBy('id','desc')->paginate(10,['*'], 'liveclass');
            $interviewmemberships = \App\InterviewMembershipStudent::where('student_id',$student->id)->orderBy('id','desc')->paginate(10,['*'], 'interview');
            return view('front.student-orders')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'studentpackages' => $studentpackages,
                'student_orders' => $student_orders,
                'tab' => $tab,
                'review' => $review,
                'stream' => $stream,
                'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                'teacher_on_call_review' => $teacher_on_call_review,
                'memberships' => $memberships,
                'liveclassmemberships' => $liveclassmemberships,
                'interviewmemberships' => $interviewmemberships,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function submitLiveStreamFeedback(Request $request,$live_stream_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$live_stream_id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student_teacher_on_call_live_streaming->student_id)->firstOrFail();
            $teacher_on_call_review = TeacherOnCallReview::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->firstOrFail();
            $teacher_on_call_review->update([
                'teacher_rating' => $request->rating,
                'teacher_review' => $request->review,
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

    public function orderDetail($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            
            $student_package = Studentpackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
           
            return view('front.student.student-order-detail')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_package' => $student_package,
            ]);
        } catch (\Exception $ex) {
        die($ex);
        }
    }

    public function studentOrderDetail($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $studentpackage = Studentpackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $student_package_tests = StudentPackageTest::where('student_id',$student->id)
            ->where('studentpackage_id',$studentpackage->id)
            ->where('purchasing_type','package_wise')->get();
            $student_single_tests = StudentPackageTest::where('student_id',$student->id)
            ->where('studentpackage_id',$studentpackage->id)
            ->where('purchasing_type','single_paper')->get();
            return view('front.student-order-tests')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'studentpackage' => $studentpackage,
                'student_package_tests' => $student_package_tests,
                'student_single_tests' => $student_single_tests,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function begintest(Request $request,$id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package_test = StudentPackageTest::where('id',$id)->where('student_id',$student->id)->firstOrFail();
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
                    're_attempt_allowed' => $student_package_test->re_attempt_allowed ?? "no",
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
                    're_attempt_allowed' => 'yes',
                    're_attempt_number' => 3,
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
                    're_attempt_allowed' => 'yes',
                    're_attempt_number' => $student_package_detail->number_of_attempt_allowed,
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
                ]);
                if($student_package_test_question->passagequestiontype=="multiple_choice"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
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
                    ]);
                    }
                    
                }
                if($student_package_test_question->passagequestiontype=="true_false"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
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
                    ]);
                    }
                    
                }
                if($student_package_test_question->passagequestiontype=="reasoning_subjective"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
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
                    ]);
                    }
                    
                }
                
                                            
            }
            
            StudentTestCode::updateOrCreate(['id' => 1],['test_code' => $next_test_code]);
            
            DB::commit();
            return redirect(route('start-test',$test_uuid));
        } catch (\Exception $ex) {
            DB::rollback();
            return redirect(route('student-orders'))->with('error','Error Encountered '.$ex->getMessage().' Line - '.$ex->getLine());
        }
    }
    public function reatempttest($id,$test_uuid_old){
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package_test = StudentPackageTest::where('id',$id)->where('student_id',$student->id)->firstOrFail();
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
                    're_attempt_allowed' => $student_package_test->re_attempt_allowed ?? "no",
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
                    're_attempt_allowed' => 'yes',
                    're_attempt_number' => 3,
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
                    're_attempt_allowed' => 'yes',
                    're_attempt_number' => $student_package_detail->number_of_attempt_allowed,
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
                );
            }
            $st = StudentTest::where('test_uuid',$test_uuid_old)->first();
            $st->update(['attempt_number'=>$st->attempt_number + 1]);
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
                ]);
                if($student_package_test_question->passagequestiontype=="multiple_choice"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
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
                    ]);
                    }
                    
                }
                if($student_package_test_question->passagequestiontype=="true_false"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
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
                    ]);
                    }
                    
                }
                if($student_package_test_question->passagequestiontype=="reasoning_subjective"){
                    $details = StudentPackageTestQuestionDetail::where('student_package_test_question_id',$student_package_test_question->id)->get();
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
                    ]);
                    }
                    
                }
                
                                            
            }
            
            StudentTestCode::updateOrCreate(['id' => 1],['test_code' => $next_test_code]);
            
            DB::commit();
            return redirect(route('start-test',$test_uuid));
        } catch (\Exception $ex) {
            DB::rollback();
            return redirect(route('student-orders'))->with('error','Error Encountered '.$ex->getMessage().' Line - '.$ex->getLine());
        }
    }
    public function starttest(Request $request,$test_uuid)
    {
        DB::beginTransaction();
        try{
            // Add start time in this function
            //Add attempt and increment it
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','!=','submitted')->firstOrFail();
            $total_questions=StudentTestDetail::where('student_test_id',$student_test->id)->with('student_test_detail_questions')->get(); 
            if($request->ajax()) {
                $student_test_details=StudentTestDetail::where('student_test_id',$student_test->id)->with('student_test_detail_questions')->simplePaginate(1);
                StudentTestDetail::where('id',$student_test_details->first()->id)->update([
                    'start_time' => now(),
                ]);
                DB::commit();
                $view = $student_test->test->has_section == "yes" ? "front.ajax.start-test-section-wise" :"front.ajax.start-test";
                $section = "";
               if($student_test->test->has_section == "yes"){
                $section = json_decode($student_test->test->section_details)[0]->section_name;
            }
                return view($view)->with([
                    'student_test_details'=>$student_test_details,
                    'student_test'=>$student_test,
                    'total_questions'=>$total_questions,
                    'sections'=>$section,
                ]);
            } else {
                if ($student_test->test_status=='not_started') {
                    $student_test->update([
                        'start_time' => now(),
                        'attempt_number' => (int)$student_test->attempt_number + 1,
                        'test_status' => 'started'
                    ]);
                } elseif ($student_test->test_status == 'started') {
                    if ($student_test->re_attempt_allowed == 'no') {
                        return redirect(route('student-orders'))->with('error','Reattempt Not Allowed');
                    } else {
                        if ($student_test->re_attempt_number > $student_test->attempt_number) {
                            $student_test->update([
                                'start_time' => now(),
                                'attempt_number' => (int)$student_test->attempt_number + 1,
                                'test_status' => 'started'
                            ]);
                        } else {
                            return redirect(route('student-orders'))->with('error','Reattempt limit reached');
                        }
                    }
                }
                
                $student_test_details = StudentTestDetail::where('student_test_id',$student_test->id)->simplePaginate(1);
                StudentTestDetail::where('id',$student_test_details->first()->id)->update([
                    'start_time' => now(),
                ]);
                DB::commit();
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            $section = "";
            if($student_test->test->has_section == "yes"){
                $section = json_decode($student_test->test->section_details)[0]->section_name;
            }
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $view = $student_test->test->has_section == "yes" ? "front.start-test-section-wise" :"front.start-test";
                return view($view)->with([
                    'student_test'=>$student_test,
                    'student_test_details'=>$student_test_details,
                    'total_questions'=>$total_questions,
                    'states' => $states,
                    'general_setting' => $general_setting,
                    'header_news' => $header_news,
                    'header_competitive_commissions' => $header_competitive_commissions,
                    'header_boards' => $header_boards,
                    'header_universities' => $header_universities,
                    'footer_exam_categories' => $footer_exam_categories,
                    'footer_test_categories' => $footer_test_categories,
                    'footer_blogs' => $footer_blogs,
                    'student' => $student,
                    'sections' => $section,
                ]);
            }
        } catch (\Exception $ex) {
            DB::rollback();
            return redirect(route('student-orders'))->with('error','Error Encountered '.$ex->getMessage().' Line - '.$ex->getLine());
        }
    }
    public function starttests(Request $request,$test_uuid)
    {
        DB::beginTransaction();
        try{ 
            // Add start time in this function
            //Add attempt and increment it
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','!=','submitted')->firstOrFail();
            $total_questions=StudentTestDetail::where('student_test_id',$student_test->id)->with('student_test_detail_questions')->get(); 
            if($request->ajax()) {
                $student_test_details=StudentTestDetail::where('student_test_id',$student_test->id)->with('student_test_detail_questions')->simplePaginate(1);
                StudentTestDetail::where('id',$student_test_details->first()->id)->update([
                    'start_time' => now(),
                ]);
                DB::commit();
                $view = $student_test->test->has_section == "yes" ? "front.ajax.start-test-section-wise" :"front.ajax.start-test";
                $section = "";
               if($student_test->test->has_section == "yes"){
                $section = json_decode($student_test->test->section_details)[0]->section_name;
            } 
                return view($view)->with([
                    'student_test_details'=>$student_test_details,
                    'student_test'=>$student_test,
                    'total_questions'=>$total_questions,
                    'sections'=>$section,
                ]);
            } else {
                if ($student_test->test_status=='not_started') {
                    $student_test->update([
                        'start_time' => now(),
                        'attempt_number' => (int)$student_test->attempt_number + 1,
                        'test_status' => 'started'
                    ]);
                } elseif ($student_test->test_status == 'started') {
                    if ($student_test->re_attempt_allowed == 'no') {
                        return redirect(route('student-orders'))->with('error','Reattempt Not Allowed');
                    } else {
                        if ($student_test->re_attempt_number > $student_test->attempt_number) {
                            $student_test->update([
                                'start_time' => now(),
                                'attempt_number' => (int)$student_test->attempt_number + 1,
                                'test_status' => 'started'
                            ]);
                        } else {
                            return redirect(route('student-orders'))->with('error','Reattempt limit reached');
                        }
                    }
                }
                
                $student_test_details = StudentTestDetail::where('student_test_id',$student_test->id)->simplePaginate(1);
                StudentTestDetail::where('id',$student_test_details->first()->id)->update([
                    'start_time' => now(),
                ]);
                DB::commit();
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            $section = "";
            if($student_test->test->has_section == "yes"){
                $section = json_decode($student_test->test->section_details)[0]->section_name;
            }
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $view = $student_test->test->has_section == "yes" ? "front.start-test-section-wise" :"front.start-test";
                return view($view)->with([
                    'student_test'=>$student_test,
                    'student_test_details'=>$student_test_details,
                    'total_questions'=>$total_questions,
                    'states' => $states,
                    'general_setting' => $general_setting,
                    'header_news' => $header_news,
                    'header_competitive_commissions' => $header_competitive_commissions,
                    'header_boards' => $header_boards,
                    'header_universities' => $header_universities,
                    'footer_exam_categories' => $footer_exam_categories,
                    'footer_test_categories' => $footer_test_categories,
                    'footer_blogs' => $footer_blogs,
                    'student' => $student,
                    'sections' => $section,
                ]);
            }
        } catch (\Exception $ex) {
            DB::rollback();
            return redirect(route('student-orders'))->with('error','Error Encountered '.$ex->getMessage().' Line - '.$ex->getLine());
        }
    }
    public function nextquestion(Request $request,$student_test_id,$student_test_detail_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('id',$student_test_id)->where('student_id',$student->id)->firstOrFail();
            $student_test_detail = StudentTestDetail::where('student_test_id',$student_test->id)->where('id',$student_test_detail_id)->firstOrFail();
            if($request->questiontype=='multiple_choice') {
                $status = 'not_attempted';
                if($request->filled('singleanswer')) {
                    $answer_given=$request->singleanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]); 
            } elseif($request->questiontype=='multiple_answer') {
                $status = 'not_attempted';
                if($request->filled('multipleanswer')) {
                    $answer_given=$request->multipleanswer;
                    $student_test_detail->update([ 
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]);
            } elseif($request->questiontype=='digit_numeric') {
                $status = 'not_attempted';
                if($request->filled('digitnumericanswer')) {
                    $answer_given=$request->digitnumericanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]);
            } elseif($request->questiontype == 'true_false') {
                $status = 'not_attempted';
                if($request->filled('truefalseanswer')) {
                    $answer_given=$request->truefalseanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]);
            } elseif($request->questiontype == 'reasoning_subjective') {
                $status = 'not_attempted';
                if($request->filled('reasoningsubjectiveanswer') || $request->hasFile('reasoningsubjectiveanswer_audio_file') || $request->hasFile('reasoningsubjectiveanswer_video_file') || $request->hasFile('reasoningsubjectiveanswer_document_file') || $request->hasFile('reasoningsubjectiveanswer_image_file')) {
                    $answer_given=$request->reasoningsubjectiveanswer;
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
                ]);
            } elseif($request->questiontype == 'passage') {
                $status = 'not_attempted';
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
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagereasoningsubjective->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $student_test_detail_question->update([
                                'answergiven'=>$passagereasoningsubjective->answergiven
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
                ]);
            }elseif($request->questiontype == 'fill_in_the_blank'){
                $status = 'not_attempted';
                if($request->fillintheblankanswer) {
                    $answer_given=$request->fillintheblankanswer;
                    $answerData= array(
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    );
                    $student_test_detail->update($answerData);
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
    public function nextquestions(Request $request,$student_test_id,$student_test_detail_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('id',$student_test_id)->where('student_id',$student->id)->firstOrFail();
            $student_test_detail = StudentTestDetail::where('student_test_id',$student_test->id)->where('id',$student_test_detail_id)->firstOrFail();
            if($request->questiontype=='multiple_choice') {
                $status = 'not_attempted';
                if($request->filled('singleanswer')) {
                    $answer_given=$request->singleanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]); 
            } elseif($request->questiontype=='multiple_answer') {
                $status = 'not_attempted';
                if($request->filled('multipleanswer')) {
                    $answer_given=$request->multipleanswer;
                    $student_test_detail->update([ 
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]);
            } elseif($request->questiontype=='digit_numeric') {
                $status = 'not_attempted';
                if($request->filled('digitnumericanswer')) {
                    $answer_given=$request->digitnumericanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]);
            } elseif($request->questiontype == 'true_false') {
                $status = 'not_attempted';
                if($request->filled('truefalseanswer')) {
                    $answer_given=$request->truefalseanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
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
                ]);
            } elseif($request->questiontype == 'reasoning_subjective') {
                $status = 'not_attempted';
                if($request->filled('reasoningsubjectiveanswer') || $request->hasFile('reasoningsubjectiveanswer_audio_file') || $request->hasFile('reasoningsubjectiveanswer_video_file') || $request->hasFile('reasoningsubjectiveanswer_document_file') || $request->hasFile('reasoningsubjectiveanswer_image_file')) {
                    $answer_given=$request->reasoningsubjectiveanswer;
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
                ]);
            } elseif($request->questiontype == 'passage') {
                $status = 'not_attempted';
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
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagereasoningsubjective->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $student_test_detail_question->update([
                                'answergiven'=>$passagereasoningsubjective->answergiven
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
                ]);
            }elseif($request->questiontype == 'fill_in_the_blank'){
                $status = 'not_attempted';
                if($request->fillintheblankanswer) {
                    $answer_given=$request->fillintheblankanswer;
                    $answerData= array(
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    );
                    $student_test_detail->update($answerData);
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
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('id',$student_test_id)->where('student_id',$student->id)->firstOrFail();
            $student_test_detail = StudentTestDetail::where('student_test_id',$student_test->id)->where('id',$student_test_detail_id)->firstOrFail();
            if($request->questiontype=='multiple_choice') {
                if($request->filled('singleanswer')) {
                    $answer_given=$request->singleanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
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
            }elseif($request->questiontype == 'fill_in_the_blank'){
                $status = 'not_attempted';
                if($request->fillintheblankanswer) {
                    $answer_given=$request->fillintheblankanswer;
                    $answerData= array(
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    );
                    $student_test_detail->update($answerData);
                    $status = 'attempted';

                } else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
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
            } elseif($request->questiontype=='digit_numeric') {
                if($request->filled('digitnumericanswer')) {
                    $answer_given=$request->digitnumericanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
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
            } elseif($request->questiontype == 'true_false') {
                if($request->filled('truefalseanswer')) {
                    $answer_given=$request->truefalseanswer;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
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
            } elseif($request->questiontype == 'reasoning_subjective') {
                $status = 'not_attempted';
                if($request->filled('reasoningsubjectiveanswer') || $request->hasFile('reasoningsubjectiveanswer_audio_file') || $request->hasFile('reasoningsubjectiveanswer_video_file') || $request->hasFile('reasoningsubjectiveanswer_document_file') || $request->hasFile('reasoningsubjectiveanswer_image_file')) {
                    $answer_given=$request->reasoningsubjectiveanswer;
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
                }else {
                    $answer_given=Null;
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'not_attempted',
                        'end_time' => now(),
                    ]);
                }
            } elseif($request->questiontype == 'passage') {
                if($student_test_detail->passagequestiontype=='true_false') {
                    $passagetruefalseanswer=json_decode($request->passagetruefalseanswer);
                    if(!empty($passagetruefalseanswer)){
                        foreach($passagetruefalseanswer as $passagetruefalse) {
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagetruefalse->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $student_test_detail_question->update([
                                'answer_given'=>$passagetruefalse->answer_given
                            ]);
                        }
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => now(),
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
                                    'answer_given'=>$passagemultipleansweritem
                                ]);
                            }
                            StudentTestDetailQuestion::where('studenttestdetail_id',$student_test_detail->id)->whereNotIn('id',array_keys($passagemultipleanswerArray))->update([
                                'answer_given'=>Null
                            ]);
                        }
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                    } else {
                        StudentTestDetailQuestion::where('studenttestdetail_id',$student_test_detail->id)->update([
                            'answer_given'=>Null
                        ]);
                    }
                } elseif($student_test_detail->passagequestiontype=='reasoning_subjective') {
                    $passagereasoningsubjectiveanswer=json_decode($request->passagereasoningsubjectiveanswer);
                    if(!empty($passagereasoningsubjectiveanswer)){
                        foreach($passagereasoningsubjectiveanswer as $passagereasoningsubjective) {
                            $student_test_detail_question=StudentTestDetailQuestion::where('id',$passagereasoningsubjective->studenttestdetailquestion_id)->where('studenttestdetail_id',$student_test_detail->id)->firstOrFail();
                            $student_test_detail_question->update([
                                'answer_given'=>$passagereasoningsubjective->answergiven
                            ]);
                        }
                        $student_test_detail->update([
                            'status'=>'attempted',
                            'end_time' => now(),
                        ]);
                    }
                }
            } elseif($request->questiontype == 'practical_assignment') {
                if($request->has('practicalassignmentanswer') && isset($request->practicalassignmentanswer)){
                    $answer_given=$request->practicalassignmentanswer->store('studenttestpractical');
                    $student_test_detail->update([
                        'answer_given'=>$answer_given,
                        'status'=>'attempted',
                        'end_time' => now(),
                    ]);
                } else {
                    if(isset($student_test_detail->answer_given) && Storage::exists($student_test_detail->answer_given)) {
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

            $student_test_detail_rows=StudentTestDetail::where('student_test_id',$student_test->id)->get();
            if (isset($student_test_detail_rows) && count($student_test_detail_rows)>0) {
                foreach($student_test_detail_rows as $student_test_detail_row) {
                    if($student_test_detail_row->questiontype=='multiple_choice') {
                        if($student_test_detail_row->answer==$student_test_detail_row->answer_given) {
                            $total_correct += 1;
                            $total_correct_marks += $student_test->positive_marks_per_question_mcq;
                            $total_correct_mcq += 1;
                            $total_correct_marks_mcq += $student_test->positive_marks_per_question_mcq;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks' => $student_test->positive_marks_per_question_mcq,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            $total_incorrect += 1;
                            $total_incorrect_marks += $student_test->negative_marks_per_question_mcq;
                            $total_incorrect_mcq += 1;
                            $total_incorrect_marks_mcq += $student_test->negative_marks_per_question_mcq;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => 'incorrect',
                            ]);
                        }
                    } elseif($student_test_detail_row->questiontype=='multiple_answer') {
                        if($student_test_detail_row->answer==$student_test_detail_row->answer_given) {
                            $total_correct += 1;
                            $total_correct_marks += $student_test->positive_marks_per_question_mca;
                            $total_correct_mca += 1;
                            $total_correct_marks_mca += $student_test->positive_marks_per_question_mca;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks'=>$student_test->positive_marks_per_question_mca,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            $total_incorrect += 1;
                            $total_incorrect_marks += $student_test->negative_marks_per_question_mca;
                            $total_incorrect_mca += 1;
                            $total_incorrect_marks_mca += $student_test->negative_marks_per_question_mca;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => 'incorrect',
                            ]);
                        }
                    } elseif($student_test_detail_row->questiontype=='fill_in_the_blank') {
                        if(strcasecmp($student_test_detail_row->answer,$student_test_detail_row->answer_given) == 0) {
                            $total_correct += 1;
                            $total_correct_marks += $student_test->positive_marks_per_question_fill_in_the_blank;
                            $total_correct_fill_in_the_blank += 1;
                            $total_correct_marks_fill_in_the_blank += $student_test->positive_marks_per_question_fill_in_the_blank;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks'=>$student_test->positive_marks_per_question_fill_in_the_blank,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            $total_incorrect += 1;
                            $total_incorrect_marks += $student_test->negative_marks_per_question_fill_in_the_blank;
                            $total_incorrect_fill_in_the_blank += 1;
                            $total_incorrect_marks_fill_in_the_blank += $student_test->negative_marks_per_question_fill_in_the_blank;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => 'incorrect',
                            ]);
                        }
                    } elseif($student_test_detail_row->questiontype=='reasoning_subjective') {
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
                                $total_correct_marks += $student_test->positive_marks_per_question_digit_numeric;
                                $total_correct_digit_numeric += 1;
                                $total_correct_marks_digit_numeric += $student_test->positive_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'marks'=>$student_test->positive_marks_per_question_digit_numeric,
                                    'answer_status' => 'correct',
                                ]);
                            } else {
                                $total_incorrect += 1;
                                $total_incorrect_marks += $student_test->negative_marks_per_question_digit_numeric;
                                $total_incorrect_digit_numeric += 1;
                                $total_incorrect_marks_digit_numeric += $student_test->negative_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'answer_status' => 'incorrect',
                                ]);
                            }
                        } else {
                            if($student_test_detail_row->answer==$student_test_detail_row->answer_given) {
                                $total_correct += 1;
                                $total_correct_marks += $student_test->positive_marks_per_question_digit_numeric;
                                $total_correct_digit_numeric += 1;
                                $total_correct_marks_digit_numeric += $student_test->positive_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'marks'=>$student_test->positive_marks_per_question_digit_numeric,
                                    'answer_status' => 'correct',
                                ]);
                            } else {
                                $total_incorrect += 1;
                                $total_incorrect_marks += $student_test->negative_marks_per_question_digit_numeric;
                                $total_incorrect_digit_numeric += 1;
                                $total_incorrect_marks_digit_numeric += $student_test->negative_marks_per_question_digit_numeric;
                                StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                    'answer_status' => 'incorrect',
                                ]);
                            }
                        }
                    } elseif($student_test_detail_row->questiontype=='true_false') {
                        if($student_test_detail_row->answer==$student_test_detail_row->answer_given) {
                            $total_correct += 1;
                            $total_correct_marks += $student_test->positive_marks_per_question_true_false;
                            $total_correct_true_false += 1;
                            $total_correct_marks_true_false += $student_test->positive_marks_per_question_true_false;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'marks'=>$student_test->positive_marks_per_question_true_false,
                                'answer_status' => 'correct',
                            ]);
                        } else {
                            $total_incorrect += 1;
                            $total_incorrect_marks += $student_test->negative_marks_per_question_true_false;
                            $total_incorrect_true_false += 1;
                            $total_incorrect_marks_true_false += $student_test->negative_marks_per_question_true_false;
                            StudentTestDetail::where('id',$student_test_detail_row->id)->update([
                                'answer_status' => 'incorrect',
                            ]);
                        }
                    } elseif($student_test_detail_row->questiontype=='passage') {
                        $total_passage_questions = count($student_test_detail_row->student_test_detail_questions);
                        $marks_per_question = $student_test->positive_marks_per_question_passage;
                        $negative_marks_per_question = $student_test->negative_marks_per_question_passage;
                        $marks_per_question_passage = round($marks_per_question/$total_passage_questions,2);
                        $negative_marks_per_question_passage = round($negative_marks_per_question/$total_passage_questions,2);
                        if($student_test_detail_row->passagequestiontype=='true_false') {
                            if(isset($student_test_detail_row->student_test_detail_questions) && count($student_test_detail_row->student_test_detail_questions)>0) {
                                foreach($student_test_detail_row->student_test_detail_questions as $student_test_detail_question) {
                                    if($student_test_detail_question->answer == $student_test_detail_question->answergiven) {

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

                                        $total_correct_marks += $marks_per_question_passage;

                                        StudentTestDetailQuestion::where('id',$student_test_detail_question->id)->update([
                                            'marks' => $marks_per_question_passage,
                                        ]);
                                    } else {
                                        $total_incorrect_marks += $negative_marks_per_question_passage;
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
                                    'answer_status' => 'incorrect',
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
            if($student_test->number_of_questions_passage > 0 || $student_test->number_of_questions_reasoning > 0) {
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
            $start_time = Carbon::createFromFormat('Y-m-d H:s:i',$student_test->start_time);
            $end_time = Carbon::createFromFormat('Y-m-d H:s:i', now());
            $diff_in_minutes = $start_time->diffInMinutes($end_time);
            StudentTest::where('id',$student_test->id)->where('student_id',$student->id)->update([
                'end_time' => $end_time,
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
            
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail();
            return view('front.thank-you-result')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_test' => $student_test,
            ]);
        } catch (\Exception $ex) {
              die($ex->getMessage()."-".$ex->getLine());
            return redirect(route('student-orders'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function studentResult($test_uuid)
    {
        try{
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail();
            return view('front.student-result')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_test' => $student_test,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('student-orders'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function downloadStudentResultPDF($test_uuid)
    {
        try{
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail();
            // $student = Student::findOrFail(Auth::guard('student')->user()->id);
            // $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail();
            $pdf = PDF::loadView('front.print-student-result', [
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_test' => $student_test,
            ])->setOptions(['defaultFont' => 'sans-serif']);
            return $pdf->download('student-result.pdf');
        } catch (\Exception $ex) {
            return redirect(route('student-orders'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    public function testSolution($test_uuid)
    {
        try{
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail();
            return view('front.test-solution')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_test' => $student_test,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function downloadStudentTestSolutionPDF($test_uuid)
    {
        try{
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail(); 
            $pdf = PDF::loadView('front.print-test-solution', [
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_test' => $student_test,
            ]);
            return $pdf->download('test-solution.pdf');
        } catch (\Exception $ex) {
            dd($ex);

        }
    }

    public function myPremiumTests()
    {
        try{
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package_tests = StudentPackageTest::where('student_id',$student->id)
            ->where('purchasing_type','package_wise')->get();
            $student_single_tests = StudentPackageTest::where('student_id',$student->id)
            ->where('purchasing_type','single_paper')->get();
            return view('front.student.my-premium-test')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_package_tests' => $student_package_tests,
                'student_single_tests' => $student_single_tests,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function viewTest($test_uuid)
    {
        try{
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_test = StudentTest::where('test_uuid',$test_uuid)->where('student_id',$student->id)->where('test_status','submitted')->firstOrFail();
            return view('front.student.view-test')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_test' => $student_test,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function attemptFreeTest(Request $request)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $test = Test::where('id',$request->test_id)->where('status','active')->firstOrFail();
            $studentPackageDetailTestsData = array(
                'student_id' => $student->id,
                'studentpackage_id' => Null,
                'studentpackagedetail_id' => Null,
                'test_language' => $test->testlanguage,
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
                'result_date_time' => $test->resultdatetime,
                'test_solution_url' => $test->testsolutionurl,
                'test_result_system' => $test->testresultsystem,
                'testmode' => $test->testmode,
                'cost' => $test->cost,
                'discount' => $test->discount,
                'cost_after_discount' => $test->cost_after_discount,
                'pdf_cost' => $test->pdf_cost,
                'pdf' => $test->generate_pdf,
                'security_mode' => $test->securitymode,
                'question_shuffling' => $test->questionshuffling,
                're_attempt_allowed' => $test->reattempt,
                're_attempt_number' => $test->reattemptnumber,
                'calculator_allowed' => $test->calculatorallowed,
                'equation_from_browser' => $test->equationfrombrowser,
                'has_negative_marks' => $test->has_negative_marks,
                'question_type_mcq' => $test->question_type_mcq,
                'number_of_questions_mcq' => $test->number_of_questions_mcq,
                'positive_marks_per_question_mcq' => $test->positive_marks_per_question_mcq,
                'negative_marks_per_question_mcq' => $test->negative_marks_per_question_mcq,
                'question_type_mca' => $test->question_type_mca,
                'number_of_questions_mca' => $test->number_of_questions_mca,
                'positive_marks_per_question_mca' => $test->positive_marks_per_question_mca,
                'negative_marks_per_question_mca' => $test->negative_marks_per_question_mca,
                'question_type_digit_numeric' => $test->question_type_digit_numeric,
                'number_of_questions_digit_numeric' => $test->number_of_questions_digit_numeric,
                'positive_marks_per_question_digit_numeric' => $test->positive_marks_per_question_digit_numeric,
                'negative_marks_per_question_digit_numeric' => $test->negative_marks_per_question_digit_numeric,
                'question_type_passage' => $test->question_type_passage,
                'number_of_questions_passage' => $test->number_of_questions_passage,
                'positive_marks_per_question_passage' => $test->positive_marks_per_question_passage,
                'negative_marks_per_question_passage' => $test->negative_marks_per_question_passage,
                'question_type_reasoning' => $test->question_type_reasoning,
                'number_of_questions_reasoning' => $test->number_of_questions_reasoning,
                'positive_marks_per_question_reasoning' => $test->positive_marks_per_question_reasoning,
                'negative_marks_per_question_reasoning' => $test->negative_marks_per_question_reasoning,
                'question_type_true_false' => $test->question_type_true_false,
                'number_of_questions_true_false' => $test->number_of_questions_true_false,
                'positive_marks_per_question_true_false' => $test->positive_marks_per_question_true_false,
                'negative_marks_per_question_true_false' => $test->negative_marks_per_question_true_false,
                'purchasing_type' => 'free_test',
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
            $question_ids = Testdetail::where('test_id',$test->id)->pluck('question_id')->toArray();
            $questions = Question::whereIn('id',$question_ids)->get();
            if(isset($questions) && count($questions)>0) {
                foreach($questions as $question) {
                    StudentPackageTestQuestion::create([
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
                        'haveinstruction' => $question->haveinstruction,
                        'haveoptione' => $question->haveoptione,
                        'havesolution' => $question->havesolution,
                        'havepassage' => $question->havepassage,
                        'questiontype' => $question->questiontype,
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
                        'optiona' => $question->optiona,
                        'optionb' => $question->optionb,
                        'optionc' => $question->optionc,
                        'optiond' => $question->optiond,
                        'optione' => $question->optione,
                        'solution' => $question->solution,
                        'passagequestiontype' => $question->passagequestiontype,
                        'answer_format' => $question->answer_format,
                        'has_year' => $question->has_year,
                        'year' => $question->year,
                        'question_id' => $question->question_id,
                    ]);
                }
            }
            DB::commit();
            return redirect(route('my-free-tests'));
        }   catch(\Exception $ex) {
            DB::rollback();
        }
    }

    public function myFreeTests()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_free_tests = StudentPackageTest::where('student_id',$student->id)
            ->where('purchasing_type','free_test')->get();
            return view('front.student.my-free-test')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_free_tests' => $student_free_tests,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function viewExam()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            return view('front.view-exam')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function walletSummary()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            return view('front.wallet-summary')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function proceedAddMoneyToWallet(Request $request)
    {
        $request->validate([
            'amount' => 'required|gt:0', 
        ]);
        try {
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $razor_pay_key = ApiKey::where('id',4)->firstOrFail();
            $amount = round($request->amount,2);
            $razorPaymentOption = array(
                'amount' => $amount * 100,
                'currency' => 'INR',
                'notes'=> array('key1'=> 'value3','key2'=> 'value2')
            );
            $api = new Api($razor_pay_key->client_key,$razor_pay_key->secret_key);
            $razorPaymentData = $api->order->create($razorPaymentOption);
            $payu_money_key = ApiKey::where('id',5)->firstOrFail();
            $payu_txn_id = Str::uuid();
            $payu_money_pinfo = 'walletPayment';
            $payu_money_hash = hash('sha512', $payu_money_key->client_key.'|'.$payu_txn_id.'|'.$amount.'|'.$payu_money_pinfo.'|'.$student->name.'|'.$student->email.'|||||'.$student->id.'||||||'.$payu_money_key->secret_key);
            return view('front.add-money-to-wallet')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'razor_pay_key' => $razor_pay_key,
                'amount' => $amount,
                'razorPaymentData' => $razorPaymentData,
                'payu_money_key' => $payu_money_key,
                'payu_txn_id' => $payu_txn_id,
                'payu_money_pinfo' => $payu_money_pinfo,
                'payu_money_hash' => $payu_money_hash,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function addToWallet(Request $request)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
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
                if($request->filled('key')) {
                    $key = $request->key;
                    $salt = $request->salt;
                    $txnid = $request->txnid;
                    $amount = $request->amount;
                    $productInfo = $request->productinfo;
                    $firstname = $request->firstname;
                    $email = $request->email;
                    $udf5 = $request->udf5;
                    $mihpayid = $request->mihpayid;
                    $status = $request->status;
                    $resphash = $request->hash;
                    //Calculate response hash to verify	
                    $keyString 	  		=  	$key.'|'.$txnid.'|'.$amount.'|'.$productInfo.'|'.$firstname.'|'.$email.'|||||'.$udf5.'|||||';
                    $keyArray 	  		= 	explode("|",$keyString);
                    $reverseKeyArray 	= 	array_reverse($keyArray);
                    $reverseKeyString	=	implode("|",$reverseKeyArray);
                    $CalcHashString 	= 	strtolower(hash('sha512', $salt.'|'.$status.'|'.$reverseKeyString));
                    // if ($status == 'success'  && $resphash == $CalcHashString) {
                    if ($status == 'success') {
                        $msg = "Transaction Successful and Hash Verified...";
                        //Do success order processing here...
                        $data = array(
                            'student_id' => $student->id,
                            'wallet_amount_before_transaction' => $student->wallet_amount,
                            'wallet_amount_after_transaction' => $student->wallet_amount + $request->amount,
                            'amount' => $amount,
                            'transaction_type' => 'credit',
                            'payment_method' => 'Online',
                            'transaction_number' => $txnid,
                            'transaction_detail' => json_encode($request->all()),
                            'remark' => 'Add Fund to Wallet',
                            'transaction_status' => 'success',
                            'transaction_approved' => 'yes',
                        );
                        StudentWalletHistory::create($data);
                        $student->update([
                            'wallet_amount' => $student->wallet_amount + $request->amount
                        ]);
                        $pageData = array(
                            'transaction_number' => $txnid,
                            'transaction_status' => 'success',
                        );
                        $mobile_message_template = MobileMessageTemplate::where('id',3)->where('status','active')->first();
                        if($mobile_message_template) {
                            
                        }
                        $email_template = EmailTemplate::where('id',3)->where('status','active')->first();
                        if($email_template) {
            
                        }
                    } else {
                        //tampered or failed
                        DB::rollback();
                        $msg = "Payment failed for Hash not verified...";
                        return redirect(route('wallet-summary'))->with('error',$msg);
                    } 
                }
            }
            DB::commit();
            return redirect(route('wallet-confirmation',$pageData))->with('success','Successfull');
        } catch (\Exception $ex) {
            DB::rollback();
            dd($ex->getMessage());
        }
    }

    public function walletConfirmation(Request $request)
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $transaction_data = array(
            'transaction_number' => $request->transaction_number,
            'transaction_status' => $request->transaction_status,
        );
        return view('front.wallet-confirmation')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'transaction_data' => $transaction_data,
        ]);
    }

    public function teacherOnCallPackage()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $boards = Board::where('status','active')->get();
        $universities = University::where('status','active')->get();
        return view('front.teacher-on-call.teacher-on-call-package')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'exam_categories' => $exam_categories,
            'boards' => $boards,
            'universities' => $universities,
        ]);
    }

    public function fetchTeacherOnCallPackage(Request $request)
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
                    "html" => view('front.teacher-on-call.ajax.package-list')->with([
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

    public function submitTeacherOnCall(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'package' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $teacher_on_call_package = TeacherOnCallPackage::findOrFail($request->package);
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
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

    public function teacherOnCallPaymentSummary($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end

            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('order_number',$order_number)->where('order_status','pending')->where('payment_status','pending')->firstOrFail();
            return view('front.teacher-on-call.teacher-on-call-payment-summary')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
                'student' => $student,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function deleteTeacherOnCallCart($id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$id)->where('student_id',$student->id)->firstOrFail();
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
                    $student = Student::findOrFail(Auth::guard('student')->user()->id);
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

    public function submitOnlinePaymentTeacherOnCallPackage(Request $request,$id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$id)->where('student_id',$student->id)->firstOrFail();
            if($request->has('razorpay_payment_id')) {
                $razorpay_payment_id = $request->razorpay_payment_id;
                $razorpay_order_id = $request->razorpay_order_id;
                $razorpay_signature = $request->razorpay_signature;
                $transaction_number = $razorpay_order_id;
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
                                'transaction_number' => $tracking_id,
                                'transaction_detail' => json_encode($decryptValues),
                                'order_activation_date' => now(),
                                'order_payment_date' => now()
                            ]);
                        
                        DB::commit();
                        return redirect(route('teacher-on-call-payment-confirmation',$tracking_id));
                	 		
                	}
                	else if($order_status==="Aborted")
                	{

                	     
                	     return redirect()->url('payment')->with('alert', $message);	
                	}
                	else if($order_status==="Failure")
                	{
                	   return redirect()->url('payment')->with('alert', $message);
                	}
                	else
                	{
                	    return redirect()->url('payment')->with('alert', $message);
                	
                	}
            } else {
                if($request->filled('key')) {
                    $key = $request->key;
                    $salt = $request->salt;
                    $txnid = $request->txnid;
                    $amount = $request->amount;
                    $productInfo = $request->productinfo;
                    $firstname = $request->firstname;
                    $email = $request->email;
                    $udf5 = $request->udf5;
                    $mihpayid = $request->mihpayid;
                    $status = $request->status;
                    $resphash = $request->hash;
                    //Calculate response hash to verify	
                    $keyString 	  		=  	$key.'|'.$txnid.'|'.$amount.'|'.$productInfo.'|'.$firstname.'|'.$email.'|||||'.$udf5.'|||||';
                    $keyArray 	  		= 	explode("|",$keyString);
                    $reverseKeyArray 	= 	array_reverse($keyArray);
                    $reverseKeyString	=	implode("|",$reverseKeyArray);
                    $CalcHashString 	= 	strtolower(hash('sha512', $salt.'|'.$status.'|'.$reverseKeyString));
                    // if ($status == 'success'  && $resphash == $CalcHashString) {
                    if ($status == 'success') {
                        $student_teacher_on_call_package->update([
                            'payment_status' => 'paid',
                            'order_status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $txnid,
                            'transaction_detail' => json_encode($request->all()),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        DB::commit();
                        return redirect(route('teacher-on-call-payment-confirmation',$txnid));
                    } else {
                        DB::rollback();
                        //tampered or failed
                        $msg = "Payment failed for Hasn not verified...";
                        return redirect(route('/'))->with('error',$msg);
                    } 
                }
            }
        } catch(\Exception $ex) {
            DB::rollback();
        }
    }

    public function submitPaymentTeacherOnCallPackage(Request $request,$id)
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
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$id)->where('student_id',$student->id)->firstOrFail();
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
                    }
                } else if ($payment_method == 'online') {
                    $data['online_payment_mode'] = $request->online_payment_mode;
                    $data['payment_status'] = 'pending';
                    $data['order_status'] = 'pending';
                    $data['payment_approved'] = 'no';
                    $data['transaction_detail'] = Null;
                    $data['order_activation_date'] = Null;
                    $data['order_payment_date'] = Null;
                }
                $student_teacher_on_call_package->update($data);
                if($payment_method == 'wallet') {
                    $mobile_message_template = MobileMessageTemplate::where('id',4)->where('status','active')->first();
                    if($mobile_message_template) {
                        
                    }
                    $email_template = EmailTemplate::where('id',4)->where('status','active')->first();
                    if($email_template) {
    
                    }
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
                    } elseif($request->online_payment_mode == 'payumoney') {
                        $amount = round($order_cost_after_gst,2);
                        $payu_money_key = ApiKey::where('id',5)->firstOrFail();
                        $payu_txn_id = Str::uuid();
                        $payu_money_pinfo = 'CartPayment';
                        $payu_money_hash = hash('sha512', $payu_money_key->client_key.'|'.$payu_txn_id.'|'.$amount.'|'.$payu_money_pinfo.'|'.$student->name.'|'.$student->email.'|||||'.$student_teacher_on_call_package->order_number.'||||||'.$payu_money_key->secret_key);
                        DB::commit();
                        return response()->json([
                            'success' => true,
                            'order_number' => $student_teacher_on_call_package->order_number,
                            'payment_method' => 'payumoney',
                            'key' => $payu_money_key->client_key,
                            'amount' => $amount,
                            'txnid' => $payu_txn_id,
                            'hash' => $payu_money_hash,
                            'name' => $student->name,
                            'email' => $student->email,
                            'mobile' => $student->contact,
                            'udf5' => $student_teacher_on_call_package->order_number,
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
                                "order_id" => $student_teacher_on_call_package->order_number,
                                "amount" => $amount, 
                                "currency" => "INR",
                                "redirect_url" => url('/submit-online-payment-teacher-on-call-package/'.$student_teacher_on_call_package->id),
                                "cancel_url" => url('/submit-online-payment-teacher-on-call-package/'.$student_teacher_on_call_package->id),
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

    public function teacherOnCallPaymentConfirmation($transaction_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end

            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('transaction_number',$transaction_number)->where('student_id',$student->id)->firstOrFail();
            return view('front.teacher-on-call.teacher-on-call-payment-confirmation')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherOnCallSelection($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->where('order_status','active')->where('payment_status','paid')->where('payment_approved','yes')->firstOrFail();
            $teachers = Teacher::where('status','active')->get();
            return view('front.teacher-on-call.teacher-on-call-selection')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
                'teachers' => $teachers,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('/'))->with('error','Not Allowed');
        }
    }

    public function studentPackageTeachers($order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $teachers = Teacher::whereHas('teacher_live_counselling_details',function(Builder $query) use($student_teacher_on_call_package){
                if($student_teacher_on_call_package->exam_type == 'course_wise') {
                    $query->where('university_id',$student_teacher_on_call_package->university_id)->where('course_id',$student_teacher_on_call_package->course_id)->where('semester_id',$student_teacher_on_call_package->semester_id);
                }
                if($student_teacher_on_call_package->exam_type == 'board_wise') {
                    $query->where('board_id',$student_teacher_on_call_package->board_id)->where('grade_id',$student_teacher_on_call_package->grade_id);
                }
                if($student_teacher_on_call_package->exam_type == 'category_wise') {
                    $query->where('exam_category_id',$student_teacher_on_call_package->exam_category_id);
                }
            })->where('status','active')->get();
            foreach($teachers as $teacher) { 
                
                $student_teacher_on_call_live_streaming_minutes = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('teacher_id',$teacher->id)->where('student_teacher_on_call_package_id',$student_teacher_on_call_package->id)->get()->SUM('total_in_minutes');
                $teacher->total_in_minutes = $student_teacher_on_call_live_streaming_minutes;
                if($student_teacher_on_call_package->exam_type == 'course_wise') {
                    $teacher_live_counselling_subject_ids = TeacherLiveCounsellingDetail::where('university_id',$student_teacher_on_call_package->university_id)->where('course_id',$student_teacher_on_call_package->course_id)->where('semester_id',$student_teacher_on_call_package->semester_id)->where('teacher_id',$teacher->id)->pluck('subject_id')->toArray();
                } elseif($student_teacher_on_call_package->exam_type == 'board_wise') {
                    $teacher_live_counselling_subject_ids = TeacherLiveCounsellingDetail::where('board_id',$student_teacher_on_call_package->board_id)->where('grade_id',$student_teacher_on_call_package->grade_id)->where('teacher_id',$teacher->id)->pluck('subject_id')->toArray();
                } elseif($student_teacher_on_call_package->exam_type == 'category_wise') {
                    $teacher_live_counselling_subject_ids = TeacherLiveCounsellingDetail::where('exam_category_id',$student_teacher_on_call_package->exam_category_id)->where('teacher_id',$teacher->id)->pluck('subject_id')->toArray();
                }
                 
                $subject_names = Subject::whereIn('id',$teacher_live_counselling_subject_ids)->pluck('name')->toArray();
                $teacher->subject_name = implode(',',$subject_names);
                $teacher_on_call_rating = TeacherOnCallReview::where('teacher_id',$teacher->id)->get()->AVG('teacher_rating');
                $teacher->rating = $teacher_on_call_rating;
            }
            return response()->json([
                'teachers' => TeacherResource::collection($teachers),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function placeCall(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$request->teacher)->where('teacher_on_call_status','online')->where('call_status','available')->firstOrFail();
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

    public function liveStream($live_stream_order_number)
    {
        try {
            
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            return view('front.teacher-on-call.live-streaming')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
                'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                'teacher' => $teacher,
            ]);
            // return view('front.teacher-on-call.live-streaming-test');
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function generateAgoraToken($live_streaming_id,$uid)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$live_streaming_id)->firstOrFail();
            if($student_teacher_on_call_live_streaming->start_time) {
                return response()->json([
                    'success' => false,
                ]);
            } else {
                $appID = env('AGORA_APP_ID');
                $appCertificate = env('AGORA_APP_CERTIFICATE');
                $channelName = $live_streaming_id;
                $user = $uid;
                $role = RtcTokenBuilder::RolePublisher;
                $expireTimeInSeconds = 3600;
                $currentTimestamp = now()->getTimestamp();
                $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;
                $token = RtcTokenBuilder::buildTokenWithUserAccount($appID, $appCertificate, $channelName, $user, $role, $privilegeExpiredTs);
        
                $student_teacher_on_call_live_streaming->update([
                    'start_time' => now(),
                ]);

                return response()->json([
                    'success' => true,
                    'token' => $token,
                ]);
            }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }

    public function startVideoCall($student_teacher_on_call_live_streaming_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            // Send Event to teacher
            $student_teacher_on_call_live_streaming->update([
                'start_time' => now(),
            ]);
            broadcast(new MakeAgoraCall($student_teacher_on_call_live_streaming))->toOthers();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function endVideoCall(Request $request,$student_teacher_on_call_live_streaming_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            if($student_teacher_on_call_live_streaming->call_status != 'completed') {
                $startTime = Carbon::parse($student_teacher_on_call_live_streaming->start_time);
                $endTime = now();
                $total_in_seconds = $endTime->diffInSeconds($startTime);
                $total_in_minutes = ($endTime->diffInMinutes($startTime) > 0) ? $endTime->diffInMinutes($startTime) : 1;
                if($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_minute') {
                    $teacher_remuneration_amount_payable = $total_in_minutes * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
                } elseif($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_hour') {
                    $teacher_remuneration_amount_payable = ($total_in_minutes/60) * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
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

            $mobile_message_template = MobileMessageTemplate::where('id',5)->where('status','active')->first();
            if($mobile_message_template) {
                
            }
            $email_template = EmailTemplate::where('id',5)->where('status','active')->first();
            if($email_template) {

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

    public function liveStreamMessages($student_teacher_on_call_live_streaming_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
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

    public function addLiveStreamMessage(Request $request,$student_teacher_on_call_live_streaming_id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'message' => 'required',
            'attachment' => 'nullable',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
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

    public function myTeacherOnCall()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end

            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_orders = StudentTeacherOnCallPackage::where('student_id',$student->id)->get();
            return view('front.teacher-on-call.teacher-on-call')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_orders' => $student_orders,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherOnCallHistory($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end

            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $student_teacher_on_call_live_streamings = StudentTeacherOnCallLiveStreaming::latest()->where('student_id',$student->id)->where('student_teacher_on_call_package_id',$student_teacher_on_call_package->id)->get();
            return view('front.teacher-on-call.teacher-on-call-history')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_teacher_on_call_package' => $student_teacher_on_call_package,
                'student_teacher_on_call_live_streamings' => $student_teacher_on_call_live_streamings,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherOnCallHistoryDetail($live_stream_order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end

            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();

            $student_teacher_on_call_live_streaming_messages= StudentTeacherOnCallLiveStreamingMessage::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();
            $student_teacher_on_call_live_streaming_message_files= StudentTeacherOnCallLiveStreamingMessage::whereNotNull('attachment')->where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->get();

            return view('front.teacher-on-call.teacher-on-call-history-detail')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                'student_teacher_on_call_live_streaming_messages' => $student_teacher_on_call_live_streaming_messages,
                'student_teacher_on_call_live_streaming_message_files' => $student_teacher_on_call_live_streaming_message_files,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherOnCallInvoice($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $admin = User::where('id',2)->firstOrFail();
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_order = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            return view('front.teacher-on-call.teacher-on-call-invoice')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'admin' => $admin,
                'student' => $student,
                'student_order' => $student_order,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchStudentTeacherOnCallPackageDetail($id)
    {
        try{
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_order = StudentTeacherOnCallPackage::where('student_id',$student->id)->where('id',$id)->firstOrFail();
            return response()->json([
                "success" => true,
                "html" => view('front.teacher-on-call.ajax.package-detail')->with([
                    'student_order' => $student_order
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function mySupport()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $tickets = StudentSupportTicket::where('student_id',$student->id)->get();
            return view('front.student.my-support')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'tickets' => $tickets,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function generateTicketModal()
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $packages = Studentpackage::where('student_id',$student->id)->get();
            $wallet_histories = StudentWalletHistory::where('student_id',$student->id)->get();
            $student_tests = StudentTest::where('student_id',$student->id)->get();
            return response()->json([
                "success" => true,
                "html" => view('front.student.ajax.generate-ticket')->with([
                    'student' => $student,
                    'packages' => $packages,
                    'wallet_histories' => $wallet_histories,
                    'student_tests' => $student_tests,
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

    public function generateTicket(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'subject' => 'required',
            'package_order_number' => 'required_if:subject,order_related',
            'package_transaction_number' => 'required_if:subject,payment_related',
            'wallet_transaction_number' => 'required_if:subject,wallet_related',
            'student_test_number' => 'required_if:subject,test_related',
            'topic' => 'required',
            'other_topic' => 'required_if:topic,other',
            'message' => 'required',
            'attachment' => 'nullable',
            'priority' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                while(true) {
                    $ticket_number = 'TKT-'.random_int(100000, 999999);
                    if (!StudentSupportTicket::where('ticket_number',$ticket_number)->exists()) {
                        break;
                    }
                }
                $data = array(
                    'student_id' => $student->id,
                    'ticket_number' => $ticket_number,
                    'subject' => $request->subject,
                    'studentpackage_id' => $request->package_order_number,
                    'studentpackage_id' => $request->package_transaction_number,
                    'student_wallet_history_id' => $request->wallet_transaction_number,
                    'student_test_id' => $request->student_test_number,
                    'support_topic_id' => ($request->topic == 'other') ? Null : $request->topic,
                    'other_topic' => $request->other_topic,
                    'message' => $request->message,
                    'priority' => $request->priority,
                    'status' => 'open',
                );
                if($request->hasFile('attachment')) {
                    $data['attachment'] = $request->attachment->store('student/'.$student->registration_number.'/support');
                }
                StudentSupportTicket::create($data);
                DB::commit();
                return response()->json([
                    'success' => true,
                ]);
                return response()->json([
                    'success' => true,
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

    public function mySupportChat($ticket_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end

            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $ticket = StudentSupportTicket::where('student_id',$student->id)->where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id',$ticket->id)->get();
            return view('front.student.my-support-chat')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'ticket' => $ticket,
                'ticket_messages' => $ticket_messages,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function studentSupportTicketMessages($ticket_number)
    {
        try {
            $ticket = StudentSupportTicket::where('ticket_number',$ticket_number)->firstOrFail();
            $ticket_messages = StudentSupportTicketMessage::where('student_support_ticket_id',$ticket->id)->get();
            return response()->json([
                'ticket_messages' => StudentSupportTicketMessageResource::collection($ticket_messages),
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function addMessageToTicket(Request $request,$ticket_number)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'message' => 'required',
            'attachment' => 'nullable',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $ticket = StudentSupportTicket::where('student_id',$student->id)->where('ticket_number',$ticket_number)->firstOrFail();
                $data = array(
                    'student_support_ticket_id' => $ticket->id,
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'message' => $request->message,
                );
                if($request->hasFile('attachment')) {
                    $data['attachment'] = $request->attachment->store('student/'.$student->registration_number.'/support-message/'.$ticket->ticket_number);
                }
                $ticket->update([
                    'status' => 'open'
                ]);
                $studentSupportTicketMessage = StudentSupportTicketMessage::create($data);
                broadcast(new NewChatMessage($studentSupportTicketMessage))->toOthers();
                DB::commit();
                return response()->json([
                    'success' => true,
                    'ticket_message' => new StudentSupportTicketMessageResource($studentSupportTicketMessage),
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

    public function referandearn()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $total_referral_amount_earned = 0;
            $refer_url = URL::to("/").'?r='.$student->referral_code;
            return view('front.refer-and-earn')->with([
                'states'=>$states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'total_referral_amount_earned' => $total_referral_amount_earned,
                'refer_url' => $refer_url,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function myReferral()
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->whereHas('exam_categories',function(Builder $query) {
                $query->where('status','active')->whereNull('parent_id');
            })->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $total_referrals = Student::where('referred_by',$student->referral_code)->get();
            $total_referral_amount_earned = 0;
            $refer_url = URL::to("/").'?r='.$student->referral_code;
            return view('front.student-referral')->with([
                'states'=>$states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'total_referrals' => $total_referrals,
                'total_referral_amount_earned' => $total_referral_amount_earned,
                'refer_url' => $refer_url,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function joinOurTeam()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        return view('front.join-our-team')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
        ]);
    }

    public function submitJoinOurTeam(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required',
            'email' => 'required|email',
            'mobile_number' => 'required|digits:10',
            'gender' => 'required',
            'date_of_birth' => 'required',
            'qualification' => 'required',
            'experience' => 'required',
            'resume' => 'required|file:mimes:pdf|max:2048',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required'
        ]);
        if($validator->passes()) {
            try {
                JoinTeam::create([
                    'full_name' => $request->full_name,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'gender' => $request->gender,
                    'date_of_birth' => $request->date_of_birth,
                    'qualification' => $request->qualification,
                    'experience' => $request->experience,
                    'resume' => $request->resume->store('resume'),
                    'address' => $request->address,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                ]);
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
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function bookDemo()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end

        $book_demo_content = BookDemoContent::first();
        return view('front.book-demo')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,

            'book_demo_content' => $book_demo_content,
        ]);
    }
    
    public function submitBookDemo(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required',
            'email' => 'required|email',
            'mobile_number' => 'required|digits:10',
            'exam_type' => 'required',
            'feature' => 'required',
            'address' => 'required',
            'state' => 'required',
            'city' => 'required'
        ]);
        if($validator->passes()) {
            try {
                BookDemo::create([
                    'full_name' => $request->full_name,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'exam_type' => $request->exam_type,
                    'feature' => $request->feature,
                    'address' => $request->address,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                ]);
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
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
    }

    public function ourTeam()
    {
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();

        $team_categories = TeamCategory::whereHas('teams',function(Builder $query) {
            $query->where('status','active');
        })->where('status','active')->get();
        return view('front.our-team')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'team_categories' => $team_categories
        ]);
    }

    public function helpCentre()
    {
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();

        $help_centres = HelpCentre::where('status','active')->get();
        $help_centre_information = HelpCentreInformation::first();
        return view('front.help-centre')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,

            'help_centres' => $help_centres,
            'help_centre_information' => $help_centre_information,
        ]);
    }
    public function makenotes()
    {
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        $notes = StudentNote::where('student_id',Auth::guard('student')->user()->id)->paginate(10);
        $help_centres = HelpCentre::where('status','active')->get();
        $help_centre_information = HelpCentreInformation::first();
        return view('front.makenotes')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'notes' => $notes,
            'help_centres' => $help_centres,
            'help_centre_information' => $help_centre_information,
        ]);
    }
    public function addnotes()
    {
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        $help_centres = HelpCentre::where('status','active')->get();
        $help_centre_information = HelpCentreInformation::first();
        return view('front.addnotes')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'help_centres' => $help_centres,
            'help_centre_information' => $help_centre_information,
        ]);
    }
    public function editnotes($id)
    {
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        $note = StudentNote::where('student_id',Auth::guard('student')->user()->id)->where('id',decrypt($id))->first();
        $help_centres = HelpCentre::where('status','active')->get();
        $help_centre_information = HelpCentreInformation::first();
        return view('front.editnotes')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'note' => $note,
            'help_centres' => $help_centres,
            'help_centre_information' => $help_centre_information,
        ]);
    }
    public function viewnotes($id)
    {
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        $note = StudentNote::where('student_id',Auth::guard('student')->user()->id)->where('id',decrypt($id))->first();
        $help_centres = HelpCentre::where('status','active')->get();
        $help_centre_information = HelpCentreInformation::first();
        return view('front.viewnotes')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'note' => $note,
            'help_centres' => $help_centres,
            'help_centre_information' => $help_centre_information,
        ]);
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
        $requestData['student_id'] = Auth::guard('student')->user()->id;
        // StudentNote::updateOrCreate(['id'=>decrypt($request->id),$requestData]);
        if(isset($request->id)){
            StudentNote::find(decrypt($request->id))->update($requestData);
        }else{
            StudentNote::updateOrCreate(['title'=>$request->title],$requestData);
        }
        
        return response()->json([
                    'success' => true,
                    'message' => isset($request->id) ? "Added Successfully!" :"Updated Successfully!",
                    
                ]);
    }
    public function deletenotes($id){
        $note = StudentNote::where('student_id',Auth::guard('student')->user()->id)->where('id',decrypt($id))->delete();
        return redirect()->back()->with('success','Deleted Successfully!');
    }
     public function submitpageview(Request $request)
    {
        $requestData = $request->all();
        $validator = Validator::make($requestData, [
            'resource_id' => 'required',
            'type' => 'required',
        ]);
        if($validator->passes()) {
            try {
                $requestData['student_id'] = Auth::guard('student')->user()->id;
                $requestData['date'] = date('Y-m-d');
                $freeresource = \App\FreeResourceModal::first();
                $todaytotalview = \App\TrainingResourceUserDownloadModal::where('student_id',$requestData['student_id'])->where('type',$requestData['type'])->where('date',date('Y-m-d'))->count();
                $totalview = \App\TrainingResourceUserDownloadModal::where('student_id',$requestData['student_id'])->where('type',$requestData['type'])->count();
                $membershipuser = \App\TrainingResourceMemberShipUserModal::where('student_id',Auth::guard('student')->user()->id)->where('validity_till','>=',date('Y-m-d'))->first();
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
                if($limtviewt <= $totalview){
                    return response()->json([
                    'success' => false,
                    'message' => 'You Exceeds Maximum limit for download or view',
                ]); 
                }
                $limtview = 0;
                if($membershipuser){
                    if($request->type=="paid"){
                        $limtview = $membershipuser->package_per_day_max;
                    }else{
                        $limtview = $freeresource->paid_user_per_day_download_limit;
                    }
                }else{
                    $limtview = $freeresource->free_user_per_day_download_limit;
                }
                if($limtview > $todaytotalview){
                    \App\TrainingResourceUserDownloadModal::create($requestData);
                $resource = \App\TrainingResource::where('id',$request->resource_id)->first();
                
                return response()->json([
                    'success' => true,
                    'pdf' => asset('').'storage/'.$resource->pdf,
                    'video' => 'https://www.youtube.com/embed/'.$resource->video,
                ]);
                }else{
                   return response()->json([
                    'success' => false,
                    'message' => 'You Exceeds Maximum limit today for download or view',
                ]); 
                }
            } catch (\Exception $ex) {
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
    public function paymentmembership(Request $request)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $membership = \App\MemberShipResourceModal::findOrFail(decrypt($request->package_id));
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $membership->price;
            $gst_setting = GstSetting::first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'CGST + SGST';
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'IGST';
            }
            // if($student_carts->count() == 0) {
            //     return redirect(route('/'))->with('error','Cart Empty');
            // }
            return view('front.paymentmembership')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'membership' => $membership,
                // 'student_carts' => $student_carts,
                'gst_setting' => $gst_setting,
                'admin' => $admin,
                'total_gst_percentage' => round($total_gst_percentage,2),
                'total_gst_amount' => round($total_gst_amount,2),
                'final_amount' => round($final_amount,2),
                'gst_type' => $gst_type,
            ]);
        } catch (\Exception $ex) {

        }
    }
    
    public function submitOrderOnlinePaymentmembership(Request $request){
      DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            if($request->has('razorpay_payment_id')) {
                $package = \App\TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = $request->online_payment_mode;
                if($online_payment_mode == 'razorpay') {
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $transaction_number = $razorpay_order_id;
                    $payment_detail = array(
                        'razorpay_payment_id' => $razorpay_payment_id,
                        'razorpay_order_id' => $razorpay_order_id,
                        'razorpay_signature' => $razorpay_signature
                    );
                }
                $package->update([
                    'online_payment_mode' => $online_payment_mode,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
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
                	    $package = \App\TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $tracking_id,
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        DB::commit();
                	    return redirect(route('invoicemembership',$order_id));		
                	}
                	else if($order_status==="Aborted")
                	{

                	     
                	     return redirect()->url('paymentmembership')->with('alert', $message);	
                	}
                	else if($order_status==="Failure")
                	{
                	   return redirect()->url('paymentmembership')->with('alert', $message);
                	}
                	else
                	{
                	    return redirect()->url('paymentmembership')->with('alert', $message);
                	
                	}
            }else {
                if($request->filled('key')) {
                    $key = $request->key;
                    $salt = $request->salt;
                    $txnid = $request->txnid;
                    $amount = $request->amount;
                    $productInfo = $request->productinfo;
                    $firstname = $request->firstname;
                    $email = $request->email;
                    $udf5 = $request->udf5;
                    $mihpayid = $request->mihpayid;
                    $status = $request->status;
                    $resphash = $request->hash;
                    //Calculate response hash to verify	
                    $keyString 	  		=  	$key.'|'.$txnid.'|'.$amount.'|'.$productInfo.'|'.$firstname.'|'.$email.'|||||'.$udf5.'|||||';
                    $keyArray 	  		= 	explode("|",$keyString);
                    $reverseKeyArray 	= 	array_reverse($keyArray);
                    $reverseKeyString	=	implode("|",$reverseKeyArray);
                    $CalcHashString 	= 	strtolower(hash('sha512', $salt.'|'.$status.'|'.$reverseKeyString));
                    // if ($status == 'success'  && $resphash == $CalcHashString) {
                    if ($status == 'success') {
                        $package = \App\TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('order_number',$udf5)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'payumoney',
                            'payment_status' => 'paid',
                            'order_status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $txnid,
                            'transaction_detail' => json_encode($request->all()),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        
                        DB::commit();
                        return redirect(route('invoicemembership',$udf5));
                    }
                    else {
                        //tampered or failed
                        $msg = "Payment failed for Hasn not verified...";
                    } 
                }
            }
        } catch (\Exception $ex) {
            DB::rollback();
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
            ]);
        }
            try {
                 $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $membership = \App\MemberShipResourceModal::findOrFail(decrypt($request->package_id));
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $membership->price;
            $gst_setting = GstSetting::first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'CGST + SGST';
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'IGST';
            }
            if($membership->time == "monthly"){
                $currentDate = date("Y-m-d"); 
                $futureDate = date("Y-m-d", strtotime($currentDate . " +30 days"));  
            }else{
                $currentDate = date("Y-m-d"); 
            $futureDate = date("Y-m-d", strtotime($currentDate . " +365 days")); 
            }
                $transaction_number = Str::uuid();
                if($request->payment_method=="wallet"){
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
                    $paymentstatus = "pending";
                    $status = "pending";
                }
                    $order_number = "ORD".rand(1000000,99999999);
                    $order_cost_after_gst = $final_amount;
               $data =  \App\TrainingResourceMemberShipUserModal::updateOrCreate(['student_id' => Auth::guard('student')->user()->id],[
                    'student_id' => Auth::guard('student')->user()->id,
                    'membership_id' => $membership->id,
                    'order_number' => $order_number,
                    'package_title' => $membership->title,
                    'package_price' => $membership->price,
                    'package_maximum_use' => $membership->maximum_resource_use,
                    'package_per_day_max' => $membership->maximum_per_day_download,
                    'time_period' => $membership->time,
                    'unlimited' => $membership->unlimited,
                    'transaction_number' => $transaction_number,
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
                    'msgText' => $ex->getMessage(),
                ]);
            }
        
    }
    public function invoicemembership($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package = \App\TrainingResourceMemberShipUserModal::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $admin = User::where('id',2)->firstOrFail();
            return view('front.invoicemembership')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_package' => $student_package,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {

        }
    }
    
    public function signupteacher() 
    { 
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        $countries = Country::all();
        $boards = Board::all();
        $universities = University::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        // common end
        return view('front.signup-teacher')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'countries' => $countries,
            'boards' => $boards,
            'universities' => $universities,
            'exam_categories' => $exam_categories,
        ]);
    }
     public function sendotopteacher(Request $request){
        $validator = Validator::make($request->all(), [
            // 'first_name'=>'required',
            // 'last_name'=>'required',
            'mobile_number'=>'required|digits:10|unique:teachers',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $mobile_number = $request->mobile_number;
        // $name = $request->first_name."".$request->last_name;
        $otp = rand(100000,999999);
         $teacher = TeacherMobileNumber::where('mobile_number',$request->mobile_number)->first();
            // if($teacher && $teacher->status == "verified"){
            //     return response()->json([
            //     'success'=>false,
            //     'code' => 402,
            //     'message'=>'Mobile is Already Verified',
            // ]);
            // }
        TeacherMobileNumber::updateOrInsert(['mobile_number'=>$mobile_number],['mobile_number'=>$mobile_number,'otp'=>$otp]);
        // $message="Congratulations! you have received a business inquiry Name: $name Email Id: $otp Mobile: $mobile_number Service: Hello Regards Web Mingo";
        $message="$otp is the One Time Password(OTP) to verify your MOB number at Web Mingo, This OTP is Usable only once and is valid for 10 min,PLS DO NOT SHARE THE OTP WITH ANYONE";
                $dlt_id = '1307161465983326774'; 
                $request_parameter = array(
                    'authkey'   => '133780AWLy8zZpC690b124aP1',
                    'mobiles'   => $mobile_number,
                    'message'   => urlencode($message),
                    'sender'    => 'WMINGO',
                    'route'     => '4',
                    'country'   => '91',
                    'unicode'   => '1',
                );
                $url = "http://sms.webmingo.in/api/sendhttp.php?";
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
                    return response()->json([
                    'success' => true,
                    'message' => 'Otp Successfully Send on Your mobile number!',
                ]);
                    // return true;
                } catch (\Exception $e) {
                    dd($e->getMessage());
                }
    }
    
    public function verifymobilenumberteacher(Request $request){
        $validator = Validator::make($request->all(), [
            'mobile_number'=>'required|digits:10|unique:teachers',
            'otp'=>'required|exists:teacher_mobilenumbers',
        ],[
            'otp.exists'=>'Enter Correct Otp']);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $teacher = TeacherMobileNumber::where('otp',$request->otp)->first();
        if($teacher){
            $teacher->update(['status'=>'verified']);
            return response()->json([
                    'success' => true,
                    'message' => 'Succesfully Verified Otp',
                ]);
        }else{
             return response()->json([
                    'success' => false,
                    'message' => 'Incorrect Otp',
                ]);
        }
        
        
    }
     public function addteacher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'teacher_type' => 'required',
            'exam_type' => 'required',
            'modules' => 'required',
            // 'remuneration_type_for_question' => 'required',
            // 'remuneration_amount_for_question' => 'required',
            'first_name'=>'required',
            'last_name'=>'required',
            'mobile_number'=>'required|digits:10|unique:teachers',
            'email'=>'required|email|unique:teachers',
            'phone_number'=>'required|digits:10|unique:teachers',
            'password'=>'required|min:6|confirmed',
            'website'=>'required',
            'address'=>'required',
            'country'=>'required',
            'state'=>'required',
            'city'=>'required',
            'language' => 'required',
            'pincode'=>'required|digits:6',
            'live_counselling' => 'required',
            'qualification'=>'required',
            'education_document'=>'required',
            'experience'=>'required',
            'pancard_number'=>'required|regex:/^[A-Z]{3}[PCHFATBLJG][A-Z]\d{4}[A-Z]$/',
            'pancard_document'=>'required',
            'aadhaar_number'=>'required|digits:12',
            'aadhaar_document_front'=>'required',
            'aadhaar_document_back'=>'required',
            'cancelled_cheque_document'=>'required',
            'photograph' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'other_document'=>'required',
            'account_type'=>'required',
            'account_name'=>'required',
            'account_number'=>'required|integer',
            'ifsc_code'=>'required|regex:/^[A-Z]{4}0\d{6}$/',
            'bank_name'=>'required',
            'bank_branch'=>'required',
        ]);
        if($validator->passes()) {
            $teacher = TeacherMobileNumber::where('mobile_number',$request->mobile_number)->first();
            if(!$teacher){
                return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["mobile_number"=>['Mobile Number is Not Yet Verfied, Please Verify']],
            ]);
            }else{
                if($teacher->status == "notverified"){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["mobile_number"=>['Mobile Number is Not Yet Verfied, Please Verify']],
            ]); 
                }
            }
            
            DB::beginTransaction();
            try {
                $data = array(
                    'teacher_type' => $request->teacher_type,
                    'exam_type' => $request->exam_type,
                    'modules' => $request->modules,
                    'language' => $request->language,
                    // 'remuneration_type_for_question' => $request->remuneration_type_for_question,
                    // 'remuneration_amount_for_question' => $request->remuneration_amount_for_question,
                    'first_name' => $request->first_name,
                    'last_name' => $request->last_name,
                    'mobile_number' => $request->mobile_number,
                    'email' => $request->email,
                    'phone_number' => $request->phone_number,
                    'password' => Hash::make($request->password),
                    'website' => $request->website,
                    'address' => $request->address,
                    'country_id' => $request->country,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'pincode' => $request->pincode,
                    'live_counselling' => $request->live_counselling,
                    'qualification' => $request->qualification,
                    'experience' => $request->experience,
                    'pancard_number' => $request->pancard_number,
                    'aadhaar_number' => $request->aadhaar_number,
                    'account_type' => $request->account_type,
                    'account_name' => $request->account_name,
                    'account_number' => $request->account_number,
                    'ifsc_code' => $request->ifsc_code,
                    'bank_name' => $request->bank_name,
                    'bank_branch' => $request->bank_branch,
                    'status' => 'block',
                );
                $modules = explode(',',$request->modules);
                if(in_array('question_creation',$modules)) {
                    $data['question_creation'] = 'yes';
                } else {
                    $data['question_creation'] = 'no';
                }
                if(in_array('test_paper_check',$modules)) {
                    $data['test_paper_check'] = 'yes';
                } else {
                    $data['test_paper_check'] = 'no';
                }
                if(in_array('teacher_on_call',$modules)) {
                    $data['teacher_on_call'] = 'yes';
                } else {
                    $data['teacher_on_call'] = 'no';
                }
                if(in_array('live_class',$modules)) {
                    $data['live_class'] = 'yes';
                } else {
                    $data['live_class'] = 'no';
                }
                if(in_array('interview',$modules)) {
                    $data['interview'] = 'yes';
                } else {
                    $data['interview'] = 'no';
                }
                $teacher = Teacher::create($data);
                $code = 'Teacher-'.$teacher->id;
                $teacherData=array();
                $teacherData['code'] = $code ;
                if($request->hasFile('pancard_document')){
                    $teacherData['pancard_document']=$request->pancard_document->store('teachers/'.$code.'/pancard');
                }
                if($request->hasFile('aadhaar_document_front')){
                    $teacherData['aadhaar_document_front']=$request->aadhaar_document_front->store('teachers/'.$code.'/aadhaar');
                }
                if($request->hasFile('aadhaar_document_back')){
                    $teacherData['aadhaar_document_back']=$request->aadhaar_document_back->store('teachers/'.$code.'/aadhaar');
                }
                if($request->hasFile('education_document')){
                    $teacherData['education_document']=$request->education_document->store('teachers/'.$code.'/business');
                }
                if($request->hasFile('cancelled_cheque_document')){
                    $teacherData['cancelled_cheque_document']=$request->cancelled_cheque_document->store('teachers/'.$code.'/cheque');
                }
                if($request->hasFile('photograph')){
                    $teacherData['photograph']=$request->photograph->store('teachers/'.$code.'/photograph');
                }
                if($request->hasFile('other_document')){
                    $teacherData['other_document']=$request->other_document->store('teachers/'.$code.'/other');
                }
                $teacher->update($teacherData);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'teacher_id' => $teacher->id,
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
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
    public function fetchGradesAndSubjectsByBoard($id)
    {
        try {
            $board = Board::where('id',$id)->with('grades')->firstOrFail();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.grade-subject-option')->with([
                    'board' => $board,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchSemesterAndSubjectsByCourse($id)
    {
        try {
            $course = Course::where('id',$id)->with('semesters')->firstOrFail();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.semester-subject-option')->with([
                    'course' => $course,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchChildCategoriesByExamCategory($id)
    {
        try {
            $exam_category = ExamCategory::where('id',$id)->with('childcategories')->firstOrFail();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.exam-child-categories-option')->with([
                    'exam_category' => $exam_category,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchPackageByExamSubcategory($id)
    {
        try {
            $datas = LiveClassPackage::where('exam_subcategory_id',$id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.ajax.options')->with([
                    'datas' => $datas,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function addMoreTeacherRowsExamType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'boards' => 'required_if:exam_type,board_wise',
            'universities' => 'required_if:exam_type,course_wise',
            'exam_categories' => 'required_if:exam_type,category_wise',
        ]);
        if($validator->passes()) {
            try {
                $exam_type = $request->exam_type;
                $boards = Null;
                $universities = Null;
                $exam_categories = Null;
                
                if($exam_type == 'board_wise') {
                    $board_ids = explode(',',$request->boards);
                    $boards = Board::whereNotIn('id',$board_ids)->get();
                } elseif ($exam_type == 'course_wise') {
                    $university_ids = explode(',',$request->universities);
                    $universities = University::whereNotIn('id',$university_ids)->get();
                } elseif ($exam_type == 'category_wise') {
                    $exam_category_ids = explode(',',$request->exam_categories);
                    $exam_categories = ExamCategory::whereNotIn('id',$exam_category_ids)->whereNull('parent_id')->get();
                }
                return response()->json([
                    "success" => true,
                    "html" => view('admin.teacher.ajax.add-more-teacher-rows-exam-type')->with([
                        'exam_type' => $exam_type,
                        'boards' => $boards,
                        'universities' => $universities,
                        'exam_categories' => $exam_categories,
                    ])->render(),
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

    public function addMoreTeacherRowsTeacherOnCall(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_type' => 'required',
            'boards' => 'required_if:exam_type,board_wise',
            'universities' => 'required_if:exam_type,course_wise',
            'exam_categories' => 'required_if:exam_type,category_wise',
        ]);
        if($validator->passes()) {
            try {
                $exam_type = $request->exam_type;
                $boards = Null;
                $universities = Null;
                $exam_categories = Null;
                
                if($exam_type == 'board_wise') {
                    $board_ids = explode(',',$request->boards);
                    $boards = Board::whereNotIn('id',$board_ids)->get();
                } elseif ($exam_type == 'course_wise') {
                    $university_ids = explode(',',$request->universities);
                    $universities = University::whereNotIn('id',$university_ids)->get();
                } elseif ($exam_type == 'category_wise') {
                    $exam_category_ids = explode(',',$request->exam_categories);
                    $exam_categories = ExamCategory::whereNotIn('id',$exam_category_ids)->whereNull('parent_id')->get();
                }
                return response()->json([
                    "success" => true,
                    "html" => view('admin.teacher.ajax.add-more-teacher-rows-teacher-on-call')->with([
                        'exam_type' => $exam_type,
                        'boards' => $boards,
                        'universities' => $universities,
                        'exam_categories' => $exam_categories,
                    ])->render(),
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

    public function addTeacherExamTypeDetail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'teacher' => 'required',
            'boards' => 'nullable',
            'class_subjects' => 'nullable',
            'universities' => 'nullable',
            'courses' => 'nullable',
            'semester_subjects' => 'nullable',
            'exam_categories' => 'nullable',
            'exam_subcategories' => 'nullable',
            // 'remuneration_type_for_test' => 'required',
            // 'remuneration_amount_for_test' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $board_details = json_decode($request->board_details);
                $university_details = json_decode($request->university_details);
                $exam_category_details = json_decode($request->exam_category_details);
                $teacher = Teacher::findOrFail($request->teacher);
                $teacher->update([
                    // 'remuneration_type_for_test' => $request->remuneration_type_for_test,
                    // 'remuneration_amount_for_test' => $request->remuneration_amount_for_test,
                    'board_details_exam_type' => $board_details,
                    'university_details_exam_type' => $university_details,
                     'exam_category_id' => $request->exam_categories,
                    'exam_category_details_exam_type' => $exam_category_details,
                ]);
                TeacherExamTypeDetail::where('teacher_id',$teacher->id)->delete();
                foreach($board_details as $board_detail) {
                    foreach($board_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($subject) {
                            $boardData = array(
                                'teacher_id' => $teacher->id,
                                'board_id' => $board_detail->board_id,
                                'grade_id' => $subject->grade_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherExamTypeDetail::create($boardData);
                        }
                    }
                }
                foreach($university_details as $university_detail) {
                    foreach($university_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($university_detail->course_id && $subject) {
                            $universityData = array(
                                'teacher_id' => $teacher->id,
                                'university_id' => $university_detail->university_id,
                                'course_id' => $university_detail->course_id,
                                'semester_id' => $subject->semester_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherExamTypeDetail::create($universityData);
                        }
                    }
                }
                foreach($exam_category_details as $exam_category_detail) {
                    foreach($exam_category_detail->exam_subcategory_ids as $exam_subcategory_id) {
                        $exam_category = ExamCategory::where('id',$exam_subcategory_id)->first();
                        if($exam_category) {
                            $ExamCategoryData = array(
                                'teacher_id' => $teacher->id,
                                'parent_exam_category_id' => $exam_category_detail->exam_category_id,
                                'exam_category_id' => $exam_category->id,
                            );
                            TeacherExamTypeDetail::create($ExamCategoryData);
                        }
                    }
                }
                DB::commit();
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

    public function addTeacherLiveCounselingDetail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'teacher' => 'required',
            'boards' => 'nullable',
            'class_subjects' => 'nullable',
            'universities' => 'nullable',
            'courses' => 'nullable',
            'semester_subjects' => 'nullable',
            'exam_categories' => 'nullable',
            'exam_subcategories' => 'nullable',
            // 'remuneration_type_for_counseling' => 'required',
            // 'remuneration_amount_for_counseling' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $board_details = json_decode($request->board_details);
                $university_details = json_decode($request->university_details);
                $exam_category_details = json_decode($request->exam_category_details);
                $teacher = Teacher::findOrFail($request->teacher);
                $teacher->update([
                    // 'remuneration_type_for_counseling' => $request->remuneration_type_for_counseling,
                    // 'remuneration_amount_for_counseling' => $request->remuneration_amount_for_counseling,
                    'board_details_teacher_on_call' => $board_details,
                    'university_details_teacher_on_call' => $university_details,
                    'exam_category_details_teacher_on_call' => $exam_category_details,
                ]);
                TeacherLiveCounsellingDetail::where('teacher_id',$teacher->id)->delete();
                foreach($board_details as $board_detail) {
                    foreach($board_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($subject) {
                            $boardData = array(
                                'teacher_id' => $teacher->id,
                                'board_id' => $board_detail->board_id,
                                'grade_id' => $subject->grade_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherLiveCounsellingDetail::create($boardData);
                        }
                    }
                }
                foreach($university_details as $university_detail) {
                    foreach($university_detail->subject_ids as $subject_id) {
                        $subject = Subject::where('id',$subject_id)->first();
                        if($university_detail->course_id && $subject) {
                            $universityData = array(
                                'teacher_id' => $teacher->id,
                                'university_id' => $university_detail->university_id,
                                'course_id' => $university_detail->course_id,
                                'semester_id' => $subject->semester_id,
                                'subject_id' => $subject->id,
                            );
                            TeacherLiveCounsellingDetail::create($universityData);
                        }
                    }
                }
                foreach($exam_category_details as $exam_category_detail) {
                    foreach($exam_category_detail->exam_subcategory_ids as $exam_subcategory_id) {
                        $exam_category = ExamCategory::where('id',$exam_subcategory_id)->first();
                        if($exam_category) {
                            $ExamCategoryData = array(
                                'teacher_id' => $teacher->id,
                                'parent_exam_category_id' => $exam_category_detail->exam_category_id,
                                'exam_category_id' => $exam_category->id,
                            );
                            TeacherLiveCounsellingDetail::create($ExamCategoryData);
                        }
                    }
                }
                DB::commit();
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
    public function liveclasspackage()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $boards = Board::where('status','active')->get();
        $universities = University::where('status','active')->get();
        return view('front.live-class.live-class-package')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'exam_categories' => $exam_categories,
            'boards' => $boards,
            'universities' => $universities,
        ]);
    }
     public function fetchliveclasspackage(Request $request)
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
                    $live_class_packages = LiveClassPackage::where('exam_type',$exam_type)->where('exam_category_id',$request->parent_exam_category_id)->where('exam_subcategory_id',$request->exam_category_id)->get();
                } elseif ($exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board_id);
                    $grade = Grade::findOrFail($request->grade_id);
                    $selected_exam_type = 'Academic &amp; Board';
                    $selected_parent = $board->name;
                    $selected_child = $grade->name;
                    $live_class_packages = LiveClassPackage::where('exam_type',$exam_type)->where('board_id',$board->id)->where('grade_id',$grade->id)->get();
                } elseif ($exam_type == 'course_wise') {
                    $university = University::findOrFail($request->university_id);
                    $course = Course::findOrFail($request->course_id);
                    $selected_exam_type = 'University &amp; Course';
                    $selected_parent = $university->name;
                    $selected_child = $course->name;
                    $live_class_packages = LiveClassPackage::where('exam_type',$exam_type)->where('university_id',$university->id)->where('course_id',$course->id)->get();
                }
                return response()->json([
                    "success" => true,
                    "exam_type" => $selected_exam_type,
                    "selected_parent" => $selected_parent,
                    "selected_child" => $selected_child,
                    "html" => view('front.live-class.ajax.package-list')->with([
                        'live_class_packages' => $live_class_packages,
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
    public function liveclasspackagedetail($slug) 
    { 
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        $countries = Country::all();
        $boards = Board::all();
        $universities = University::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        // common end
        $live_class_package = LiveClassPackage::where('slug',$slug)->first();
        return view('front.live-class.live-class-package-detail')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'countries' => $countries,
            'boards' => $boards,
            'universities' => $universities,
            'exam_categories' => $exam_categories,
            'live_class_package' => $live_class_package,
        ]);
    }
    public function paymentliveclass(Request $request)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $live_class_package = LiveClassPackage::where('slug',$request->slug)->first();
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $live_class_package->cost_after_discount;
            $gst_setting = GstSetting::first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'CGST + SGST';
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'IGST';
            }
            // if($student_carts->count() == 0) {
            //     return redirect(route('/'))->with('error','Cart Empty');
            // }
            return view('front.paymentliveclass')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'live_class_package' => $live_class_package,
                // 'student_carts' => $student_carts,
                'gst_setting' => $gst_setting,
                'admin' => $admin,
                'total_gst_percentage' => round($total_gst_percentage,2),
                'total_gst_amount' => round($total_gst_amount,2),
                'final_amount' => round($final_amount,2),
                'gst_type' => $gst_type,
            ]);
        } catch (\Exception $ex) {

        }
    }
    public function submitOrderOnlinePaymentliveclass(Request $request){
      DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            if($request->has('razorpay_payment_id')) {
                $package = \App\LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = $request->online_payment_mode;
                if($online_payment_mode == 'razorpay') {
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $transaction_number = $razorpay_order_id;
                    $payment_detail = array(
                        'razorpay_payment_id' => $razorpay_payment_id,
                        'razorpay_order_id' => $razorpay_order_id,
                        'razorpay_signature' => $razorpay_signature
                    );
                }
                $package->update([
                    'online_payment_mode' => $online_payment_mode,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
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
                	    $package = \App\LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $tracking_id,
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        DB::commit();
                	    return redirect(route('invoiceliveclass',$order_id));		
                	}
                	else if($order_status==="Aborted")
                	{

                	     
                	     return redirect()->url('paymentmembership')->with('alert', $message);	
                	}
                	else if($order_status==="Failure")
                	{
                	   return redirect()->url('paymentmembership')->with('alert', $message);
                	}
                	else
                	{
                	    return redirect()->url('paymentmembership')->with('alert', $message);
                	
                	}
            }else {
                if($request->filled('key')) {
                    $key = $request->key;
                    $salt = $request->salt;
                    $txnid = $request->txnid;
                    $amount = $request->amount;
                    $productInfo = $request->productinfo;
                    $firstname = $request->firstname;
                    $email = $request->email;
                    $udf5 = $request->udf5;
                    $mihpayid = $request->mihpayid;
                    $status = $request->status;
                    $resphash = $request->hash;
                    //Calculate response hash to verify	
                    $keyString 	  		=  	$key.'|'.$txnid.'|'.$amount.'|'.$productInfo.'|'.$firstname.'|'.$email.'|||||'.$udf5.'|||||';
                    $keyArray 	  		= 	explode("|",$keyString);
                    $reverseKeyArray 	= 	array_reverse($keyArray);
                    $reverseKeyString	=	implode("|",$reverseKeyArray);
                    $CalcHashString 	= 	strtolower(hash('sha512', $salt.'|'.$status.'|'.$reverseKeyString));
                    // if ($status == 'success'  && $resphash == $CalcHashString) {
                    if ($status == 'success') {
                        $package = \App\LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$udf5)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'payumoney',
                            'payment_status' => 'paid',
                            'order_status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $txnid,
                            'transaction_detail' => json_encode($request->all()),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        
                        DB::commit();
                        return redirect(route('invoiceliveclass',$udf5));
                    }
                    else {
                        //tampered or failed
                        $msg = "Payment failed for Hasn not verified...";
                    } 
                }
            }
        } catch (\Exception $ex) {
            DB::rollback();
        }  
    }
    public function submitOrderliveclass(Request $request)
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
            ]);
        }
            try {
                 $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $live_class_package = LiveClassPackage::findOrFail(decrypt($request->package_id));
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $live_class_package->cost_after_discount;
            $gst_setting = GstSetting::first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'CGST + SGST';
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'IGST';
            }
            
                $currentDate = date("Y-m-d"); // Get the current date in the "YYYY-MM-DD" format
                $futureDate = date('Y-m-d', strtotime('+'.$live_class_package->duration.' months', strtotime($currentDate))); // Calculate the date 30 days in the future  
                
                $transaction_number = Str::uuid();
                if($request->payment_method=="wallet"){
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
                    $paymentstatus = "pending";
                    $status = "pending";
                }
                $order_cost_after_gst = $final_amount;
                $order_number = "ORD".rand(1000000,99999999);
               $data =  \App\LiveClassMembershipStudent::create([
                    'student_id' => Auth::guard('student')->user()->id,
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
                    'payment_method' => $request->payment_method,
                    'online_payment_mode' => $request->online_payment_mode,
                    'payment_status' => $paymentstatus,
                    'status' => $status,
                    'exam_type'=>$live_class_package->exam_type,
                    'exam_category_id'=>$live_class_package->exam_category_id,
                    'exam_subcategory_id'=>$live_class_package->exam_subcategory_id,
                    'competitive_commission_id'=>$live_class_package->competitive_commission_id,
                    'competitive_topic_ids'=>$live_class_package->competitive_topic_ids,
                    'board_id'=>$live_class_package->board_id,
                    'grade_id'=>$live_class_package->grade_id,
                    'university_id'=>$live_class_package->university_id,
                    'course_id'=>$live_class_package->course_id,
                    'semester_id'=>$live_class_package->semester_id,
                    'total_hour'=>$live_class_package->total_hour,
                    'no_of_classes'=>$live_class_package->no_of_classes,
                ]);
                if($request->payment_method=="wallet"){
                   return response()->json([
                    'success' => true,
                    'payment_method' => $request->payment_method,
                    'order_number' => $data->order_number, 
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
                    'msgText' => $ex->getMessage(),
                ]);
            }
        
    }
    public function invoiceliveclass($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package = \App\LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $admin = User::where('id',2)->firstOrFail();
            return view('front.invoiceliveclass')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_package' => $student_package,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {

        }
    }
    public function liveclass($order_number)
    {
        
        
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package = \App\LiveClassMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->with('schedules')->firstOrFail();
            $teachers = Teacher::where('status','active')->get();
            return view('front.live-class.live-class')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_package' => $student_package,
                'teachers' => $teachers,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('/'))->with('error','Not Allowed');
        }
    }
    
    public function interviewpackage()
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $boards = Board::where('status','active')->get();
        $universities = University::where('status','active')->get();
        return view('front.interview.interview-package')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'exam_categories' => $exam_categories,
            'boards' => $boards,
            'universities' => $universities,
        ]);
    }
    
    public function interviewpackages($slug)
    {
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $competitive_commissions = CompetitiveCommission::where('status','active')->where('slug',$slug)->first();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        // common end
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $boards = Board::where('status','active')->get();
        $universities = University::where('status','active')->get();
        return view('front.interview.interview-package')->with([
            'states' => $states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'exam_categories' => $exam_categories,
            'boards' => $boards,
            'universities' => $universities,
            'competitive_commissions' => $competitive_commissions,
        ]);
    }
     public function fetchinterviewpackage(Request $request)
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
                    $parent_exam_category = CompetitiveCommission::findOrFail($request->parent_exam_category_id);
                    $exam_category = CompetitiveCommission::findOrFail($request->exam_category_id);
                    $selected_exam_type = 'Competitive Exam';
                    $selected_parent = $parent_exam_category->name;
                    $selected_child = $exam_category->name;
                    $interview_packages = InterviewPackage::where('exam_type',$exam_type)->where('competitive_commission_id',$exam_category->id)->get();
                } elseif ($exam_type == 'board_wise') {
                    $board = Board::findOrFail($request->board_id);
                    $grade = Grade::findOrFail($request->grade_id);
                    $selected_exam_type = 'Academic &amp; Board';
                    $selected_parent = $board->name;
                    $selected_child = $grade->name;
                    $interview_packages = InterviewPackage::where('exam_type',$exam_type)->where('board_id',$board->id)->where('grade_id',$grade->id)->get();
                } elseif ($exam_type == 'course_wise') {
                    $university = University::findOrFail($request->university_id);
                    $course = Course::findOrFail($request->course_id);
                    $selected_exam_type = 'University &amp; Course';
                    $selected_parent = $university->name;
                    $selected_child = $course->name;
                    $interview_packages = InterviewPackage::where('exam_type',$exam_type)->where('university_id',$university->id)->where('course_id',$course->id)->get();
                }
                return response()->json([
                    "success" => true,
                    "exam_type" => $selected_exam_type,
                    "selected_parent" => $selected_parent,
                    "selected_child" => $selected_child,
                    "html" => view('front.interview.ajax.package-list')->with([
                        'interview_packages' => $interview_packages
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
    public function interviewpackagedetail($slug) 
    { 
        // common start
        $states = State::where('country_id','101')->get();
        $general_setting = GeneralSetting::first();
        $header_news = News::where('status','active')->get();
        $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
        $header_boards = Board::where('status','active')->get();
        $header_universities = University::where('status','active')->get();
        $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
        $footer_test_categories = TestSeriesCategory::where('status','active')->get();
        $footer_blogs = Blog::where('status','active')->get();
        $countries = Country::all();
        $boards = Board::all();
        $universities = University::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        // common end
        $interview_package = InterviewPackage::where('slug',$slug)->first();
        return view('front.interview.interview-package-detail')->with([
            'states'=>$states,
            'general_setting' => $general_setting,
            'header_news' => $header_news,
            'header_competitive_commissions' => $header_competitive_commissions,
            'header_boards' => $header_boards,
            'header_universities' => $header_universities,
            'footer_exam_categories' => $footer_exam_categories,
            'footer_test_categories' => $footer_test_categories,
            'footer_blogs' => $footer_blogs,
            'countries' => $countries,
            'boards' => $boards,
            'universities' => $universities,
            'exam_categories' => $exam_categories,
            'interview_package' => $interview_package,
        ]);
    }
     public function paymentinterview(Request $request)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $live_class_package = InterviewPackage::where('slug',$request->slug)->first();
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $live_class_package->cost_after_discount;
            $gst_setting = GstSetting::first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'CGST + SGST';
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'IGST';
            }
            // if($student_carts->count() == 0) {
            //     return redirect(route('/'))->with('error','Cart Empty');
            // }
            return view('front.paymentinterview')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'live_class_package' => $live_class_package,
                // 'student_carts' => $student_carts,
                'gst_setting' => $gst_setting,
                'admin' => $admin,
                'total_gst_percentage' => round($total_gst_percentage,2),
                'total_gst_amount' => round($total_gst_amount,2),
                'final_amount' => round($final_amount,2),
                'gst_type' => $gst_type,
            ]);
        } catch (\Exception $ex) {

        }
    }
    public function submitOrderOnlinePaymentinterview(Request $request){
      DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            if($request->has('razorpay_payment_id')) {
                $package = \App\InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$request->order_number)->firstOrFail();
                $online_payment_mode = $request->online_payment_mode;
                if($online_payment_mode == 'razorpay') {
                    $razorpay_payment_id = $request->razorpay_payment_id;
                    $razorpay_order_id = $request->razorpay_order_id;
                    $razorpay_signature = $request->razorpay_signature;
                    $transaction_number = $razorpay_order_id;
                    $payment_detail = array(
                        'razorpay_payment_id' => $razorpay_payment_id,
                        'razorpay_order_id' => $razorpay_order_id,
                        'razorpay_signature' => $razorpay_signature
                    );
                }
                $package->update([
                    'online_payment_mode' => $online_payment_mode,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'payment_approved' => 'yes',
                    'transaction_number' => $transaction_number,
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
                	    $package = \App\InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$order_id)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'ccavenue',
                            'payment_status' => 'paid',
                            'status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $tracking_id,
                            'transaction_detail' => json_encode($decryptValues),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        DB::commit();
                	    return redirect(route('invoiceinterview',$order_id));		
                	}
                	else if($order_status==="Aborted")
                	{

                	     
                	     return redirect()->url('paymentinterview')->with('alert', $message);	
                	}
                	else if($order_status==="Failure")
                	{
                	   return redirect()->url('paymentinterview')->with('alert', $message);
                	}
                	else
                	{
                	    return redirect()->url('paymentinterview')->with('alert', $message);
                	
                	}
            }else {
                if($request->filled('key')) {
                    $key = $request->key;
                    $salt = $request->salt;
                    $txnid = $request->txnid;
                    $amount = $request->amount;
                    $productInfo = $request->productinfo;
                    $firstname = $request->firstname;
                    $email = $request->email;
                    $udf5 = $request->udf5;
                    $mihpayid = $request->mihpayid;
                    $status = $request->status;
                    $resphash = $request->hash;
                    //Calculate response hash to verify	
                    $keyString 	  		=  	$key.'|'.$txnid.'|'.$amount.'|'.$productInfo.'|'.$firstname.'|'.$email.'|||||'.$udf5.'|||||';
                    $keyArray 	  		= 	explode("|",$keyString);
                    $reverseKeyArray 	= 	array_reverse($keyArray);
                    $reverseKeyString	=	implode("|",$reverseKeyArray);
                    $CalcHashString 	= 	strtolower(hash('sha512', $salt.'|'.$status.'|'.$reverseKeyString));
                    // if ($status == 'success'  && $resphash == $CalcHashString) {
                    if ($status == 'success') {
                        $package = \App\InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$udf5)->firstOrFail();
                        $package->update([
                            'online_payment_mode' => 'payumoney',
                            'payment_status' => 'paid',
                            'order_status' => 'active',
                            'payment_approved' => 'yes',
                            'transaction_number' => $txnid,
                            'transaction_detail' => json_encode($request->all()),
                            'order_activation_date' => now(),
                            'order_payment_date' => now()
                        ]);
                        
                        DB::commit();
                        return redirect(route('invoiceinterview',$udf5));
                    }
                    else {
                        //tampered or failed
                        $msg = "Payment failed for Hasn not verified...";
                    } 
                }
            }
        } catch (\Exception $ex) {
            DB::rollback();
        }  
    }
    public function submitOrderinterview(Request $request)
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
            ]);
        }
            try {
                 $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $live_class_package = InterviewPackage::findOrFail(decrypt($request->package_id));
            $student_carts = StudentCart::where('student_id',$student->id)->get();
            $package_cost_after_discount = $live_class_package->cost_after_discount;
            $gst_setting = GstSetting::first();
            $admin = User::where('id',2)->firstOrFail();
            if($student->state_id == $admin->state_id) {
                $cgst_percentage = $gst_setting->cgst;
                $sgst_percentage = $gst_setting->sgst;
                $total_gst_percentage = $cgst_percentage + $sgst_percentage;
                $sgst_amount = $package_cost_after_discount * ($sgst_percentage/100);
                $cgst_amount = $package_cost_after_discount * ($cgst_percentage/100);
                $total_gst_amount = $sgst_amount + $cgst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'CGST + SGST';
            } else {
                $igst_percentage = $gst_setting->igst;
                $total_gst_percentage = $igst_percentage;
                $igst_amount = $package_cost_after_discount * ($igst_percentage/100);
                $total_gst_amount = $igst_amount;
                $final_amount = $package_cost_after_discount + $total_gst_amount;
                $gst_type = 'IGST';
            }
            
                $currentDate = date("Y-m-d"); // Get the current date in the "YYYY-MM-DD" format
                $futureDate = date('Y-m-d', strtotime('+'.$live_class_package->duration.' months', strtotime($currentDate))); // Calculate the date 30 days in the future  
                $transaction_number = Str::uuid();
                if($request->payment_method=="wallet"){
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
                    $paymentstatus = "pending";
                    $status = "pending";
                }
                        $order_number = "ORD".rand(1000000,99999999);
                        $order_cost_after_gst = $final_amount;
               $data =  \App\InterviewMembershipStudent::create([
                    'student_id' => Auth::guard('student')->user()->id,
                    'package_id' => $live_class_package->id,
                    'order_number' => $order_number,
                    'package_title' => $live_class_package->name,
                    'package_price' => $live_class_package->cost_after_discount,
                    'total_amount_paid' => $final_amount,
                    // 'validity_till' => $futureDate,
                    'total_gst' => $total_gst_amount,
                    'gst_type' => $gst_type,
                    'transaction_number' => $transaction_number,
                    'discount_ammount' => 0,
                    'payment_method' => $request->payment_method,
                    'online_payment_mode' => $request->online_payment_mode,
                    'payment_status' => $paymentstatus,
                    'status' => $status,
                    'exam_type'=>$live_class_package->exam_type,
                    'exam_category_id'=>$live_class_package->exam_category_id,
                    'competitive_commission_id'=>$live_class_package->competitive_commission_id,
                    'competitive_topic_ids'=>$live_class_package->competitive_topic_ids,
                    'board_id'=>$live_class_package->board_id,
                    'grade_id'=>$live_class_package->grade_id,
                    'university_id'=>$live_class_package->university_id,
                    'course_id'=>$live_class_package->course_id,
                    'semester_id'=>$live_class_package->semester_id,
                    'total_hour'=>$live_class_package->total_hour,
                    'no_of_classes'=>$live_class_package->no_of_classes,
                ]);
                if($request->payment_method=="wallet"){
                   return response()->json([
                    'success' => true,
                    'payment_method' => $request->payment_method,
                    'order_number' => $data->order_number, 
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
                    'msgText' => $ex->getMessage(),
                ]);
            }
        
    }
    public function invoiceinterview($order_number)
    {
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package = \App\InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->firstOrFail();
            $admin = User::where('id',2)->firstOrFail();
            return view('front.invoiceliveclass')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                'student_package' => $student_package,
                'admin' => $admin,
            ]);
        } catch (\Exception $ex) {

        }
    }
    public function interview($order_number)
    {
        
        
        try {
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_package = \App\InterviewMembershipStudent::where('student_id',$student->id)->where('order_number',$order_number)->with('schedules')->firstOrFail();
            $teachers = Teacher::where('status','active')->get();
            return view('front.interview.interview')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,

                'student' => $student,
                'student_package' => $student_package,
                'teachers' => $teachers,
            ]);
        } catch (\Exception $ex) {
            return redirect(route('/'))->with('error','Not Allowed');
        }
    }   
    //live class streaming start
     public function liveclassplaceCall(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = LiveClassMembershipStudent::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$request->teacher)->where('teacher_on_call_status','online')->where('call_status','available')->firstOrFail();
            $live_stream_order_number = Str::uuid();
            $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::create([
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
    public function startcall(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = \App\LiveClassMembershipStudent::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $schedule = LiveClassSchedule::where('id',$request->schedule_id)->where('call_status','class on live')->first();
            if($schedule){
                if($schedule->no_of_students_allowed >= $schedule->no_of_students_joined ){
                    $schedule->update(['no_of_students_joined'=> $schedule->no_of_students_joined + 1]);
                return response()->json([
                'success' => true,
                'live_stream_order_number' => $schedule->live_stream_order_number,
            ]);
                    
                }else{
                    return response()->json([
                'success' => false,
                'msgText' => 'Maximum limit reached to join!',
            ]);
                }
                
            }else{
                return response()->json([
                'success' => false,
                'msgText' => 'Class is Not Yet Started, Please Wait.',
            ]);
            }
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ]);
        }
    }
    public function generateAgoraTokenLiveClass($live_streaming_id,$uid)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            // $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::where('student_id',$student->id)->where('id',$live_streaming_id)->firstOrFail();
            // if($student_teacher_on_call_live_streaming->start_time) {
            //     return response()->json([
            //         'success' => false,
            //     ]);
            // } else {
                $appID = env('AGORA_APP_ID');
                $appCertificate = env('AGORA_APP_CERTIFICATE');
                $channelName = $live_streaming_id;
                $user = $uid;
                $role = RtcTokenBuilder::RolePublisher;
                $expireTimeInSeconds = 3600;
                $currentTimestamp = now()->getTimestamp();
                $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;
                $token = RtcTokenBuilder::buildTokenWithUserAccount($appID, $appCertificate, $channelName, $user, $role, $privilegeExpiredTs);
        
                // $student_teacher_on_call_live_streaming->update([
                //     'start_time' => now(),
                // ]);

                return response()->json([
                    'success' => true,
                    'token' => $token,
                ]);
            // }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }
    public function liveClassStream($live_stream_order_number)
    {
        try { 
             
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            // $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();
            // $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $schedule = LiveClassSchedule::where('live_stream_order_number',$live_stream_order_number)->first();
            $teacher = Teacher::where('id',$schedule->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            $min = date("i",strtotime($schedule->end_time) - strtotime($schedule->start_time));
            return view('front.live-class.live-streaming')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                // 'student_teacher_on_call_package' => $student_teacher_on_call_package,
                // 'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                'teacher' => $teacher,
                'schedule' => $schedule,
                'min' => $min,
            ]);
            // return view('front.teacher-on-call.live-streaming-test');
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }
    public function startVideoCallLiveClass($student_teacher_on_call_live_streaming_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            // Send Event to teacher
            $student_teacher_on_call_live_streaming->update([
                'start_time' => now(),
            ]);
            broadcast(new MakeAgoraCall($student_teacher_on_call_live_streaming))->toOthers();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function endVideoCallLiveClass(Request $request,$student_teacher_on_call_live_streaming_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = LiveClassSchedule::where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            // $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            // if($student_teacher_on_call_live_streaming->call_status != 'completed') {
            //     $startTime = Carbon::parse($student_teacher_on_call_live_streaming->start_time);
            //     $endTime = now();
            //     $total_in_seconds = $endTime->diffInSeconds($startTime);
            //     $total_in_minutes = ($endTime->diffInMinutes($startTime) > 0) ? $endTime->diffInMinutes($startTime) : 1;
            //     if($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_minute') {
            //         $teacher_remuneration_amount_payable = $total_in_minutes * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
            //     } elseif($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_hour') {
            //         $teacher_remuneration_amount_payable = ($total_in_minutes/60) * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
            //     }
            //     $student_teacher_on_call_live_streaming->update([
            //         'end_time' => $endTime,
            //         'total_in_seconds' => $total_in_seconds,
            //         'total_in_minutes' => $total_in_minutes,
            //         'remaining_minutes' => $student_teacher_on_call_package->total_minutes_remaining - $total_in_minutes,
            //         'teacher_remuneration_amount_payable' => round($teacher_remuneration_amount_payable,2),
            //         'call_status' => 'completed',
            //     ]);
            //     $student_teacher_on_call_package->update([
            //         'total_minutes_used' => $student_teacher_on_call_package->total_minutes_used + $total_in_minutes ,
            //         'total_minutes_remaining' => $student_teacher_on_call_package->total_minutes_remaining - $total_in_minutes,
            //     ]);
               
            // }

            // $mobile_message_template = MobileMessageTemplate::where('id',5)->where('status','active')->first();
            // if($mobile_message_template) {
                
            // }
            // $email_template = EmailTemplate::where('id',5)->where('status','active')->first();
            // if($email_template) {

            // }
             $teacher->update([
                    'call_status' => 'available',
                ]);
                broadcast(new TeacherLiveClassStatusUpdate($teacher));
            $student_teacher_on_call_live_streaming->update(['call_status'=>'completed']);

            DB::commit();
            return response()->json([
                'success' => true,
                // 'student_teacher_on_call_package' => new StudentTeacherOnCallPackageResource($student_teacher_on_call_package),
                // 'student_teacher_on_call_live_streaming' => new StudentTeacherOnCallLiveStreamingResource($student_teacher_on_call_live_streaming),
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    public function submitLiveClassFeedback(Request $request,$live_stream_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::where('student_id',$student->id)->where('id',$live_stream_id)->firstOrFail();
            // $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student_teacher_on_call_live_streaming->student_id)->firstOrFail();
            $teacher_on_call_review = LiveClassReview::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->firstOrFail();
            $teacher_on_call_review->update([
                'teacher_rating' => $request->rating,
                'teacher_review' => $request->review,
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
    public function liveClassMessages($student_teacher_on_call_live_streaming_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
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
    public function addLiveClassMessage(Request $request,$student_teacher_on_call_live_streaming_id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'message' => 'required',
            'attachment' => 'nullable',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student_teacher_on_call_live_streaming = LiveClassSchedule::where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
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
    //live class streaming end
    //interview streaming start
    
    public function booknowinterview(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = \App\InterviewMembershipStudent::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $schedule = \App\InterviewScheduleDetailTeacher::where('id',$request->schedule_id)->first();
            if($schedule->student_id){
               return response()->json([
                'success' => false,
                'msgText' => 'Already booked by another student!',
            ]); 
            }else{
                $schedule->update([
                    'student_id'=> Auth::guard('student')->user()->id,
                    'booking_status'=>'booked',
                    ]);
                    return response()->json([
                'success' => true,
                'msgText' => 'Booked Successfully!',
            ]);
            }
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ]);
        }
    }
    
    public function interviewplaceCall(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$request->teacher)->where('teacher_on_call_status','online')->where('call_status','available')->firstOrFail();
            $live_stream_order_number = Str::uuid();
            $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::create([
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
    public function startinterview(Request $request,$order_number)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_package = \App\InterviewMembershipStudent::where('order_number',$order_number)->where('student_id',$student->id)->firstOrFail();
            $schedule = \App\InterviewScheduleDetailTeacher::where('id',$request->schedule_id)->where('call_status','class on live')->first();
            if($schedule){
                return response()->json([
                'success' => true,
                'live_stream_order_number' => $schedule->live_stream_order_number,
            ]);
                
            }else{
                return response()->json([
                'success' => false,
                'msgText' => 'Class is Not Yet Started, Please Wait.',
            ]);
            }
            
        }  catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage()."-".$ex->getLine(),
            ]);
        }
    }
    public function generateAgoraTokeninterview($live_streaming_id,$uid)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            // $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::where('student_id',$student->id)->where('id',$live_streaming_id)->firstOrFail();
            // if($student_teacher_on_call_live_streaming->start_time) {
            //     return response()->json([
            //         'success' => false,
            //     ]);
            // } else {
                $appID = env('AGORA_APP_ID');
                $appCertificate = env('AGORA_APP_CERTIFICATE');
                $channelName = $live_streaming_id;
                $user = $uid;
                $role = RtcTokenBuilder::RolePublisher;
                $expireTimeInSeconds = 3600;
                $currentTimestamp = now()->getTimestamp();
                $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;
                $token = RtcTokenBuilder::buildTokenWithUserAccount($appID, $appCertificate, $channelName, $user, $role, $privilegeExpiredTs);
        
                // $student_teacher_on_call_live_streaming->update([
                //     'start_time' => now(),
                // ]);

                return response()->json([
                    'success' => true,
                    'token' => $token,
                ]);
            // }
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }
    public function interviewStream($live_stream_order_number)
    {
        try {
            
            // common start
            $states = State::where('country_id','101')->get();
            $general_setting = GeneralSetting::first();
            $header_news = News::where('status','active')->get();
            $header_competitive_commissions = CompetitiveCommission::where('status','active')->with('active_parent_exam_categories')->get();
            $header_boards = Board::where('status','active')->get();
            $header_universities = University::where('status','active')->get();
            $footer_exam_categories = ExamCategory::whereNull('parent_id')->where('status','active')->get();
            $footer_test_categories = TestSeriesCategory::where('status','active')->get();
            $footer_blogs = Blog::where('status','active')->get();
            // common end
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            // $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('live_stream_order_number',$live_stream_order_number)->firstOrFail();
            // $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $schedule = \App\InterviewScheduleDetailTeacher::where('live_stream_order_number',$live_stream_order_number)->first();
            $teacher = Teacher::where('id',$schedule->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            $min = date("i",strtotime($schedule->end_time) - strtotime($schedule->start_time));
            return view('front.interview.live-streaming')->with([
                'states' => $states,
                'general_setting' => $general_setting,
                'header_news' => $header_news,
                'header_competitive_commissions' => $header_competitive_commissions,
                'header_boards' => $header_boards,
                'header_universities' => $header_universities,
                'footer_exam_categories' => $footer_exam_categories,
                'footer_test_categories' => $footer_test_categories,
                'footer_blogs' => $footer_blogs,
                'student' => $student,
                // 'student_teacher_on_call_package' => $student_teacher_on_call_package,
                // 'student_teacher_on_call_live_streaming' => $student_teacher_on_call_live_streaming,
                'teacher' => $teacher,
                'schedule' => $schedule,
                'min' => $min,
            ]);
            // return view('front.teacher-on-call.live-streaming-test');
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }
    }
    public function startVideoCallinterview($student_teacher_on_call_live_streaming_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            // Send Event to teacher
            $student_teacher_on_call_live_streaming->update([
                'start_time' => now(),
            ]);
            broadcast(new MakeAgoraCall($student_teacher_on_call_live_streaming))->toOthers();
            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function endVideoCallinterview(Request $request,$student_teacher_on_call_live_streaming_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = InterviewSchedule::where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
            // $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student->id)->firstOrFail();
            $teacher = Teacher::where('id',$student_teacher_on_call_live_streaming->teacher_id)->where('teacher_on_call_status','online')->firstOrFail();
            // if($student_teacher_on_call_live_streaming->call_status != 'completed') {
            //     $startTime = Carbon::parse($student_teacher_on_call_live_streaming->start_time);
            //     $endTime = now();
            //     $total_in_seconds = $endTime->diffInSeconds($startTime);
            //     $total_in_minutes = ($endTime->diffInMinutes($startTime) > 0) ? $endTime->diffInMinutes($startTime) : 1;
            //     if($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_minute') {
            //         $teacher_remuneration_amount_payable = $total_in_minutes * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
            //     } elseif($student_teacher_on_call_live_streaming->teacher_remuneration_type == 'per_hour') {
            //         $teacher_remuneration_amount_payable = ($total_in_minutes/60) * $student_teacher_on_call_live_streaming->teacher_remuneration_amount;
            //     }
            //     $student_teacher_on_call_live_streaming->update([
            //         'end_time' => $endTime,
            //         'total_in_seconds' => $total_in_seconds,
            //         'total_in_minutes' => $total_in_minutes,
            //         'remaining_minutes' => $student_teacher_on_call_package->total_minutes_remaining - $total_in_minutes,
            //         'teacher_remuneration_amount_payable' => round($teacher_remuneration_amount_payable,2),
            //         'call_status' => 'completed',
            //     ]);
            //     $student_teacher_on_call_package->update([
            //         'total_minutes_used' => $student_teacher_on_call_package->total_minutes_used + $total_in_minutes ,
            //         'total_minutes_remaining' => $student_teacher_on_call_package->total_minutes_remaining - $total_in_minutes,
            //     ]);
               
            // }

            // $mobile_message_template = MobileMessageTemplate::where('id',5)->where('status','active')->first();
            // if($mobile_message_template) {
                
            // }
            // $email_template = EmailTemplate::where('id',5)->where('status','active')->first();
            // if($email_template) {

            // }
             $teacher->update([
                    'call_status' => 'available',
                ]);
                broadcast(new TeacherLiveClassStatusUpdate($teacher));
            $student_teacher_on_call_live_streaming->update(['call_status'=>'completed']);

            DB::commit();
            return response()->json([
                'success' => true,
                // 'student_teacher_on_call_package' => new StudentTeacherOnCallPackageResource($student_teacher_on_call_package),
                // 'student_teacher_on_call_live_streaming' => new StudentTeacherOnCallLiveStreamingResource($student_teacher_on_call_live_streaming),
            ]);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    public function submitinterviewFeedback(Request $request,$live_stream_id)
    {
        DB::beginTransaction();
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentLiveClassStreaming::where('student_id',$student->id)->where('id',$live_stream_id)->firstOrFail();
            // $student_teacher_on_call_package = StudentTeacherOnCallPackage::where('id',$student_teacher_on_call_live_streaming->student_teacher_on_call_package_id)->where('student_id',$student_teacher_on_call_live_streaming->student_id)->firstOrFail();
            $teacher_on_call_review = LiveClassReview::where('student_teacher_on_call_live_streaming_id',$student_teacher_on_call_live_streaming->id)->firstOrFail();
            $teacher_on_call_review->update([
                'teacher_rating' => $request->rating,
                'teacher_review' => $request->review,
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
    public function interviewMessages($student_teacher_on_call_live_streaming_id)
    {
        try {
            $student = Student::findOrFail(Auth::guard('student')->user()->id);
            $student_teacher_on_call_live_streaming = StudentTeacherOnCallLiveStreaming::where('student_id',$student->id)->where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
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
    public function addinterviewMessage(Request $request,$student_teacher_on_call_live_streaming_id)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'message' => 'required',
            'attachment' => 'nullable',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $student = Student::findOrFail(Auth::guard('student')->user()->id);
                $student_teacher_on_call_live_streaming = LiveClassSchedule::where('id',$student_teacher_on_call_live_streaming_id)->firstOrFail();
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
    //interview streaming end
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }
    
    public function handleGoogleCallback(Request $request)
    {
        try {
    
            $user = Socialite::driver('google')->user();
     
            $finduser = Student::where('google_id', $user->id)->first();
     
            if($finduser){
                $currentUserInfo = GeoIP::getLocation($request->ip());
                        $session = Str::random(40);
                        Student::where('id',$finduser->id)->update([
                            'session_identifier' => $session,
                            // 'device_type'=>Agent::platform(),
                            // 'device_name'=>Agent::device(),
                            'location'=>$currentUserInfo->country.",".$currentUserInfo->state_name.",".$currentUserInfo->city,
                            'ip'=>$request->ip(),
                            'loggedin_at'=>date('Y-m-d H:i:s'),
                            ]);
                        Session::put('session_identifier', $session);
     
                Auth::guard('student')->login($finduser);
    
                return redirect('/');
     
            }else{
                
                while(true) {
                    $registration_number='SRN-'.random_int(1000000, 9999999);
                    if (!Student::where('registration_number',$registration_number)->exists()) {
                        break;
                    }
                }
                $get_name = mb_substr(str_replace(' ', '', $request->name), 0, 5);
                $get_contact = mb_substr($request->contact,-5);
                $studentData=array(
                    'name' => $user->name,
                    'email' => $user->email,
                    'google_id'=> $user->id,
                    'dob' => Null,
                    'gender' => Null,
                    'address' => Null,
                    
                    'password' => Hash::make($user->name),
                    'registration_number' => $registration_number,
                    'referral_code' => $get_name.$get_contact,
                    'wallet_amount' => 0,
                    'status' => 'active',
                );
                $session = Str::random(40);
                $newUser = Student::create($studentData);
                $currentUserInfo = GeoIP::getLocation($request->ip());
                Student::where('id',$newUser->id)->update([
                            'session_identifier' => $session,
                            // 'device_type'=>Agent::platform(),
                            // 'device_name'=>Agent::device(),
                            'location'=>$currentUserInfo->country.",".$currentUserInfo->state_name.",".$currentUserInfo->city,
                            'ip'=>$request->ip(),
                            'loggedin_at'=>date('Y-m-d H:i:s'),
                            ]);
    
                        Auth::guard('student')->login($newUser);
     
                return redirect('/');
            }
    
        } catch (Exception $e) {
            dd($e->getMessage());
        }
    }
    
    public function livestreamingzoom(){
        $meeting=['id'=>84639242132,'password'=>'b144re'];
        $teacher = ['first_name'=>'raushan12','email'=>'abcd234@gmail.com'];
        $token = \App\Traits\ZoomTrait::generatetoken();
        $signature = \App\Traits\ZoomTrait::generateSignature($meeting['id'],0);
        return view('front.live-streaming-zoom',compact('meeting','teacher','token','signature'));
    }
}