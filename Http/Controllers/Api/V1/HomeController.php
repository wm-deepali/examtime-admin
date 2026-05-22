<?php

namespace App\Http\Controllers\Api\V1;
//models
use App\TrainingResource as TrainingResources;
use App\{
    OfferImage,
    AboutUs,
    TestSeriesDetail,
    AppDownloadRequest,
    Blog,
    BlogComment,
    BookDemo,
    CastCategory,
    City,
    CompetitiveCommission,
    CompetitiveTopic,
    CookiePolicy,
    Country,
    CurrentAffair,
    Cutoff,
    DemoClass,
    DemoEnquiry,
    PercentageSystem,
    ExamCategory,
    ExamFeature,
    Faq,
    FreeOffering,
    GeneralSetting,
    GstSetting,
    HomePageBanner,
    InstituteFeature,
    InstituteFeatureDetail,
    InterviewPackage,
    Introduction,
    JoinTeam,
    LiveClassConsultation,
    LiveClassPackage,
    LandingPageWidget,
    ManageQuiz,
    ManageQuizQuestion,
    MemberShipResourceModal,
    News,
    NewsletterSubscriber,
    PreviousYearTestSeries,
    PrivacyPolicy,
    ReferralMaster,
    RefundAndCancellation,
    Slider,
    StartPreperation,
    State,
    ReportAbuse,
    Student,
    StudentCart,
    StudentCartUnauth,
    StudentQuiz,
    StudentQuizQuestion,
    StudentWalletHistory,
    Subject,
    TeacherOnCallPackage,
    TermsAndCondition,
    Teacher,
    Team,
    Test,
    Testimonial,
    TestSeries,
    TestSeriesCategory,
    UpcomingExam,
    User,
    WishlistUnauth,
    TeacherType,
    TeacherEducation,
    TeacherDocument,
    TeacherMobileNumber,
    TeacherEmailVerification,
    TeacherFeedback,
    StudentTestAttempt,
    Studentpackage,
    LiveClassMembershipStudent,
    StudentTeacherOnCallPackage,
    InterviewMembershipStudent

};
use App\Http\Resources\{
    ExamCategoryResource,
    FreeTestPaperResource,
    HeaderCategoryResource,
    LiveClassCommissionResourcce,
    PreviousyearTestResource,
    PreviousyearTestSeriesResource,
    StudentCartResource,
    TestPaperDetailResource,
    TestPaperDetailsResource,
    TestPaperResource,
    TestPaperPackageResource,
    TestSeriesResource,
    TestPaperPremiumResource,
    TestSeriesByExamCategoryResource,
    TrainingResource,
    FeedbackResource,
    TeacherProfileResource,
    WishlistUnauthResource
};
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Jenssegers\Agent\Agent;
use Stevebauman\Location\Facades\Location;
use Torann\GeoIP\Facades\GeoIP;
use Session;
use Validator;
use App\Http\Resources\StudentResource;
use Illuminate\Database\Eloquent\Builder;
class HomeController extends Controller
{
    public function headercategory()
    {
        $data = CompetitiveCommission::where('status', 'active')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'desc')
            ->get();
        //   $data = CompetitiveCommission::with([
        //     'active_parent_exam_categories:id,competitive_commission_id,name,slug'
        // ])
        // ->select('id', 'name', 'slug')
        // ->where('status', 'active')
        // ->get();

        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => HeaderCategoryResource::collection($data),
        ], 200);
    }

    public function exaamcategorybycomission($slug)
    {
        $comdata = CompetitiveCommission::where('slug', $slug)->first();

        if (!$comdata) {
            return response()->json([
                'success' => false,
                'message' => 'Commission not found'
            ], 404);
        }

        // =========================
        // EXAM CATEGORY
        // =========================
        $data = ExamCategory::whereNull('parent_id')
            ->where('competitive_commission_id', $comdata->id)
            ->where('status', 'active')
            ->get();

        // =========================
        // CUTOFF (LAST 5 YEARS)
        // =========================
        $yearLimit = Carbon::now()->subYears(5)->year;

        $cutoffs = Cutoff::where('competitive_commission_id', $comdata->id)
            ->with('casts:id,name')
            ->where('year', '>=', $yearLimit)
            ->orderBy('year', 'DESC')
            ->get(['year', 'out_of', 'mark', 'cast_category_id']);

        $groupedCutoffs = $cutoffs->groupBy(fn($item) => $item->casts->id);

        $result = [];

        foreach ($groupedCutoffs as $items) {
            $result[] = [
                'cast' => [
                    'name' => $items->first()->casts->name,
                ],
                'data' => $items->map(fn($item) => [
                    'year' => $item->year,
                    'mark' => $item->mark,
                    'total_marks' => $item->out_of ?? 0,
                ]),
            ];
        }

        // =========================
        // FAQ
        // =========================
        $faqs = Faq::where('faq_comissions', $comdata->id)
            ->where('status', 'active')
            ->get(['question', 'answer']);

        // =========================
        // 🔥 STUDENT COUNT (IMPORTANT)
        // =========================

        $studentIds = collect()

            // Test Series
            ->merge(
                Studentpackage::whereHas('student')
                    ->whereHas('studentpackagedetails', function ($q) use ($comdata) {
                        $q->where('competitive_commission_id', $comdata->id);
                    })
                    ->pluck('student_id')
            )

            // Live Classes
            ->merge(
                LiveClassMembershipStudent::whereHas('student')
                    ->where('competitive_commission_id', $comdata->id)
                    ->pluck('student_id')
            )


            // Interviews
            ->merge(
                InterviewMembershipStudent::whereHas('student')
                    ->where('competitive_commission_id', $comdata->id)
                    ->pluck('student_id')
            )

            ->unique();

        // =========================
// 🔥 STUDENT COUNT (FINAL)
// =========================

        // REAL UNIQUE STUDENTS (already calculated)
        $realStudents = $studentIds->count();

        // DISPLAY COUNTS

        $testSeriesDisplay = \App\TestSeries::where('competitive_commission_id', $comdata->id)
            ->where('is_current_version', 1)
            ->where('status', 'active')
            ->where('disabled', 'no')
            ->sum('display_student_count');

        $liveClassDisplay = \App\LiveClassPackage::where('competitive_commission_id', $comdata->id)
            ->where('status', 'active')
            ->sum('display_student_count');

        $interviewDisplay = \App\InterviewPackage::where('competitive_commission_id', $comdata->id)
            ->where('status', 'active')
            ->sum('display_student_count');

        // TOTAL
        $totalDisplay = $testSeriesDisplay + $liveClassDisplay + $interviewDisplay;

        // FINAL
        $studentCount = $totalDisplay + $realStudents;

        $comdata['students_enrolled'] = $studentCount;

        // =========================
        // RESPONSE
        // =========================
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => ExamCategoryResource::collection($data),
            'comdata' => $comdata,
            'cutoffs' => $result,
            'faqs' => $faqs,
        ], 200);
    }

    public function getchildexmacategorybyparent($id)
    {
        $data = ExamCategory::where('parent_id', $id)->where('status', 'active')->get();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => ExamCategoryResource::collection($data),
        ], 200);
    }
    public function getparentexmacategorybychild($id)
    {
        $datas = ExamCategory::where('id', $id)->where('status', 'active')->first();
        $data = ExamCategory::where('id', $datas->parent_id)->where('status', 'active')->get();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => ExamCategoryResource::collection($data),
        ], 200);
    }
    public function exmacategory()
    {
        $data = ExamCategory::whereNull('parent_id')->where('status', 'active')->get();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => ExamCategoryResource::collection($data),
        ], 200);
    }

    public function exmasubcategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|integer|exists:exam_categories,id',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $data = ExamCategory::where('parent_id', $request->category_id)->where('status', 'active')->get(['id', 'name as subcategory_name']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function slider()
    {
        $data = Slider::where('status', 'active')->get();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function examfeature()
    {
        $data = ExamFeature::first();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function competitivecomission()
    {
        $data = CompetitiveCommission::where('status', 'active')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'desc')
            ->with('competitive_comission_tab')->get(['id', 'name as exam_type', 'image', 'slug', 'title']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function competitivecomissiondetail($slug)
    {
        $data = CompetitiveCommission::where('slug', $slug)->where('status', 'active')->with('competitive_comission_tab')->first();
        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'Data not found'
            ], 404);
        }


        $data->makeHidden(['interview', 'updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function upcomingexam()
    {
        $data = [['id' => 1, 'exam_level' => 'State Level'], ['id' => 2, 'exam_level' => 'National Level'], ['id' => 3, 'exam_level' => 'All Level']];
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function upcomingexamcomission()
    {
        $examid = UpcomingExam::where('status', 'active')->pluck('competitive_commission_id')->toArray();
        $data = CompetitiveCommission::whereIn('id', $examid)->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function upcomingexamcategory($id)
    {
        $examid = UpcomingExam::where('status', 'active')->where('competitive_commission_id', $id)->pluck('exam_category_id')->toArray();
        $data = ExamCategory::whereIn('id', $examid)->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function upcomingexamlist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_level_id' => 'required|integer|in:1,2,3',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $data = UpcomingExam::with('competitive_commission:id,name')->with('exam_category:id,name')->where('status', 'active');

        if ($request->exam_level_id == 1) {
            $data->where('examination_level', 'state_level');
        } elseif ($request->exam_level_id == 2) {
            $data->where('examination_level', 'national_level');
        }
        if ($request->competitive_commission_id) {
            $data->where('competitive_commission_id', $request->competitive_commission_id);
        }
        if ($request->exam_category_id) {
            $data->where('exam_category_id', $request->exam_category_id);
        }
        if ($request->sort_by) {
            if ($request->sort_by == "recent") {
                $data->orderBy('start_date', 'desc');
            }
            if ($request->sort_by == "asc") {
                $data->orderBy('name', 'asc');
            }
            if ($request->sort_by == "desc") {
                $data->orderBy('name', 'desc');
            }

        }

        $results = $data->get();

        $results->makeHidden(['deleted_at', 'updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $results,
        ], 200);
    }
    public function upcomingexamdetail($id)
    {
        $data = UpcomingExam::with('competitive_commission:id,name')->with('exam_category:id,name')->where('status', 'active')->where('id', $id);

        // if ($request->exam_level_id == 1) {
        //     $data->where('examination_level', 'state_level'); 
        // } elseif ($request->exam_level_id == 2) {
        //     $data->where('examination_level', 'national_level');
        // }

        $results = $data->first();
        if ($results) {
            $results->makeHidden(['deleted_at', 'updated_at', 'created_at', 'status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $results,
        ], 200);
    }
    public function upcomingexambycomission($competitive_commission_id)
    {
        $data = UpcomingExam::where('status', 'active')->where('competitive_commission_id', $competitive_commission_id);

        $results = $data->get();

        $results->makeHidden(['deleted_at', 'updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $results,
        ], 200);
    }

    public function faqs($type = "")
    {
        if ($type) {
            $data = Faq::where('status', 'active')->where('faq_for', $type)->where('faq_categories', $type)->get(['id', 'faq_for', 'faq_comissions', 'question as title', 'answer as description']);
        } else {
            $data = Faq::where('status', 'active')->get(['id', 'faq_for', 'faq_comissions', 'question as title', 'answer as description', 'faq_categories']);
        }
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }


    public function privacypolicy()
    {
        $data = PrivacyPolicy::first();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function termsandcondition()
    {
        $data = TermsAndCondition::first();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function refundandcancellation()
    {
        $data = RefundAndCancellation::first();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function cookiepolicy()
    {
        $data = CookiePolicy::first();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function country()
    {
        $data = Country::all();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function state($id)
    {
        $data = State::where('country_id', $id)->get();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at', 'country_id']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function city($id)
    {

        $data = City::where('state_id', $id)->get();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at', 'state_id']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function currentaffairs()
    {
        $data = CurrentAffair::where('status', 'active')->orderBy('date', 'DESC')->get();
        $data->makeHidden(['deleted_at', 'updated_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function currentaffairslatest()
    {
        $data = CurrentAffair::where('status', 'active')->orderBy('date', 'DESC')->limit(10)->get();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function JoinOurTeam(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:20',
            'email' => 'required|email|max:55',
            'post_applied' => 'required|string|max:255',
            'experience' => 'required|string|max:255',
            'gender' => 'required|string|max:10',
            'date_of_birth' => 'required|date',
            'educational_qualification' => 'required|string|max:255',
            'full_address' => 'required|string',
            'country' => 'required|integer',
            'state' => 'required|integer|exists:states,id',
            'city' => 'required|integer|exists:cities,id',
            'pin_code' => 'required|max:6',
            'cv_file' => 'required|mimes:pdf|max:4096', // PDF file, max 2MB
            //  'cv_thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ], [
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old.',
        ]);
        if ($validator->passes()) {
            try {
                $data = $request->all();
                if ($request->hasFile('cv_file')) {
                    $data['cv_file'] = $request->cv_file->store('career');
                }
                $data['date_of_birth'] = date('Y-m-d', strtotime($request->date_of_birth));
                // if($request->hasFile('cv_thumbnail')){
                //     $data['cv_thumbnail'] = $request->cv_thumbnail->store('career-cv');
                // }
                \App\CareerEnquiry::create($data);
                return response()->json([
                    'success' => true,
                    'message' => 'Send Successfully!'
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }
    public function addcareerenquiry(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:20',
            'email' => 'required|email|max:55',
            'post_applied' => 'required|string|max:255',
            'experience' => 'required|string|max:255',
            'gender' => 'required|string|max:10',
            'date_of_birth' => 'required|date',
            'educational_qualification' => 'required|string|max:255',
            'full_address' => 'required|string',
            'country' => 'required|integer',
            'state' => 'required|integer|exists:states,id',
            'city' => 'required|integer|exists:cities,id',
            'pin_code' => 'required|max:6',
            'cv_file' => 'required|mimes:pdf|max:4096', // PDF file, max 2MB
            // 'cv_thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ], [
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old.',
        ]);
        if ($validator->passes()) {
            try {
                $data = $request->all();
                if ($request->hasFile('cv_file')) {
                    $data['cv_file'] = $request->cv_file->store('career');
                }
                $data['date_of_birth'] = date('Y-m-d', strtotime($request->date_of_birth));
                // if($request->hasFile('cv_thumbnail')){
                //     $data['cv_thumbnail'] = $request->cv_thumbnail->store('career-cv');
                // }
                \App\CareerEnquiry::create($data);
                return response()->json([
                    'success' => true,
                    'message' => 'Send Successfully!'
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }
    public function contactenquiry(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required|string|max:255',
            'mobile_number' => 'required|digits:10',
            'email' => 'required|email|max:55',
            'request_for' => 'required|in:Services,Other',
            'detail' => 'nullable',
            'others' => 'nullable',
        ]);
        if ($validator->passes()) {
            try {
                $data = $request->all();
                $data['email_id'] = $request->email;
                \App\ContactEnquiry::create($data);
                return response()->json([
                    'success' => true,
                    'message' => 'Send Successfully!'
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage(),
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }
    public function testseries()
    {
        $data = CompetitiveCommission::where('status', 'active')->has('active_parent_exam_categories')->inRandomOrder()->get();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => TestSeriesResource::collection($data),
        ], 200);
    }
    public function jobopenings()
    {
        $data = \App\JobOpening::where('status', 'Open')->latest()->get();
        $data->makeHidden(['status', 'created_at', 'updated_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }


    public function popularpackages()
    {
        $data = CompetitiveCommission::where('status', 'active')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'desc')
            ->whereHas('test_series', function ($query) {
                $query->where('show_as_popular', 'yes');
            })->inRandomOrder()->get();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => TestPaperPackageResource::collection($data),
        ], 200);
    }

    public function startpreparations()
    {
        $data = StartPreperation::where('status', 'active')->latest()->get();
        $data->makeHidden(['updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function subscribenewsletter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:newsletter_subscribers,email',
        ]);

        if ($validator->passes()) {
            try {
                $subscriber = NewsletterSubscriber::create([
                    'email' => $request->email,
                ]);

                // ✅ Send welcome email

                try {
                    \Mail::to($request->email)->send(new \App\Mail\NewsletterWelcomeMail());

                    \Log::info('Mail sent successfully to: ' . $request->email);

                    return response()->json([
                        'success' => true,
                        'message' => 'Mail sent successfully'
                    ]);

                } catch (\Exception $e) {

                    \Log::error('Mail failed: ' . $e->getMessage());

                    return response()->json([
                        'success' => false,
                        'message' => 'Mail failed',
                        'error' => $e->getMessage()
                    ]);
                }
                return response()->json([
                    'success' => true,
                    'message' => 'Subscribed successfully!'
                ]);
            } catch (\Exception $ex) {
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

    public function appdownloadrequest(Request $request)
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
                    'message' => 'Send Successfully!'
                ]);
            } catch (\Exception $ex) {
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
    public function quizList()
    {
        $currentDate = Carbon::now()->toDateString();
        $data = ManageQuiz::where('status', 'active')->where('schedule_date', '<=', $currentDate)->orderBy('schedule_date', 'desc')->get();
        $data->makeHidden(['updated_at', 'created_at']);

        $topResults = StudentQuiz::with('student:id,name')
            ->select(
                'id',
                'student_id',
                DB::raw('(mark_obtained / max_mark * 100) as percentage'),
                'total_time_taken'
            )
            ->whereHas('student')
            ->orderByDesc('percentage')
            ->orderBy('total_time_taken')
            ->limit(3) // You can adjust this limit if needed
            ->get()
            ->map(function ($item) {
                // Convert total_time_taken (in seconds) â†’ minutes
                $item->time_in_mins = round($item->total_time_taken / 60, 2);
                return $item;
            });

        // --- Assign rank manually with tie handling ---
        $rankedResults = collect();
        $prevPercentage = null;
        $prevTime = null;
        $currentRank = 0;
        $actualPosition = 0;

        foreach ($topResults as $item) {
            $actualPosition++;

            // Check if this record has the same score & time as the previous one
            if ($item->percentage == $prevPercentage && $item->total_time_taken == $prevTime) {
                // Same as previous, keep same rank
                $item->rank = $currentRank;
            } else {
                // New unique score/time, increase rank
                $currentRank = $actualPosition;
                $item->rank = $currentRank;
            }

            // Store current for next comparison
            $prevPercentage = $item->percentage;
            $prevTime = $item->total_time_taken;

            // Add position titles for top 3
            $positions = [
                1 => 'Champion',
                2 => 'Runner Up',
                3 => '2nd Runner Up',
            ];

            $rankedResults->push([
                'id' => $item->id,
                'rank' => $item->rank,
                'name' => $item->student->name ?? null,
                'percentage' => round($item->percentage, 2),
                'position' => $positions[$item->rank] ?? null,
                'time_in_mins' => $item->time_in_mins,
            ]);
        }

        $topIds = StudentQuiz::with('student:id')
            ->select(
                'id',
                'student_id',
                DB::raw('(mark_obtained / max_mark * 100) as percentage'),
                'total_time_taken'
            )
            ->whereHas('student')
            ->orderByDesc('percentage')
            ->orderBy('total_time_taken')
            ->limit(3)
            ->pluck('student_id')
            ->toArray();

        if (isset($topIds) && !empty($topIds)) {
            $allresult = $topresult = StudentQuiz::with('student:id,name')
                ->select(
                    'id',
                    'student_id',
                    DB::raw('(mark_obtained / max_mark * 100) as percentage'),
                    'total_time_taken'
                )
                ->whereHas('student')
                ->whereNotIn('student_id', $topIds)
                ->orderByDesc('percentage')
                ->orderBy('total_time_taken')
                ->limit(10)
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'id' => $item->id,
                        'rank' => $index + 1, // assign rank manually
                        'name' => $item->student->name ?? null,
                        'percentage' => round($item->percentage, 2),
                    ];
                });
        } else {
            $allresult = $topresult = StudentQuiz::with('student:id,name')
                ->select(
                    'id',
                    'student_id',
                    DB::raw('(mark_obtained / max_mark * 100) as percentage'),
                    'total_time_taken'
                )
                ->whereHas('student')
                ->orderByDesc('percentage')
                ->orderBy('total_time_taken')
                ->limit(3)
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'id' => $item->id,
                        'rank' => $index + 1, // assign rank manually
                        'name' => $item->student->name ?? null,
                        'percentage' => round($item->percentage, 2),
                    ];
                });
        }
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
            'top_result' => $rankedResults,
            'all_result' => $allresult,
        ], 200);
    }
    public function managequiz($slug)
    {
        $currentDate = Carbon::now()->toDateString();
        // $data = ManageQuiz::where('status','active')->latest()->first();
        $data = ManageQuiz::where('status', 'active')->where('slug', $slug)->first();

        if ($data) {
            $quizquestion = ManageQuizQuestion::where('quiz_id', $data->id)->latest()->get(['question', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e']);
            $data['questions'] = $quizquestion;
            $data->makeHidden(['updated_at', 'created_at', 'status']);
        }



        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function exmacategorybyslug($slug)
    {
        $data = ExamCategory::where('slug', $slug)->where('status', 'active')->first();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => new ExamCategoryResource($data),
        ], 200);
    }

    public function fetchTestSeriesByExamCategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_category_ids' => 'required|array',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        try {

            //  print_r($allchildcategories);
            //  die();
            $exam_category_ids = array_filter($request->exam_category_ids);
            $exam_categories = ExamCategory::whereIn('id', $exam_category_ids)->where('status', 'active')->has('active_test_series_categories')->get();
            return response()->json([
                "success" => true,
                'message' => 'Get Successfully!',
                "data" => TestSeriesByExamCategoryResource::collection($exam_categories)
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }

    public function testseriesdetail(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'exam_category_slug' => 'required',
            // 'eaxam_sub_category_slug' => 'required',
            'type' => 'required|in:previous_year,normal,free',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        try {
            $exam_category = ExamCategory::where('slug', $request->exam_category_slug)->without('childs')->where('status', 'active')->firstOrFail();
            $exam_category1 = ExamCategory::where('slug', $request->exam_category_slug)->without('childs')->where('status', 'active')->firstOrFail();

            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);
            $type = $request->type ?? "normal";
            $papertypes = [];
            $exam_sub_category = ExamCategory::whereIn('id', $allchildcategories)->where('status', 'active')->get(['id', 'name', 'slug']);
            // $test_series_category = TestSeriesCategory::where('slug',$request->test_series_category_slug)->where('status','active')->firstOrFail();
            if ($type == "normal") {

                $free_test_year = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('testmode', 'free')
                    ->where('paper_type', 'normal')
                    ->where('status', 'active')

                    ->where('disabled', 'no')
                    // ->inRandomOrder()
                    ->count();
                //     $free_test_in_exam_categories = Test::where('exam_type','category_wise')
                //     ->whereIn('exam_category_id',$allchildcategories)
                //     ->where('testmode','free')
                //     ->where('paper_type','normal')
                //     ->where('status','active')
                //   //  ->orderBy('previous_year','DESC')
                //     ->where('disabled','no')
                //   // ->inRandomOrder()
                //     ->get();


                //     $premium_test_in_exam_categories = Test::where('exam_type','category_wise')
                //     ->whereIn('exam_category_id',$allchildcategories)
                //     ->where('testmode','paid')
                //     ->where('paper_type','normal')
                //     ->where('status','active')
                //     ->where('disabled','no')
                //   // ->inRandomOrder()
                //     ->get();

                $combo_ids = TestSeries::where('exam_category_id', $exam_category->id)
                    ->where('is_current_version', 1)
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->pluck('id');

                $premium_test_series = TestSeries::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('status', 'active')
                    ->whereNotIn('id', $combo_ids)
                    ->orderBy('exam_category_id', 'asc')
                    ->where('disabled', 'no')
                    ->get();
                $combo_test_series = TestSeries::where('exam_category_id', $exam_category->id)
                    ->where('is_current_version', 1)
                    ->where('status', 'active')
                    ->orderBy('exam_category_id', 'asc')
                    ->where('disabled', 'no')
                    ->get();
                $testTypes = Test::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('exam_type', 'category_wise')
                    ->where('paper_type', 'normal')
                    ->where('status', 'active')
                    //->where('testmode','paid')
                    ->where('disabled', 'no')
                    ->selectRaw('test_type, COUNT(*) as count')
                    ->groupBy('test_type')
                    ->get();

                $testTypesWithCounts = $testTypes->mapWithKeys(function ($item) {
                    return [$item->test_type => $item->count];
                })->toArray();

            }


            if ($type == "previous_year") {
                $free_test_year = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('testmode', 'free')
                    ->where('paper_type', 'previous_year')
                    ->where('status', 'active')
                    ->orderBy('previous_year', 'DESC')
                    ->where('disabled', 'no')
                    // ->inRandomOrder()
                    ->count();

                // $prev_year_test_series = PreviousYearTestSeries::where('exam_category_id',$exam_sub_category->id)
                // // ->where('test_series_category_id',$test_series_category->id)
                // ->where('status','active')
                // ->inRandomOrder()
                // ->where('disabled','no')
                // ->get();
                //  $prev_year_test_series = TestSeries::where('exam_category_id',$exam_sub_category->id)
                // // ->where('test_series_category_id',$test_series_category->id)
                // ->where('test_type','paid')
                // ->where('status','active')
                // ->inRandomOrder()
                // ->where('disabled','no')
                // ->get();
                //     $prev_year_tests = Test::whereIn('exam_category_id',$allchildcategories)
                //     ->where('exam_type','category_wise')
                //     ->where('paper_type','previous_year')
                //     // ->where('testmode','paid')
                //     ->where('status','active')
                //   // ->inRandomOrder()
                //     ->orderBy('previous_year','DESC')
                //     ->where('disabled','no')
                //     ->get();
                $lowestYear = Test::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('exam_type', 'category_wise')
                    ->where('paper_type', 'previous_year')
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->min('previous_year');

                $highestYear = Test::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('exam_type', 'category_wise')
                    ->where('paper_type', 'previous_year')
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->max('previous_year');
                $language = Test::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('exam_type', 'category_wise')
                    ->where('paper_type', 'previous_year')
                    ->distinct('language')
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->pluck('language');
                $testTypes = Test::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('exam_type', 'category_wise')
                    ->where('paper_type', 'previous_year')
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->selectRaw('test_type, COUNT(*) as count')
                    ->groupBy('test_type')
                    ->get();

                // Convert the results to an associative array
                $testTypesWithCounts = $testTypes->mapWithKeys(function ($item) {
                    return [$item->test_type => $item->count];
                })->toArray();


            }
            //           $subjectwise = CompetitiveTopic::whereIn("exam_category_id",$allchildcategories)->whereNull('parent_id')->get(['id','name']);
            //         $chapterwise = CompetitiveTopic::whereIn("exam_category_id",$allchildcategories)->whereHas('parent', function($query) {
            //     $query->whereNull('parent_id');})->get(['id','name']);
            //         $topicwise = CompetitiveTopic::whereIn("exam_category_id",$allchildcategories) ->whereHas('parent', function($query) {
            //     $query->whereNotNull('parent_id');
            // })->get(['id','name']);
            // $currentaffairs = CompetitiveTopic::whereIn("exam_category_id",[240])->whereNull('parent_id')->get(['id','name']);
            $data = [];
            if ($type == "previous_year") {
                $papertypes1 = [
                    'free_paper' => 'Free Paper',
                    'full_test' => 'Full Test',
                    'subject_wise' => 'Subject Wise',
                ];

                $testTypeKeys = $testTypes->pluck('test_type')->toArray();
                $papertypes = array_filter($papertypes1, function ($key) use ($testTypeKeys) {
                    return in_array($key, $testTypeKeys);
                }, ARRAY_FILTER_USE_KEY);
            } else if ($type == "normal") {
                $papertypes1 = [
                    'free_paper' => 'Free Paper',
                    'full_test' => 'Full Test',
                    'subject_wise' => 'Subject Wise',
                    'chapter_wise' => 'Chapter Wise',
                    'topic_wise' => 'Topic Wise',
                    'current_affairs' => 'Current Affairs',
                    'previous_year' => 'Previous Year',
                ];


                $testTypeKeys = $testTypes->pluck('test_type')->toArray();

                $papertypes = array_filter($papertypes1, function ($key) use ($testTypeKeys) {
                    return in_array($key, $testTypeKeys);
                }, ARRAY_FILTER_USE_KEY);
            }
            $papertypesc = [
                'free_paper' => 'Free Paper',
                'full_test' => 'Full Test',
                'subject_wise' => 'Subject Wise',
                'chapter_wise' => 'Chapter Wise',
                'topic_wise' => 'Topic Wise',
                'current_affairs' => 'Current Affairs',
                'previous_year' => 'Previous Year',
            ];
            if ($type == "normal") {

                $mappedResults = array_map(function ($key) use ($testTypesWithCounts) {
                    return array_key_exists($key, $testTypesWithCounts) ? $testTypesWithCounts[$key] : 0;
                }, array_keys($papertypesc));

                // Combine the paper types with the mapped results to form the final array
                $finalResults = array_combine(array_keys($papertypesc), $mappedResults);
                $finalResults['free_paper'] = $free_test_year;




                // ✅ ADD STUDENT ENROLLED IN PREMIUM SERIES
                foreach ($premium_test_series as $series) {

                    $real_count = \App\Studentpackagedetail::where('test_series_id', $series->id)
                        ->whereHas('student_package', function ($q) {
                            $q->where('payment_status', 'paid');
                        })
                        ->distinct('student_id')
                        ->count('student_id');

                    $display_count = $series->display_student_count > 0
                        ? $series->display_student_count + $real_count
                        : $real_count;

                    $series->student_enrolled = $display_count;
                }

                // ✅ ADD STUDENT ENROLLED IN COMBO SERIES
                foreach ($combo_test_series as $series) {

                    $real_count = \App\Studentpackagedetail::where('test_series_id', $series->id)
                        ->whereHas('student_package', function ($q) {
                            $q->where('payment_status', 'paid');
                        })
                        ->distinct('student_id')
                        ->count('student_id');

                    $display_count = $series->display_student_count > 0
                        ? $series->display_student_count + $real_count
                        : $real_count;

                    $series->student_enrolled = $display_count;
                }

                $data = [
                    //  "freetest" => FreeTestPaperResource::collection($free_test_in_exam_categories),
                    //  "paidtest" => TestPaperPremiumResource::collection($premium_test_in_exam_categories),
                    "testseries" => TestPaperDetailResource::collection($premium_test_series),
                    "combotestseries" => TestPaperDetailResource::collection($combo_test_series),
                    'testtype' => $finalResults,

                ];
            }
            if ($type == "previous_year") {
                $mappedResults = array_map(function ($key) use ($testTypesWithCounts) {
                    return array_key_exists($key, $testTypesWithCounts) ? $testTypesWithCounts[$key] : 0;
                }, array_keys($papertypesc));

                // Combine the paper types with the mapped results to form the final array
                $finalResults = array_combine(array_keys($papertypesc), $mappedResults);
                $finalResults['free_paper'] = $free_test_year;



                $data = [
                    'lowestyear' => $lowestYear,
                    'highestyear' => $highestYear,
                    'language' => $language,
                    'testtype' => $finalResults,
                    // "freetest" => FreeTestPaperResource::collection($free_test_previous_year),
                    // "paidtest" => PreviousyearTestResource::collection($prev_year_tests),
                    // "testseries" => PreviousyearTestSeriesResource::collection($prev_year_test_series),
                    //  "testseries" => TestPaperDetailResource::collection($prev_year_test_series),
                ];
            }
            if ($type == "free") {
                $language = Test::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('exam_type', 'category_wise')
                    ->where('testmode', 'free')
                    ->distinct('language')
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->pluck('language');
                $testTypes = Test::whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->where('exam_type', 'category_wise')
                    ->where('testmode', 'free')
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->selectRaw('test_type, COUNT(*) as count')
                    ->groupBy('test_type')
                    ->get();


                $free_test_year = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('testmode', 'free')
                    ->where('status', 'active')
                    ->orderBy('previous_year', 'DESC')
                    ->where('disabled', 'no')
                    // ->inRandomOrder()
                    ->count();

                // Convert the results to an associative array
                $testTypesWithCounts = $testTypes->mapWithKeys(function ($item) {
                    return [$item->test_type => $item->count];
                })->toArray();
                $mappedResults = array_map(function ($key) use ($testTypesWithCounts) {
                    return array_key_exists($key, $testTypesWithCounts) ? $testTypesWithCounts[$key] : 0;
                }, array_keys($papertypesc));

                // Combine the paper types with the mapped results to form the final array
                $finalResults = array_combine(array_keys($papertypesc), $mappedResults);
                $finalResults['free_paper'] = $free_test_year;
                $data = [
                    'language' => $language,
                    'testtype' => $finalResults,
                    // "freetest" => FreeTestPaperResource::collection($free_test_previous_year),
                    // "paidtest" => PreviousyearTestResource::collection($prev_year_tests),
                    // "testseries" => PreviousyearTestSeriesResource::collection($prev_year_test_series),
                    //  "testseries" => TestPaperDetailResource::collection($prev_year_test_series),
                ];
            }


            $test_series_category = ExamCategory::whereIn('id', $allchildcategories)->has('test_series')->where('status', 'active')->get(['id', 'name', 'slug']);
            $faqs = Faq::where('faq_comissions', $exam_category->competitive_commission_id)->where('status', 'active')->get(['question', 'answer']);
            if ($type != "free") {
                $sub_categorytest = ExamCategory::whereIn('id', $exam_category->getAllChildren()->pluck('id')->toArray())
                    ->whereHas('test', function ($query) use ($request) {
                        $query->where('testmode', 'free')
                            ->where('is_current_version', 1)

                            ->whereNull('deleted_at');
                    })
                    ->where('status', 'active')
                    ->whereNull('deleted_at')
                    ->select('id', 'name', 'slug')
                    ->orderBy('created_at', 'asc')
                    ->get();
            } else {
                $sub_categorytest = ExamCategory::whereIn('id', $exam_category->getAllChildren()->pluck('id')->toArray())
                    ->whereHas('test', function ($query) use ($request) {
                        $query->where('paper_type', $request->type)
                            ->where('is_current_version', 1)
                            ->whereNull('deleted_at');
                    })
                    ->where('status', 'active')
                    ->whereNull('deleted_at')
                    ->select('id', 'name', 'slug')
                    ->orderBy('created_at', 'asc')
                    ->get();
            }

            if ($type == "free") {
                $papertypes1 = [
                    'free_paper' => 'Free Paper',
                    'full_test' => 'Full Test',
                    'subject_wise' => 'Subject Wise',
                    'chapter_wise' => 'Chapter Wise',
                    'topic_wise' => 'Topic Wise',
                    'current_affairs' => 'Current Affairs',
                    'previous_year' => 'Previous Year',
                ];


                $testTypeKeys = $testTypes->pluck('test_type')->toArray();

                $papertypes = array_filter($papertypes1, function ($key) use ($testTypeKeys) {
                    return in_array($key, $testTypeKeys);
                }, ARRAY_FILTER_USE_KEY);
            }
            $single_arrays = [];




            foreach ($papertypes as $key => $value) {
                $single_arrays[] = [$key => $value];
            }

            if (!empty($finalResults)) {
                if (!array_key_exists('free_paper', $single_arrays)) {
                    $single_arrays[] = ['free_paper' => 'Free paper'];
                }
            }

            $papertypes22 = [
                'full_test' => 'Full Test',
                'subject_wise' => 'Subject Wise',
                'chapter_wise' => 'Chapter Wise',
                'topic_wise' => 'Topic Wise',
                'current_affairs' => 'Current Affairs',
                'previous_year' => 'Previous Year',
            ];
            foreach ($papertypes22 as $key => $value) {
                $keyExists = false;

                // Check if key already exists in any sub-array
                foreach ($single_arrays as $item) {
                    if (array_key_exists($key, $item)) {
                        $keyExists = true;
                        break;
                    }
                }

                // Only add if key doesn't exist
                if (!$keyExists) {
                    $single_arrays[] = [$key => $value];
                }
            }

            $order = [
                'free_paper',
                'full_test',
                'subject_wise',
                'chapter_wise',
                'topic_wise',
                'previous_year',
                'current_affairs'
            ];

            $sorted = [];
            foreach ($order as $key) {
                foreach ($single_arrays as $item) {
                    if (array_key_exists($key, $item)) {
                        $sorted[] = $item;
                        break;
                    }
                }
            }
            $papertypesDeatails = $this->getPaperdetails($single_arrays, $request->exam_category_slug);
            $upcomingExam = UpcomingExam::where('status', 'active')->where('exam_category_id', $exam_category->id)->get()->makeHidden(['deleted_at', 'updated_at', 'created_at', 'status']);
            //   $sub_categorytest = ExamCategory::whereIn('id',$exam_category->getAllChildren()->pluck('id')->toArray())->has('test')->where('status','active')->get(['id','name','slug']);

            // ✅ GET ALL TEST SERIES UNDER CATEGORY
            $seriesList = \App\TestSeries::whereIn('exam_category_id', $allchildcategories)
                ->where('is_current_version', 1)
                ->where('status', 'active')
                ->where('disabled', 'no')
                ->get();

            // ✅ SUM OF DISPLAY COUNTS
            $total_display = $seriesList->sum(function ($series) {
                return $series->display_student_count ?? 0;
            });

            // ✅ GET ALL SERIES IDS
            $seriesIds = $seriesList->pluck('id');

            // ✅ REAL UNIQUE STUDENTS
            $total_students = \App\Studentpackagedetail::whereIn('test_series_id', $seriesIds)
                ->whereHas('student_package', function ($q) {
                    $q->where('payment_status', 'paid');
                })
                ->distinct('student_id')
                ->count('student_id');

            // ✅ FINAL COUNT (DISPLAY + REAL)
            $exam_category1->student_enrolled = $total_display + $total_students;

            return response()->json([
                "success" => true,
                'message' => 'Get Successfully!',
                "exam_category_name" => $exam_category->name,
                "content" => $exam_category->conent,
                "image" => $exam_category->image,
                'data' => $data,
                "examsubcategory" => $exam_sub_category,
                "subcategorytest" => $sub_categorytest,
                "examcategorydata" => $exam_category1,
                "testseiepackagecategory" => $test_series_category,
                "faqs" => $faqs,
                "papertypes" => $sorted,
                "papertypesDeatails" => $papertypesDeatails,
                'upcomingExam' => $upcomingExam,
                // "type" => $type, 
                //  "subjects" => $subjectwise, 
                //  "chapterwise" => $chapterwise, 
                //  "topicwise" => $topicwise, 
                //  "currentaffairswise" => $currentaffairs, 

            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }

    public function fetsubcategorybytesttype(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_category_slug' => 'required',
            'test_type' => 'required',
            'type' => 'required|in:previous_year,normal',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        try {
            $exam_category = ExamCategory::where('slug', $request->exam_category_slug)->without('childs')->where('status', 'active')->firstOrFail();
            if (!$exam_category) {
                return response()->json([
                    'message' => 'Not Found',
                    'status' => false,
                ], 404);
            }
            // $exam_category1 = ExamCategory::where('slug',$request->exam_category_slug)->without('childs')->where('status','active')->firstOrFail();
            $sub_categorytest = ExamCategory::whereIn('id', $exam_category->getAllChildren()->pluck('id')->toArray())
                ->whereHas('test', function ($query) use ($request) {
                    $query->where('test_type', $request->test_type)
                        ->where('is_current_version', 1)
                        ->where('paper_type', $request->type)
                        ->whereNull('deleted_at');
                })
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->select('id', 'name', 'slug')
                ->get();

            // $sub_categorytest = ExamCategory::whereIn('id', $exam_category->getAllChildren()->pluck('id')->toArray())
            //                     ->has('test') // Ensures the category has associated 'test' records
            //                     ->where('tests.test_type', $request->test_type) // Filters by test_type from related 'tests'
            //                     ->where('status', 'active') // Filters by 'status' field
            //                     ->get(['id', 'name', 'slug']); 
            return response()->json([
                "success" => true,
                'message' => 'Get Successfully!',
                'data' => $sub_categorytest,

            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }


    public function fetchpackagesubcategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'package_id' => 'required|exists:test_series,id',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        try {
            $packageId = $request->package_id;

            // -----------------------------
            // 1. Load TestSeriesDetail
            // -----------------------------
            $details = TestSeriesDetail::where('test_series_id', $packageId)
                ->select('test_level_type', 'test_id')
                ->get();

            if ($details->isEmpty()) {
                return response()->json(['success' => true, 'data' => []]);
            }

            // -----------------------------
            // 2. Load ALL tests
            // -----------------------------
            $testIds = $details->pluck('test_id')->toArray();

            $tests = Test::whereIn('id', $testIds)
                ->where('status', 'active')
                ->where('is_current_version', 1)
                ->select('id', 'paper_type', 'competitive_topic_ids', 'testmode')
                ->get()
                ->keyBy('id');

            if ($tests->isEmpty()) {
                return response()->json(['success' => true, 'data' => []]);
            }

            // -----------------------------
            // 3. Load all topics
            // -----------------------------
            $allTopics = CompetitiveTopic::select('id', 'name', 'parent_id', 'competitive_commission_id', 'exam_category_id')
                ->get()
                ->keyBy('id');

            // -----------------------------
            // Helper: Get full hierarchy for a topic
            // -----------------------------
            function getTopicHierarchy($topicId, $allTopics)
            {
                $hierarchy = [];
                while ($topicId && isset($allTopics[$topicId])) {
                    array_unshift($hierarchy, [
                        'id' => $allTopics[$topicId]->id,
                        'name' => $allTopics[$topicId]->name,
                        'competitive_commission_id' => $allTopics[$topicId]->competitive_commission_id,
                        'exam_category_id' => $allTopics[$topicId]->exam_category_id
                    ]);
                    $topicId = $allTopics[$topicId]->parent_id;
                }
                return $hierarchy;
            }

            // -----------------------------
            // 4. Group tests by type
            // -----------------------------
            $grouped = [];
            foreach ($details as $d) {
                if (isset($tests[$d->test_id])) {
                    $test = $tests[$d->test_id];
                    $typeKey = ($test->testmode === 'free') ? 'free_paper' : $d->test_level_type;
                    $grouped[$typeKey][] = $test;
                }
            }

            // -----------------------------
            // 5. Labels for frontend
            // -----------------------------
            $labels = [
                'free_paper' => 'Free Papers',
                'full_test' => 'Full Test',
                'subject_wise' => 'Subject Wise',
                'chapter_wise' => 'Chapter Wise',
                'topic_wise' => 'Topic Wise',
                'current_affairs' => 'Current Affairs'
            ];

            // -----------------------------
            // 6. Desired order
            // -----------------------------
            $order = ['free_paper', 'full_test', 'subject_wise', 'chapter_wise', 'topic_wise', 'current_affairs'];

            // -----------------------------
            // 7. Build final nested structure
            // -----------------------------
            $result = [];

            foreach ($order as $type) {
                $testList = $grouped[$type] ?? [];
                if (empty($testList))
                    continue;

                $entry = [
                    'paper_type' => $labels[$type] ?? $type,
                    'slug' => $type,
                    'data' => [
                        'PYQ' => ['total' => 0, 'items' => []],
                        'Normal' => ['total' => 0, 'items' => []]
                    ]
                ];

                $childGroups = ['PYQ' => [], 'Normal' => []];

                foreach ($testList as $t) {
                    $key = ($type === 'full_test' || $t->paper_type !== 'normal') ? 'PYQ' : 'Normal';
                    $entry['data'][$key]['total']++;

                    if ($t->paper_type === 'full_test') {
                        $childName = 'Full Test';
                        if (!isset($childGroups[$key][$childName])) {
                            $childGroups[$key][$childName] = [
                                'count' => 0,
                                'id' => null,
                                'competitive_commission_id' => null,
                                'exam_category_id' => null
                            ];
                        }
                        $childGroups[$key][$childName]['count']++;
                    } elseif ($t->competitive_topic_ids) {
                        $ids = explode(',', $t->competitive_topic_ids);
                        foreach ($ids as $tid) {
                            $tid = intval($tid);
                            if (!isset($allTopics[$tid]))
                                continue;

                            $hierarchy = getTopicHierarchy($tid, $allTopics);
                            $childName = implode(' > ', array_column($hierarchy, 'name'));
                            $last = end($hierarchy);

                            if (!isset($childGroups[$key][$childName])) {
                                $childGroups[$key][$childName] = [
                                    'count' => 0,
                                    'id' => $last['id'],
                                    'competitive_commission_id' => $last['competitive_commission_id'],
                                    'exam_category_id' => $last['exam_category_id']
                                ];
                            }
                            $childGroups[$key][$childName]['count']++;
                        }
                    } else {
                        $childName = 'Full Test';
                        if (!isset($childGroups[$key][$childName])) {
                            $childGroups[$key][$childName] = [
                                'count' => 0,
                                'id' => null,
                                'competitive_commission_id' => null,
                                'exam_category_id' => null
                            ];
                        }
                        $childGroups[$key][$childName]['count']++;
                    }
                }

                // Format child items
                foreach ($childGroups as $k => $items) {
                    foreach ($items as $name => $item) {
                        $entry['data'][$k]['items'][] = array_merge($item, ['name' => $name]);
                    }
                }

                $result[] = $entry;
            }

            return response()->json([
                'success' => true,
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }

    }

    public function subject($exam_category_id, $type)
    {
        $data = CompetitiveTopic::where("exam_category_id", $exam_category_id)->whereHas('active_tests', function ($query) use ($type) {
            $query->where('paper_type', $type)
                ->where('is_current_version', 1)
                ->whereNull('deleted_at');
        })->whereNull('parent_id')->get(['id', 'name']);
        return response()->json([
            "success" => true,
            'message' => 'Get Successfully!',
            'data' => $data

        ]);
    }
    public function filtertestpaper(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_category_slug' => 'required',
            'exam_sub_category_id' => 'nullable',
            'test_type' => 'required',
            'subject_id' => 'nullable',
            'test_series_id' => 'nullable',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        try {
            $testIds = [];
            if (isset($request->test_series_id) && $request->test_series_id != "") {
                $testIds = TestSeriesDetail::where('test_series_id', $request->test_series_id)->pluck('test_id')->toArray();
            }

            $freeIds = [];
            if ($request->filled('user_id')) {
                $user = Student::find($request->input('user_id'));

                if ($user) {
                    $freeIds = StudentTestAttempt::where('student_id', $user->id)
                        ->where('purchase_type', 'free_test')
                        ->where('is_free_limit_use', 1)->pluck('test_id')->toArray();
                }
            }

            $exam_category = ExamCategory::where('slug', $request->exam_category_slug)->where('status', 'active')->firstOrFail();

            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);
            $test_type = $request->test_type;

            if ($request->test_type == "all") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)

                    ->where('testmode', 'free')
                    //->where('paper_type', 'normal')
                    //->where('test_type','full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
                if (!empty($freeIds)) {
                    $datas->whereNotIn('id', $freeIds);
                }

                //   ->where(function($q) use ($request) {
                //     $q->where('testmode','free'); // originally free tests

                //     if($request->filled('user_id')) {
                //         $user = Student::find($request->input('user_id'));
                //         if ($user) {
                //             $allowedFreeIds = StudentTestAttempt::where('student_id', $user->id)
                //                 ->where('purchase_type','free_test')
                //                 ->where('is_free_limit_use', 0)
                //                 ->pluck('test_id')->toArray();

                //             if(!empty($allowedFreeIds)){
                //                 // include these even if testmode = paid
                //                 $q->orWhereIn('id', $allowedFreeIds);
                //             }
                //         }
                //     }
                // });

            } else if ($request->test_type == "previous_year") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    //->where('testmode','paid')
                    ->where('paper_type', 'previous_year')
                    //->where('test_type','full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "subject_wise") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    //->where('testmode','paid')

                    ->where('test_type', 'subject_wise')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "chapter_wise") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    //->where('testmode','paid')
                    ->where('test_type', 'chapter_wise')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "topic_wise") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    //->where('testmode','paid')
                    ->where('test_type', 'topic_wise')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "current_affairs") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    //->where('testmode','paid')
                    ->where('test_type', 'current_affairs')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "full_test") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    //->where('testmode','paid')
                    ->where('test_type', 'full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "free_paper") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('testmode', 'free')
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    //->where('paper_type','normal')
                    // ->where('test_type','full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
                if (!empty($freeIds)) {
                    $datas->whereNotIn('id', $freeIds);
                }

                //     ->where(function($q) use ($request) {
                //     $q->where('testmode','free'); // originally free tests

                //     if($request->filled('user_id')) {
                //         $user = Student::find($request->input('user_id'));
                //         if ($user) {
                //             $allowedFreeIds = StudentTestAttempt::where('student_id', $user->id)
                //                 ->where('purchase_type','free_test')
                //                 ->where('is_free_limit_use', 0)
                //                 ->pluck('test_id')->toArray();

                //             if(!empty($allowedFreeIds)){
                //                 // include these even if testmode = paid
                //                 $q->orWhereIn('id', $allowedFreeIds);
                //             }
                //         }
                //     }
                // });
            } else {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    //->where('testmode','paid')
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    ->where('paper_type', 'normal')
                    ->when($request->test_type, function ($query, $test_type) {
                        return $query->where('test_type', $test_type);
                    })
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            }

            if ($request->subject_id) {
                $datas->whereRaw("FIND_IN_SET(?, competitive_topic_ids)", [$request->subject_id]);
            }
            // ->inRandomOrder()
            if (!empty($testIds)) {
                $datas = $datas->whereIn('id', $testIds);
            }
            if ($request->test_type == "previous_year") {
                $data = $datas->orderBy(DB::raw('CAST(SUBSTRING_INDEX(previous_year, ",", 1) AS UNSIGNED)'), 'desc')->get();
            } else {
                $data = $datas->latest()->get();
            }


            return response()->json([
                "success" => true,
                'message' => 'Get Successfully!',
                'data' => TestPaperPremiumResource::collection($data),
                //  'subcategory'=>$sub_category,

            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }
    public function filtertestpaperfree(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_category_slug' => 'required',
            'exam_sub_category_id' => 'nullable',
            'test_type' => 'required',
            'subject_id' => 'nullable',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        try {

            $freeIds = [];
            if ($request->filled('user_id')) {
                $user = Student::find($request->input('user_id'));

                if ($user) {
                    $freeIds = StudentTestAttempt::where('student_id', $user->id)
                        ->where('purchase_type', 'free_test')
                        ->where('is_free_limit_use', 1)->pluck('test_id')->toArray();
                }
            }

            $exam_category = ExamCategory::where('slug', $request->exam_category_slug)->where('status', 'active')->firstOrFail();

            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);
            $test_type = $request->test_type;
            if ($request->test_type == "previous_year") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('is_current_version', 1)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    ->where('testmode', 'free')
                    ->where('paper_type', 'previous_year')
                    ->where('test_type', 'full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "free_paper") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('testmode', 'free')
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    ->where('paper_type', 'normal')
                    ->where('test_type', 'full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('testmode', 'free')
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    ->where('paper_type', 'normal')
                    ->when($request->test_type, function ($query, $test_type) {
                        return $query->where('test_type', $test_type);
                    })
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            }

            if ($request->subject_id) {
                $datas->whereRaw("FIND_IN_SET(?, competitive_topic_ids)", [$request->subject_id]);
            }
            // ->inRandomOrder()

            if (!empty($freeIds)) {
                $datas->whereNotIn('id', $freeIds);
            }
            $data = $datas->latest()->where('is_sell_direct', "yes")->get();


            return response()->json([
                "success" => true,
                'message' => 'Get Successfully!',
                'data' => FreeTestPaperResource::collection($data),
                //  'subcategory'=>$sub_category,

            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }
    public function filtertestpaperprev(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_category_slug' => 'required',
            'exam_sub_category_id' => 'nullable',
            'test_type' => 'nullable',
            'subject_id' => 'nullable',

        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        try {

            $freeIds = [];
            if ($request->filled('user_id')) {
                $user = Student::find($request->input('user_id'));

                if ($user) {
                    $freeIds = StudentTestAttempt::where('student_id', $user->id)
                        ->where('purchase_type', 'free_test')
                        ->where('is_free_limit_use', 1)->pluck('test_id')->toArray();
                }
            }
            $exam_category = ExamCategory::where('slug', $request->exam_category_slug)->where('status', 'active')->firstOrFail();

            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);
            $test_type = $request->test_type;
            if ($request->test_type == "previous_year") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    // ->where('testmode','free')
                    ->where('paper_type', 'previous_year')
                    ->where('test_type', 'full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            } else if ($request->test_type == "free_paper") {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    ->where('testmode', 'free')
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    ->where('paper_type', 'previous_year')
                    ->where('test_type', 'full_test')
                    ->where('status', 'active')
                    ->where('disabled', 'no');

                if (!empty($freeIds)) {
                    $datas->whereNotIn('id', $freeIds);
                }

            } else {
                $datas = Test::where('exam_type', 'category_wise')
                    ->where('is_current_version', 1)
                    ->whereIn('exam_category_id', $allchildcategories)
                    // ->where('testmode','free')
                    ->when($request->exam_sub_category_id, function ($query, $exam_sub_category_id) {
                        return $query->where('exam_category_id', $exam_sub_category_id);
                    })
                    ->when($request->subject_id, function ($query, $subject_id) {
                        return $query->where('competitive_topic_ids', $subject_id);
                    })
                    ->when($request->test_type, function ($query, $test_type) {
                        return $query->where('test_type', $test_type);
                    })
                    ->where('paper_type', 'previous_year')
                    //->where('test_type',$request->test_type)
                    ->where('status', 'active')
                    ->where('disabled', 'no');
            }

            if ($request->subject_id) {
                $datas->whereRaw("FIND_IN_SET(?, competitive_topic_ids)", [$request->subject_id]);
            }
            // ->inRandomOrder()
            $data = $datas->orderByDesc('previous_year')->get();
            return response()->json([
                "success" => true,
                'message' => 'Get Successfully!',
                'data' => PreviousyearTestResource::collection($data),
                //  'subcategory'=>$sub_category,

            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }

    public function testseriesDetails($slug, $type)
    {
        try {

            if ($type == "normal") {
                $premium_test_series = TestSeries::where('slug', $slug)
                    ->where('is_current_version', 1)
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->first();
                // ✅ STUDENT ENROLLED
                if ($premium_test_series) {
                    $real_count = \App\Studentpackagedetail::where('test_series_id', $premium_test_series->id)
                        ->whereHas('student_package', function ($q) {
                            $q->where('payment_status', 'paid');
                        })
                        ->distinct('student_id')
                        ->count('student_id');

                    $display_count = $premium_test_series->display_student_count > 0
                        ? $premium_test_series->display_student_count + $real_count
                        : $real_count;

                    $premium_test_series->student_enrolled = $display_count;
                }
            }

            if ($type == "previous_year") {
                $prev_year_test_series = TestSeries::where('slug', $slug)
                    ->where('is_current_version', 1)
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->first();

                // ✅ STUDENT ENROLLED
                if ($prev_year_test_series) {
                    $real_count = \App\Studentpackagedetail::where('test_series_id', $prev_year_test_series->id)
                        ->whereHas('student_package', function ($q) {
                            $q->where('payment_status', 'paid');
                        })
                        ->distinct('student_id')
                        ->count('student_id');

                    $display_count = $prev_year_test_series->display_student_count > 0
                        ? $prev_year_test_series->display_student_count + $real_count
                        : $real_count;

                    $prev_year_test_series->student_enrolled = $display_count;
                }
            }

            if ($type == "free") {
                $prev_year_test_series = TestSeries::where('slug', $slug)
                    ->where('is_current_version', 1)
                    ->where('status', 'active')
                    ->where('disabled', 'no')
                    ->first();

                // ✅ STUDENT ENROLLED
                if ($prev_year_test_series) {
                    $real_count = \App\Studentpackagedetail::where('test_series_id', $prev_year_test_series->id)
                        ->whereHas('student_package', function ($q) {
                            $q->where('payment_status', 'paid');
                        })
                        ->distinct('student_id')
                        ->count('student_id');

                    $display_count = $prev_year_test_series->display_student_count > 0
                        ? $prev_year_test_series->display_student_count + $real_count
                        : $real_count;

                    $prev_year_test_series->student_enrolled = $display_count;
                }
            }

            $data = [];

            if ($type == "normal") {
                $data = [
                    "testseries" => new TestPaperDetailsResource($premium_test_series),
                ];
            }

            if ($type == "previous_year") {
                $data = [
                    "testseries" => new TestPaperDetailsResource($prev_year_test_series),
                ];
            }

            return response()->json([
                "success" => true,
                'message' => 'Get Successfully!',
                'data' => $data
            ]);

        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'message' => $ex->getMessage(),
            ]);
        }
    }


    public function blogs()
    {
        //$data = Blog::where('status','active')->withCount('comments')->orderByDesc('created_at')->get();
        $data = Blog::where('status', 'active')
            ->withCount([
                'comments as comments_count' => function ($query) {
                    $query->where('status', 'active');
                }
            ])->orderByDesc('created_at')->get();

        $data->makeHidden(['updated_at', 'status', 'deleted_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function postBlogComment(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'user_id' => 'required',
            'comment' => 'required',
            'blog_id' => 'required|exists:blogs,id',
        ]);
        if ($validator->passes()) {
            try {
                BlogComment::create([
                    'user_id' => $request->user_id,
                    'comment' => $request->comment,
                    'blog_id' => $request->blog_id,
                    'status' => 'active',
                ]);
                return response()->json([
                    'success' => true,
                    'message' => 'Submitted Successfully!',
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }
    public function blogdetail($slug)
    {
        $data = Blog::where('status', 'active')->where('slug', $slug)->first();
        $data->makeHidden(['updated_at', 'status', 'deleted_at']);
        $comments = BlogComment::with('user')->where('status', 'active')->where('blog_id', $data->id)->get();
        $comments->makeHidden(['updated_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
            'comments' => $comments,
        ], 200);
    }

    public function bookdemo(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required|min:3',
            'email' => 'required|email',
            'mobile_number' => 'required|digits:10',
            'demo_for' => 'required|in:Teacher on Call,Live Classes',
            'competitive_comission_id' => 'required',
            'detail' => 'required',
            // 'state' => 'required|integer',
            // 'city' => 'required|integer'
        ]);
        if ($validator->passes()) {
            try {
                DemoEnquiry::create([
                    'full_name' => $request->full_name,
                    'email' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'demo_for' => $request->demo_for,
                    'competitive_comission_id' => $request->competitive_comission_id,
                    'detail' => $request->detail,
                    // 'state_id' => $request->state,
                    // 'city_id' => $request->city,
                ]);
                return response()->json([
                    'success' => true,
                    'message' => 'Submitted Successfully!',
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }
    public function callbackrequest(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required|min:3',
            'email' => 'required|email',
            'mobile_number' => 'required|digits:10',
            'request_type' => 'required|in:Teacher on Call,Test Series,Resources,Live Classes,Mockup Interviews,PYQ,Others',
            'user_type' => 'required|in:student,teacher',
            'detail' => 'required',
            // 'state' => 'required|integer',
            // 'city' => 'required|integer'
        ]);
        if ($validator->passes()) {
            try {
                \App\CallbackRequest::create([
                    'full_name' => $request->full_name,
                    'email_id' => $request->email,
                    'mobile_number' => $request->mobile_number,
                    'detail' => $request->detail,
                    'user_type' => $request->user_type,
                    'request_type' => $request->request_type,
                    // 'state_id' => $request->state,
                    // 'city_id' => $request->city,
                ]);
                return response()->json([
                    'success' => true,
                    'message' => 'Submitted Successfully!',
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }

    public function reportabuse(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'full_name' => 'required|min:3',
            'email' => 'required|email',
            'mobile_number' => 'required|digits:10',
            'evidence_url' => 'required|url',
            'company' => 'required',
            'full_address' => 'required',
            'country' => 'required|integer',
            'state' => 'required|integer',
            'city' => 'required|integer',
            'pin_code' => 'required|integer',
            'describe_abuse' => 'required',
            'screenshot' => 'required|image:mimes,jpg,png,svg',
        ]);
        if ($validator->passes()) {
            try {
                $data = $request->all();
                if ($request->hasFile('screenshot')) {
                    $data['screenshot'] = $request->screenshot->store('reportabuse');
                }
                ReportAbuse::create($data);
                return response()->json([
                    'success' => true,
                    'message' => 'Submitted Successfully!',
                ]);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
    }



    public function introduction_content()
    {
        $data = Introduction::first();
        $testpaper = Test::where('status', 'active')
            ->where('is_current_version', 1)
            ->get();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
            'testpaperdata' => TestPaperPremiumResource::collection($testpaper),
        ], 200);
    }
    public function free_offering()
    {
        $data = FreeOffering::first();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function live_class_consultation()
    {
        $data = LiveClassConsultation::first();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function institutefetaures()
    {
        $data = InstituteFeature::first();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function institutefetauredetail()
    {
        $data = InstituteFeatureDetail::all();
        //  $data->makeHidden(['updated_at','created_at','deleted_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function aboutus()
    {
        $data = AboutUs::first();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function liveclasspackage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'competitive_commission_slug' => 'required',
            'exam_category_id' => 'nullable',
            'exam_subcategory_id' => 'nullable',
            'subject_id' => 'nullable',
            'short_term' => 'nullable|in:yes,no',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $comission = CompetitiveCommission::where('slug', $request->competitive_commission_slug)->first();
        // $examcategory = ExamCategory::where('id',$request->exam_category_id)->first();
        // $examsubcategory = ExamCategory::where('id',$request->exam_sub_category_id)->first();
        $exam_category_id = $request->exam_category_id;
        $exam_sub_category_id = $request->exam_subcategory_id;
        $short_term = $request->short_term == "yes" ? "yes" : "no";
        $subject_id = $request->subject_id;
        $data = LiveClassPackage::where('competitive_commission_id', $comission->id)
            ->when($request->exam_category_id, function ($query) use ($request) {
                if ($request->exam_category_id == "full_course") {
                    return $query->where('class_type', 'comissionwise');
                } else {
                    return $query->where('exam_category_id', $request->exam_category_id);
                }
            })
            ->when($request->exam_subcategory_id, function ($query) use ($request) {
                return $query->where('exam_subcategory_id', $request->exam_subcategory_id);
            })
            ->when($request->short_term, function ($query) use ($request) {
                return $query->where('short_term', $request->short_term);
            })
            ->when($request->subject_id, function ($query) use ($request) {
                return $query->where('subject', $request->subject_id);
            })
            ->whereDate('batch_end', '>=', date('Y-m-d'))
            ->inRandomOrder()
            ->where('status', 'active')
            ->get();

        foreach ($data as $data1) {
            $categoryname = "";
            if ($data1->subject) {
                $categoryname = $data1->subjects->name ?? "";
            } else if ($data1->exam_subcategory_id) {
                $categoryname = $data1->exam_subcategory->name ?? "";
            } else if ($data1->exam_category_id) {
                $categoryname = $data1->exam_category->name ?? "";
            } else if ($data1->competitive_commission_id) {
                $categoryname = $data1->commission->name ?? "";
            }
            $data1->category_name = $categoryname;

            // ✅ REAL COUNT
            $real_count = \App\LiveClassMembershipStudent::where('package_id', $data1->id)
                ->where('payment_status', 'paid')
                ->distinct('student_id')
                ->count('student_id');

            // ✅ DISPLAY COUNT LOGIC
            $display_count = $data1->display_student_count > 0
                ? $data1->display_student_count + $real_count
                : $real_count;

            // ✅ GET MAIN SCHEDULE IDS (IMPORTANT FIX)
            $mainScheduleIds = \App\LiveClassScheduleMain::where('package_id', $data1->id)
                ->pluck('id');
            // ✅ GET CLASS SCHEDULE IDS USING schedule_id
            $scheduleIds = \App\LiveClassSchedule::whereIn('schedule_id', $mainScheduleIds)
                ->pluck('id');


            // ✅ AVG RATING
            $avg_rating = \App\LiveClassReview::whereIn(
                'student_teacher_on_call_live_streaming_id',
                $scheduleIds
            )->avg('student_rating');

            // ✅ ADD TO RESPONSE
            $data1->student_enrolled = $display_count;
            $data1->avg_rating = round($avg_rating ?? 0, 1);

        }

        $data->makeHidden(['updated_at', 'created_at', 'deleted_at', 'status', 'short_description', 'inclusions', 'exam_type', 'commission']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function liveclasspackagedetail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slug' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $data = LiveClassPackage::with('commission')->where('slug', $request->slug)->where('status', 'active')->first();
        $categoryname = "";
        if (isset($data->subject)) {
            $categoryname = $data->subjects->name ?? "";
        } else if (isset($data->exam_subcategory_id)) {
            $categoryname = $data->exam_subcategory->name ?? "";
        } else if (isset($data->exam_category_id)) {
            $categoryname = $data->exam_category->name ?? "";
        } else if (isset($data->competitive_commission_id)) {
            $categoryname = $data->commission->name ?? "";
        }
        $data->category_name = $categoryname;
        $data->makeHidden('updated_at', 'created_at', 'deleted_at', 'status', 'commission');

        $gst_setting = GstSetting::where('is_gst_apply', 'yes')->first();


        $admin = User::findOrFail(2);
        $payamount = $data->cost_after_discount;
        $gstData = [
            'gst_type' => null,
            'igst_percentage' => 0,
            'cgst_percentage' => 0,
            'sgst_percentage' => 0,
            'igst_amount' => 0,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'total_gst_percentage' => 0,
            'total_gst_amount' => 0,
            'total_payable_amount' => $payamount
        ];

        if ($gst_setting && $request->filled('user_id')) {

            $student = Student::find($request->user_id);

            if ($student) {

                // Same state â†’ CGST + SGST
                if ($student->state_id == $admin->state_id) {

                    $gstData['gst_type'] = 'CGST + SGST';
                    $gstData['cgst_percentage'] = $gst_setting->cgst ?? 0;
                    $gstData['sgst_percentage'] = $gst_setting->sgst ?? 0;
                    $gstData['total_gst_percentage'] =
                        $gstData['cgst_percentage'] + $gstData['sgst_percentage'];

                    $gstData['sgst_amount'] = $payamount * ($gstData['sgst_percentage'] / 100);
                    $gstData['cgst_amount'] = $payamount * ($gstData['cgst_percentage'] / 100);

                    $gstData['total_gst_amount'] = $gstData['sgst_amount'] + $gstData['cgst_amount'];
                    $gstData['total_payable_amount'] = $payamount + $gstData['total_gst_amount'];



                }
                // Different state â†’ IGST
                else {

                    $gstData['gst_type'] = 'IGST';
                    $gstData['igst_percentage'] = $gst_setting->igst ?? 0;
                    $gstData['total_gst_percentage'] = $gstData['igst_percentage'];
                    $gstData['igst_amount'] = $payamount * ($gstData['igst_percentage'] / 100);
                    $gstData['total_gst_amount'] = $gstData['igst_amount'];
                    $gstData['total_payable_amount'] = $payamount + $gstData['total_gst_amount'];
                }
            }
        }
        $data->competitive_commission =
            $data->commission->name ?? null;

        // ✅ REAL COUNT
        $real_count = \App\LiveClassMembershipStudent::where('package_id', $data->id)
            ->where('payment_status', 'paid')
            ->distinct('student_id')
            ->count('student_id');

        // ✅ DISPLAY COUNT LOGIC
        $display_count = $data->display_student_count > 0
            ? $data->display_student_count + $real_count
            : $real_count;

        // ✅ GET MAIN SCHEDULE IDS (IMPORTANT FIX)
        $mainScheduleIds = \App\LiveClassScheduleMain::where('package_id', $data->id)
            ->pluck('id');
        // ✅ GET CLASS SCHEDULE IDS USING schedule_id
        $scheduleIds = \App\LiveClassSchedule::whereIn('schedule_id', $mainScheduleIds)
            ->pluck('id');


        // ✅ AVG RATING
        $avg_rating = \App\LiveClassReview::whereIn(
            'student_teacher_on_call_live_streaming_id',
            $scheduleIds
        )->avg('student_rating');

        // ✅ ADD TO RESPONSE
        $data->student_enrolled = $display_count;
        $data->avg_rating = $avg_rating;

        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
            'gstdata' => $gstData,
        ], 200);
    }
    public function liveclassexamcategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'competitive_commission_slug' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $comission = CompetitiveCommission::where('slug', $request->competitive_commission_slug)->first();
        $data = LiveClassPackage::where('competitive_commission_id', $comission->id)->where('status', 'active')->get();
        $examCategoryIds = $data->pluck('exam_category_id')->toArray();
        //  $examsubCategoryIds = $data->pluck('exam_subcategory_id')->toArray();
        //  $subjectIds = $data->pluck('subject')->toArray();
        $examcategory = ExamCategory::whereIn('id', $examCategoryIds)->where('status', 'active')->get(['id', 'name']);
        //  $examsubcategory = ExamCategory::whereIn('id',$examsubCategoryIds)->where('status','active')->get(['id','name']);
        //  $subjects = CompetitiveTopic::whereIn('id',$subjectIds)->where('status','active')->get(['id','name']);
        // $data->makeHidden('updated_at','created_at','deleted_at','status');
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $examcategory,
            // 'examsubcategory' => $examsubcategory,
            // 'subjects' => $subjects,
        ], 200);
    }
    public function liveclassexamsubcategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_category_id' => 'required|integer',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        //$comission = CompetitiveCommission::where('slug',$request->competitive_commission_slug)->first();
        $data = LiveClassPackage::where('exam_category_id', $request->exam_category_id)->where('status', 'active')->get();
        // $examCategoryIds = $data->pluck('exam_category_id')->toArray();
        $examsubCategoryIds = $data->pluck('exam_subcategory_id')->toArray();
        //  $subjectIds = $data->pluck('subject')->toArray();
        //  $examcategory = ExamCategory::whereIn('id',$examCategoryIds)->where('status','active')->get(['id','name']);
        $examsubcategory = ExamCategory::whereIn('id', $examsubCategoryIds)->where('status', 'active')->get(['id', 'name']);
        //  $subjects = CompetitiveTopic::whereIn('id',$subjectIds)->where('status','active')->get(['id','name']);
        // $data->makeHidden('updated_at','created_at','deleted_at','status');
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            // 'examcategory' => $examcategory,
            'data' => $examsubcategory,
            // 'subjects' => $subjects,
        ], 200);
    }
    public function liveclasssubject(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_subcategory_id' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        // $comission = CompetitiveCommission::where('slug',$request->competitive_commission_slug)->first();
        $data = LiveClassPackage::where('exam_subcategory_id', $request->exam_subcategory_id)->where('status', 'active')->get();
        //  $examCategoryIds = $data->pluck('exam_category_id')->toArray();
        //  $examsubCategoryIds = $data->pluck('exam_subcategory_id')->toArray();
        $subjectIds = $data->pluck('subject')->toArray();
        //  $examcategory = ExamCategory::whereIn('id',$examCategoryIds)->where('status','active')->get(['id','name']);
        //  $examsubcategory = ExamCategory::whereIn('id',$examsubCategoryIds)->where('status','active')->get(['id','name']);
        $subjects = CompetitiveTopic::whereIn('id', $subjectIds)->where('status', 'active')->get(['id', 'name']);
        // $data->makeHidden('updated_at','created_at','deleted_at','status');
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            // 'examcategory' => $examcategory,
            // 'examsubcategory' => $examsubcategory,
            'data' => $subjects,
        ], 200);
    }
    public function teacheroncallpackage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_category_slug' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $examcategory = ExamCategory::where('slug', $request->exam_category_slug)->first();
        $data = TeacherOnCallPackage::where('exam_category_id', $examcategory->id)->where('status', 'active')->get();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function interviewpackage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'competitive_commission_slug' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ], 422);
        }
        $comp = CompetitiveCommission::where('slug', $request->competitive_commission_slug)->first();
        $data = InterviewPackage::where('competitive_commission_id', $comp->id)->where('status', 'active')->get();

        foreach ($data as $data1) {

            // ✅ REAL COUNT
            $real_count = \App\InterviewMembershipStudent::where('package_id', $data1->id)
                ->where('payment_status', 'paid')
                ->distinct('student_id')
                ->count('student_id');

            // ✅ DISPLAY COUNT LOGIC
            $display_count = $data1->display_student_count > 0
                ? $data1->display_student_count + $real_count
                : $real_count;

            $scheduleIds = \App\InterviewScheduleDetailTeacher::where('package_id', $data1->id)
                ->pluck('id');

            $avg_rating = \App\InterviewReview::whereIn('student_teacher_on_call_live_streaming_id', $scheduleIds)
                // ->where('is_approved', 1)
                ->avg('student_rating');

            // ✅ ADD TO RESPONSE
            $data1->student_enrolled = $display_count;
            $data1->avg_rating = round($avg_rating ?? 0, 1);


        }

        $data->makeHidden(['updated_at', 'created_at', 'deleted_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }

    public function addtocartunauth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'test_series_id' => 'required',
            'device_id' => 'required',
            'type' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "validation error",
                'error' => $validator->errors(),
            ], 422);
        }

        if ($request->type == 'package') {
            $test_package = Testpackage::where('id', $request->test_series_id)->where('status', 'active')->firstOrFail();
            StudentCartUnauth::create([
                'device_id' => $request->device_id,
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
        if ($request->type == 'series') {
            $test_series = TestSeries::where('id', $request->test_series_id)
                ->where('is_current_version', 1)
                ->where('status', 'active')
                ->firstOrFail();
            StudentCartUnauth::create([
                'device_id' => $request->device_id,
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
            ]);
        }
        if ($request->type == 'single_paper') {
            $test = Test::where('id', $request->test_series_id)->where('is_current_version', 1)->where('status', 'active')->firstOrFail();
            StudentCartUnauth::create([
                'device_id' => $request->device_id,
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
        if ($request->type == 'prev_single_paper') {
            $test = Test::where('id', $request->test_series_id)->where('is_current_version', 1)->where('paper_type', 'previous_year')->where('status', 'active')->where('disabled', 'no')->firstOrFail();
            StudentCartUnauth::create([
                'device_id' => $request->device_id,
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
        if ($request->type == 'prev_single_paper_pdf') {
            $test = Test::where('id', $request->test_series_id)->where('is_current_version', 1)->where('paper_type', 'previous_year')->where('status', 'active')->where('disabled', 'no')->firstOrFail();
            StudentCartUnauth::create([
                'device_id' => $request->device_id,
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
        if ($request->type == 'prev_series') {
            $test = PreviousYearTestSeries::where('id', $request->test_series_id)->where('status', 'active')->where('disabled', 'no')->firstOrFail();
            StudentCartUnauth::create([
                'device_id' => $request->device_id,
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
                // 'previous_year' => $test->previous_year,
                'data_details' => Null,
            ]);
        }
        //  $test_series = TestSeries::where('id',$request->test_series_id)->where('status','active')->firstOrFail();
        //  $checkexists = StudentCartUnauth::where('device_id',$request->device_id)->where('test_series_id',$request->test_series_id)->exists();
        //  if($checkexists){
        //      return response()->json([
        //     'success' => false,
        //     'message' => "Already in cart exists!",
        // ],400); 
        //  }
        // StudentCartUnauth::create([
        //     'device_id' => $request->device_id,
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
        ], 201);
    }
    public function removeFromCartunauth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required|exists:student_carts_unauth,id',
            'device_id' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "validation error",
                'error' => $validator->errors(),
            ], 422);
        }
        try {
            $student_cart = StudentCartUnauth::where('device_id', $request->device_id)->where('id', $request->item_id)->firstOrFail();
            $student_cart->delete();
            return response()->json([
                'success' => true,
                'message' => "Removed From cart",
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }
    public function getCartunauth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "validation error",
                'error' => $validator->errors(),
            ], 422);
        }
        try {
            $student_cart = StudentCartUnauth::where('device_id', $request->device_id)->get();
            $total_price = StudentCartUnauth::where('device_id', $request->device_id)->sum('cost_after_discount');
            return response()->json([
                'success' => true,
                'data' => StudentCartResource::collection($student_cart),
                'total_price' => $total_price,
                'message' => "GET Successfully",
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function addtowishlistunauth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required',
            'device_id' => 'required',
            'type' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "validation error",
                'error' => $validator->errors(),
            ], 422);
        }



        WishlistUnauth::create([
            'device_id' => $request->device_id,
            'product_id' => $request->product_id,
            'type' => $request->type,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Add to wishlist Successfully!",
        ], 201);
    }
    public function removeFromwishlistunauth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required|exists:wishlists_unauth,id',
            'device_id' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "validation error",
                'error' => $validator->errors(),
            ], 422);
        }
        try {
            $student_cart = WishlistUnauth::where('device_id', $request->device_id)->where('id', $request->item_id)->firstOrFail();
            $student_cart->delete();
            return response()->json([
                'success' => true,
                'message' => "Removed From wishlist",
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }
    public function getwishlistunauth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "validation error",
                'error' => $validator->errors(),
            ], 422);
        }
        try {
            $data = WishlistUnauth::where('device_id', $request->device_id)->get();
            return response()->json([
                'success' => true,
                'data' => WishlistUnauthResource::collection($data),
                'message' => "GET Successfully",
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }
    public function membershippackage()
    {
        try {
            $membershappackages = MemberShipResourceModal::where('status', 'active')->get();
            return response()->json([
                'success' => true,
                'message' => 'Get Successfully!',
                'data' => $membershappackages,
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => $ex->getMessage() . "-" . $ex->getLine(),
            ]);
        }
    }
    public function TrainingResource($exam_category_slug)
    {
        try {

            $exam_category = ExamCategory::where('slug', $exam_category_slug)->where('status', 'active')->first();
            return response()->json([
                'success' => true,
                'data' => TrainingResource::collection($exam_category->childcategories),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function TrainingResourcedetail($id)
    {
        try {

            $resources = TrainingResources::where('exam_type', 'category_wise')
                ->where('id', $id)
                // 			->where('mode','free')
                // 			->where('type','!=','video')
                ->where('status', 'active')
                ->first(['id', 'title', 'type', 'mode', 'video', 'short_description', 'content', 'exam_category_id']);
            $otherresource = \App\TrainingResource::where('exam_category_id', $resources->exam_category_id)->where('id', '!=', $resources->id)->get();
            return response()->json([
                'success' => true,
                'data' => $resources,
                'otherresource' => $otherresource,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function headernews()
    {
        $data = News::where('status', 'active')->get();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ]);
    }

    public function newsDetail($slug)
    {
        $news = News::where('status', 'active')->where('slug', $slug)->first();

        if (!$news) {
            return response()->json([
                'success' => false,
                'message' => 'News not found!',
                'data' => []
            ], 404);
        }

        // Default meta title = news title
        $news->meta_title = $news->meta_title ?? $news->title;

        // Hide unwanted fields
        $news->makeHidden(['updated_at', 'created_at', 'deleted_at', 'status']);

        return response()->json([
            'success' => true,
            'message' => 'News Details Retrieved!',
            'data' => $news
        ]);
    }

    public function testimonial(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'name' => 'required|min:3|max:55|regex:/^[\pL\s\-]+$/u',
            'email' => ['required', 'email'],
            'mobile_number' => 'required|digits:10',
            'designation' => 'required',
            'rating' => 'required|integer|between:1,5',
            'feedback' => 'required|min:3|max:155',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);
        $data = $request->all();
        if ($validator->fails()) {
            return response()->json([
                'status' => true,
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        } else {
            if ($request->hasFile('image')) {
                $data['image'] = $request->image->store('testimonial');
            }

            $data['status'] = 'block';
            $data['content'] = $request->feedback;
            $obj = Testimonial::create($data);
            return response()->json([
                'status' => true,
                'status_code' => 200,
                'message' => "Thank You for Feedback"
            ], 200);
        }
    }

    public function gettestimonial()
    {
        $data = Testimonial::where('status', 'active')->latest()->limit(8)->get();
        $data->makeHidden(['updated_at', 'created_at', 'deleted_at', 'status', 'title']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ]);
    }
    public function getfeedback()
    {
        $data = \App\Feedback::where('status', 'publish')->latest()->get();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => FeedbackResource::collection($data),
        ]);
    }

    public function getdemoclass(Request $request)
    {
        $data = DemoClass::query();
        if ($request->competitive_comission_id) {
            $data->where('competitive_comission_id', $request->competitive_comission_id);
        }
        if ($request->exam_category_id) {
            $data->where('exam_category_id', $request->exam_category_id);
        }
        $reults = $data->with('competitive_commission:id,name', 'exam_category:id,name')->get();
        $reults->makeHidden(['updated_at', 'created_at', 'competitive_comission_id', 'exam_category_id']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $reults,
        ]);
    }

    public function proxy(Request $request)
    {
        $url = $request->query('url');

        if (!$url) {
            return response()->json(['error' => 'PDF URL is required'], 400);
        }

        try {
            $response = Http::get($url);
            return response($response->body())->header('Content-Type', 'application/pdf');
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to fetch PDF'], 500);
        }
    }
    public function gethomepagebanner()
    {
        $data = HomePageBanner::first();
        $data->makeHidden(['updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ]);
    }
    public function getlandingpagewidget()
    {
        $data = LandingPageWidget::all();
        $data->makeHidden(['updated_at', 'created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ]);
    }
    public function disclaimer()
    {
        $data = \App\Disclaimer::first('content');
        //   $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ]);
    }
    public function whyus()
    {
        $data = \App\WhyUs::first('data');
        //   $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data->data,
        ]);
    }
    public function referearn()
    {
        $data = \App\ReferEarn::first('data');
        //   $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data->data,
        ]);
    }
    public function othercontent($slug)
    {
        $data = \App\OtherContent::where('page', $slug)->first();
        //   $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data->data,
        ]);
    }

    public function teams()
    {
        $data = Team::where('status', 'active')->with('team_category:id,title,sub_title')->get();
        $data->makeHidden(['updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ]);
    }
    public function generalsetting()
    {
        $data = GeneralSetting::first();
        $setting = $data->data;
        $data->makeHidden(['updated_at', 'created_at', 'data']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
            'setting' => $setting,
        ]);
    }
    public function seosetting()
    {
        $data = \App\SeoSetting::first('data');
        $data1 = $data->data;

        $groupedData = [];

        foreach ($data1 as $key => $value) {
            $parts = explode('_', $key);
            $lastTwo = array_slice($parts, -2);
            $withoutLastTwo = array_slice($parts, 0, -2);

            $suffix = implode("_", $lastTwo);
            $prefix = implode("_", $withoutLastTwo);

            if (!isset($groupedData[$prefix])) {
                $groupedData[$prefix] = []; // Initialize as array
            }

            // Append value to the array under $prefix key
            $groupedData[$prefix][] = [
                $suffix => $value
            ];
        }



        //   $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $groupedData,
        ]);
    }
    public function landingpagecontent($slug)
    {
        $data = \App\LandingPage::where('page', $slug)->first();
        //   $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data->data,
        ]);
    }

    public function getteacheroncallteacher(Request $request)
    {
        $details = [
            'exam_category_id' => $request->exam_category_id,
            'exam_sub_category_id' => $request->exam_sub_category_id
        ];

        /* -----------------------------------------
         | Teachers with relations
         -----------------------------------------*/
        $teachers = Teacher::with([
            'teacher_educations',
            'rating' => function ($q) {
                $q->where('is_approved', 'yes')
                    ->whereNotNull('student_rating')
                    ->with('student:id,name,image');
            }
        ])
            ->whereHas('teacher_live_counselling_details', function (Builder $query) use ($details) {
                if (!empty($details['exam_category_id'])) {
                    $query->where('parent_exam_category_id', $details['exam_category_id']);
                }

                if (!empty($details['exam_sub_category_id'])) {
                    $query->where('exam_category_id', $details['exam_sub_category_id']);
                }
            })
            ->where('status', 'active')
            ->get();

        /* -----------------------------------------
         | GST Calculation
         -----------------------------------------*/
        $gst_setting = GstSetting::where('is_gst_apply', 'yes')->first();
        $admin = User::findOrFail(2);
        $minimumWalletRecharge = (int) (GeneralSetting::value('minimum_wallet_recharge') ?? 0);
        $gstData = [
            'gst_type' => null,
            'igst_percentage' => 0,
            'cgst_percentage' => 0,
            'sgst_percentage' => 0,
            'total_gst_percentage' => 0,
        ];

        if ($gst_setting && $request->filled('user_id')) {
            $student = Student::find($request->user_id);

            if ($student) {
                if ($student->state_id == $admin->state_id) {
                    $gstData['gst_type'] = 'CGST + SGST';
                    $gstData['cgst_percentage'] = $gst_setting->cgst ?? 0;
                    $gstData['sgst_percentage'] = $gst_setting->sgst ?? 0;
                    $gstData['total_gst_percentage'] =
                        $gstData['cgst_percentage'] + $gstData['sgst_percentage'];
                } else {
                    $gstData['gst_type'] = 'IGST';
                    $gstData['igst_percentage'] = $gst_setting->igst ?? 0;
                    $gstData['total_gst_percentage'] = $gstData['igst_percentage'];
                }
            }
        }

        /* -----------------------------------------
         | Transform teachers (single array)
         -----------------------------------------*/
        $data = $teachers->map(function ($teacher) use ($minimumWalletRecharge) {

            $approvedReviews = $teacher->rating;
            $tenMinutePrice = $teacher->remuneration_amount_for_counseling_student * 10;

            return [
                'id' => $teacher->id,
                'first_name' => $teacher->first_name,
                'last_name' => $teacher->last_name,
                'language' => $teacher->language,
                'profile_image' => $teacher->photograph,
                'experience' => $teacher->experience,
                'experience_in_year' => $teacher->experience_in_year,
                'experience_in_month' => $teacher->experience_in_month,
                'code' => $teacher->code,
                'qualification' => $teacher->teacher_educations
                    ? $teacher->teacher_educations->pluck('qualification')
                    : [],

                'live_counselling' => $teacher->live_counselling,
                'teacher_on_call_status' => $teacher->teacher_on_call_status,
                'call_status' => $teacher->call_status,
                'price_per_minute' => $teacher->remuneration_amount_for_counseling_student,


                'minimum_amount' => max($tenMinutePrice, $minimumWalletRecharge),

                /* -------- Rating Summary -------- */
                'rating' => round($approvedReviews->avg('student_rating') ?? 0, 1),
                'total_reviews' => $approvedReviews->count(),

                /* -------- Reviews List -------- */
                'reviews' => $approvedReviews->map(function ($review) {
                    return [
                        'rating' => $review->student_rating,
                        'review' => $review->student_review,
                        'student_name' => $review->student->name ?? null,
                        'student_profile' => $review->student->image ?? null,
                        'date' => $review->created_at->format('Y-m-d H:i:s'),
                    ];
                }),
            ];
        });

        /* -----------------------------------------
         | Final Response
         -----------------------------------------*/
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
            'gstData' => $gstData,
        ]);
    }


    public function getpremiumteacher()
    {


        $teachers = Teacher::where('is_premium', "yes")->where('status', 'active')->get();

        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => TeacherProfileResource::collection($teachers)
        ]);
    }

    public function liveclasspackagehome()
    {
        $comdata = CompetitiveCommission::has('live_class_packages')->get();
        //   $data->makeHidden(['updated_at','created_at']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => LiveClassCommissionResourcce::collection($comdata),
        ]);
    }

    public function getOfferImage()
    {
        $data = OfferImage::where('status', 'active')->get();
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }


    public function getPaperdetails($singleArr, $slug)
    {
        $paperdetails = [];
        if (!empty($singleArr)) {
            $exam_category = ExamCategory::where('slug', $slug)->without('childs')->where('status', 'active')->firstOrFail();

            $allchilds[] = $exam_category->getAllChildren()->pluck('id')->toArray();
            $allchilds = Arr::prepend($allchilds, $exam_category->id);
            $allchildcategories = Arr::flatten($allchilds);

            $tests = Test::where('exam_type', 'category_wise')
                ->where('is_current_version', 1)
                ->whereIn('exam_category_id', $allchildcategories)
                ->where('status', 'active')
                ->where('disabled', 'no')
                ->get();

            foreach ($singleArr as $key => $data) {
                if (isset($data['free_paper'])) {
                    $paperdetails[] = ['free_paper_count' => $tests->where('testmode', 'free')->count() ?? 0];
                } else if (isset($data['full_test'])) {
                    $paperdetails[] = ['full_test_paper_count' => $tests->where('test_type', 'full_test')->count() ?? 0];
                } else if (isset($data['subject_wise'])) {
                    $paperdetails[] = ['subject_wise_paper_count' => $tests->where('test_type', 'subject_wise')->count() ?? 0];
                } else if (isset($data['chapter_wise'])) {
                    $paperdetails[] = ['chapter_wise_paper_count' => $tests->where('test_type', 'chapter_wise')->count() ?? 0];
                } else if (isset($data['topic_wise'])) {
                    $paperdetails[] = ['topic_wise_paper_count' => $tests->where('test_type', 'topic_wise')->count() ?? 0];
                } else if (isset($data['current_affairs'])) {
                    $paperdetails[] = ['current_affairs_paper_count' => $tests->where('test_type', 'current_affairs')->count() ?? 0];
                } else if (isset($data['previous_year'])) {
                    $paperdetails[] = ['previous_year_paper_count' => $tests->where('paper_type', 'previous_year')->count() ?? 0];
                }
            }

        }

        return $paperdetails;

    }

    function getTopicHierarchy($topicId, $allTopics)
    {
        $hierarchy = [];
        $current = $allTopics[$topicId] ?? null;

        while ($current) {
            $hierarchy[] = $current->name;
            $parentId = $current->parent_id ?? null;
            $current = $parentId ? ($allTopics[$parentId] ?? null) : null;
        }

        return array_reverse($hierarchy); // top â†’ bottom
    }

    public function getPercentageSystem()
    {
        $data = PercentageSystem::where('status', 'active')->whereNull('deleted_at')->get();
        $data->makeHidden(['deleted_at', 'updated_at', 'created_at', 'status']);
        return response()->json([
            'success' => true,
            'message' => 'Get Successfully!',
            'data' => $data,
        ], 200);
    }
    public function mediaPressList()
    {
        $records = \App\MediaPressRelease::where('status', 1)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'count' => $records->count(),
            'data' => $records
        ]);
    }

    public function contactus()
    {
        $data = \App\ContactUsAddress::get();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function teacherRegisterOptions()
    {
        // ðŸ”¥ Dynamic Teacher Types (value=id, label=name)
        $teacherTypes = TeacherType::select('id as value', 'name as label')
            ->where('status', 'active')
            ->get();

        // ðŸ“Œ Static Languages
        $languages = [
            ['value' => 'English', 'label' => 'English'],
            ['value' => 'Hindi', 'label' => 'Hindi'],
            ['value' => 'Assamese', 'label' => 'Assamese'],
            ['value' => 'Bengali', 'label' => 'Bengali'],
            ['value' => 'Bodo', 'label' => 'Bodo'],
            ['value' => 'Dogri', 'label' => 'Dogri'],
            ['value' => 'Gujarati', 'label' => 'Gujarati'],
            ['value' => 'Kannada', 'label' => 'Kannada'],
            ['value' => 'Kashmiri', 'label' => 'Kashmiri'],
            ['value' => 'Konkani', 'label' => 'Konkani'],
            ['value' => 'Maithili', 'label' => 'Maithili'],
            ['value' => 'Malayalam', 'label' => 'Malayalam'],
            ['value' => 'Manipuri', 'label' => 'Manipuri'],
            ['value' => 'Marathi', 'label' => 'Marathi'],
            ['value' => 'Nepali', 'label' => 'Nepali'],
            ['value' => 'Odia (Oriya)', 'label' => 'Odia (Oriya)'],
            ['value' => 'Punjabi', 'label' => 'Punjabi'],
            ['value' => 'Sanskrit', 'label' => 'Sanskrit'],
            ['value' => 'Santali', 'label' => 'Santali'],
            ['value' => 'Sindhi', 'label' => 'Sindhi'],
            ['value' => 'Tamil', 'label' => 'Tamil'],
            ['value' => 'Telugu', 'label' => 'Telugu'],
            ['value' => 'Urdu', 'label' => 'Urdu'],
        ];

        // ðŸ“Œ Static Modules
        $modules = [
            ['value' => 'question_creation', 'label' => 'Question Creation'],
            ['value' => 'test_paper_check', 'label' => 'Test Paper Check'],
            ['value' => 'teacher_on_call', 'label' => 'Teacher On Call'],
            ['value' => 'live_class', 'label' => 'Live Class'],
            ['value' => 'interview', 'label' => 'Interview'],
        ];

        return response()->json([
            'success' => true,
            'message' => 'Registration dropdown loaded.',
            'data' => [
                'teacher_types' => $teacherTypes,
                'languages' => $languages,
                'modules' => $modules
            ]
        ]);
    }


    public function teacherRegister(Request $request)
    {
        // âœ… Validate reCAPTCHA
        // $response = Http::asForm()->post(
        //     'https://www.google.com/recaptcha/api/siteverify',
        //     [
        //         'secret' => env('RECAPTCHA_SECRET_KEY'),
        //         'response' => $request->input('captcha'),
        //         'remoteip' => $request->ip(),
        //     ]
        // )->json();

        // if (!($response['success'] ?? false)) {
        //     return back()
        //         ->withInput()
        //         ->with('error', 'Please verify that you are not a robot.');
        // }

        // VALIDATION RULES
        $rules = [
            'teacher_type' => 'required|integer|exists:teacher_types,id',
            'modules' => 'required|string',

            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',

            'mobile_number' => 'required|digits:10|unique:teachers,mobile_number',
            'email' => 'required|email:rfc,dns|unique:teachers,email',

            'password' => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required',

            'address' => 'required|string|max:255',

            'country' => 'required|integer',
            'state' => 'required|integer',
            'city' => 'required|integer',

            'language' => 'required|array|min:1',
            'language.*' => 'string|max:50',

            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date|before:today',

            'pincode' => 'required|digits_between:4,8',

            // Experience Flexible Rules
            'experience_in_year' => 'nullable|regex:/^[0-9]+$/|max:100',
            'experience_in_month' => 'nullable|regex:/^[0-9]+$/|max:11',

            // Optional data
            'pancard_number' => 'nullable|string|max:20',
            'aadhaar_number' => 'nullable|digits:12',
            'phone_number' => 'nullable|digits:10',

            // File validation
            'photograph' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'pancard_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
            'aadhaar_document_front' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
            'aadhaar_document_back' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
            'cancelled_cheque_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',

            // Multiple documents
            'document_name' => 'nullable|array',
            'document_name.*' => 'nullable|string|max:200',
            'document' => 'nullable|array',
            'document.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',

            // Education
            'qualification' => 'nullable|array',
            'qualification.*' => 'nullable|string|max:100',
            'passing_year' => 'nullable|array',
            'passing_year.*' => 'nullable|digits:4',
            'college_name' => 'nullable|array',
            'college_name.*' => 'nullable|string|max:200',
            'education_document' => 'nullable|array',
            'education_document.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',

            // T&C Checkbox
            'agree' => 'required|in:1,true,on',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status_code' => 422,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
                'first_error' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            // Split module CSV
            $modules = $request->modules ? explode(',', $request->modules) : [];

            // Build main insert
            $data = [
                'teacher_type' => $request->teacher_type,
                'exam_type' => 'category_wise',
                'modules' => $request->modules ?? '',
                'language' => implode(',', $request->language),
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'mobile_number' => $request->mobile_number,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'gender' => $request->gender,
                'dob' => $request->dob,
                'phone_number' => $request->phone_number ?? '',
                'address' => $request->address,
                'country_id' => $request->country,
                'state_id' => $request->state,
                'city_id' => $request->city,
                'pincode' => $request->pincode,

                // Experience calculation
                'experience' => $this->calculateExperience(
                    $request->experience_in_year ?? 0,
                    $request->experience_in_month ?? 0
                ),
                'experience_in_year' => $request->experience_in_year ?? 0,
                'experience_in_month' => $request->experience_in_month ?? 0,

                'pancard_number' => $request->pancard_number ?? '',
                'aadhaar_number' => $request->aadhaar_number ?? '',
                'website' => $request->website ?? '',
                'status' => 'pending',
                'is_premium' => $request->is_premium ?? 'no',

                // Module flags
                'question_creation' => in_array('question_creation', $modules) ? 'yes' : 'no',
                'test_paper_check' => in_array('test_paper_check', $modules) ? 'yes' : 'no',
                'teacher_on_call' => in_array('teacher_on_call', $modules) ? 'yes' : 'no',
                'live_class' => in_array('live_class', $modules) ? 'yes' : 'no',
                'interview' => in_array('interview', $modules) ? 'yes' : 'no',
            ];

            $teacher = Teacher::create($data);

            // Code & document uploads
            $code = 'Teacher-' . $teacher->id;
            $teacherData = ['code' => $code];

            foreach ([
                'pancard_document' => "teachers/$code/pancard",
                'aadhaar_document_front' => "teachers/$code/aadhaar",
                'aadhaar_document_back' => "teachers/$code/aadhaar",
                'cancelled_cheque_document' => "teachers/$code/cheque",
                'photograph' => "teachers/$code/photograph",
            ] as $field => $path) {
                if ($request->hasFile($field)) {
                    $teacherData[$field] = $request->file($field)->store($path);
                }
            }

            // Other docs
            if ($request->document_name) {
                foreach ($request->document_name as $key => $name) {
                    if (!$name)
                        continue;
                    $doc = [
                        'teacher_id' => $teacher->id,
                        'document_name' => $name,
                    ];
                    if ($request->hasFile('document') && isset($request->document[$key])) {
                        $doc['document'] = $request->file('document')[$key]->store("teachers/$code/other");
                    }
                    TeacherDocument::create($doc);
                }
            }

            // Education
            if ($request->qualification) {
                foreach ($request->qualification as $key => $q) {
                    if (!$q)
                        continue;
                    $row = [
                        'teacher_id' => $teacher->id,
                        'qualification' => $q,
                        'passing_year' => $request->passing_year[$key] ?? '',
                        'college_name' => $request->college_name[$key] ?? '',
                    ];
                    if ($request->hasFile('education_document') && isset($request->education_document[$key])) {
                        $row['education_document'] = $request->file('education_document')[$key]->store("teachers/$code/education");
                    }
                    TeacherEducation::create($row);
                }
            }

            $teacher->update($teacherData);
            DB::commit();

            return response()->json([
                'success' => true,
                'teacher_id' => $teacher->id,
                'message' => 'Application submitted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ], 500);
        }
    }


    public function calculateExperience($experience_in_year, $experience_in_month)
    {
        $y = intval($experience_in_year);
        $m = intval($experience_in_month);

        // Fresher
        if ($y === 0 && $m === 0) {
            return "Fresher";
        }

        $parts = [];

        // Years
        if ($y > 0) {
            $parts[] = $y . " " . ($y > 1 ? "Years" : "Year");
        }

        // Months
        if ($m > 0) {
            $parts[] = $m . " " . ($m > 1 ? "Months" : "Month");
        }

        return implode(" ", $parts);
    }

    public function sendotopteacher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => 'required|digits:10|unique:teachers,mobile_number',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status_code' => 422,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
                'first_error' => $validator->errors()->first(),
            ], 422);
        }

        $mobile_number = $request->mobile_number;
        $otp = rand(100000, 999999);

        $teacher = TeacherMobileNumber::where('mobile_number', $mobile_number)->first();

        TeacherMobileNumber::updateOrInsert(
            ['mobile_number' => $mobile_number],
            ['mobile_number' => $mobile_number, 'otp' => $otp]
        );

        $message = "$otp is the One Time Password(OTP) to verify your MOB number at Web Mingo, This OTP is usable only once and is valid for 10 min, PLS DO NOT SHARE THE OTP WITH ANYONE";
        $dlt_id = '1307161465983326774';
        $request_parameter = array(
            'authkey' => '133780AZGqc6gKWfh63da1812P1',
            'mobiles' => $mobile_number,
            'message' => urlencode($message),
            'sender' => 'WMINGO',
            'route' => '4',
            'country' => '91',
            'unicode' => '1',
        );

        $url = "http://sms.webmingo.in/api/sendhttp.php?";
        foreach ($request_parameter as $key => $val) {
            $url .= $key . '=' . $val . '&';
        }
        $url .= 'DLT_TE_ID=' . $dlt_id;
        $url = rtrim($url, "&");

        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $output = curl_exec($ch);
            curl_close($ch);

            return response()->json([
                'success' => true,
                'status_code' => 200,
                'message' => 'OTP sent successfully to your mobile number!',
                'mobile_number' => $mobile_number,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status_code' => 500,
                'message' => 'Unable to send OTP. Please try again later.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function verifymobilenumberteacher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => 'required|digits:10|unique:teachers,mobile_number',
            'otp' => 'required|exists:teacher_mobilenumbers,otp',
        ], [
            'otp.exists' => 'Enter correct OTP'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status_code' => 422,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
                'first_error' => $validator->errors()->first(),
            ], 422);
        }

        $teacher = TeacherMobileNumber::where('mobile_number', $request->mobile_number)
            ->where('otp', $request->otp)
            ->first();

        if ($teacher) {
            $teacher->update(['status' => 'verified']);

            return response()->json([
                'success' => true,
                'status_code' => 200,
                'message' => 'Mobile number successfully verified.',
                'mobile_number' => $request->mobile_number,
            ], 200);
        }

        return response()->json([
            'success' => false,
            'status_code' => 400,
            'message' => 'Incorrect OTP.',
        ], 400);
    }

    public function sendOtpToEmailTeacher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:teachers,email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status_code' => 422,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
                'first_error' => $validator->errors()->first(),
            ], 422);
        }

        $email = $request->email;
        $otp = rand(100000, 999999);

        $teacher = TeacherEmailVerification::where('email', $email)->first();


        TeacherEmailVerification::updateOrInsert(
            ['email' => $email],
            ['email' => $email, 'otp' => $otp]
        );

        // Send email
        try {
            \Mail::raw("$otp is your verification OTP. Do not share it with anyone.", function ($message) use ($email) {
                $message->to($email)
                    ->subject('Verify Your Email');
            });

            return response()->json([
                'success' => true,
                'status_code' => 200,
                'message' => 'OTP sent successfully to your email!',
                'email' => $email,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status_code' => 500,
                'message' => 'Unable to send OTP. Please try again later.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function verifyEmailTeacher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:teachers,email',
            'otp' => 'required|exists:teacher_email_verifications,otp',
        ], [
            'otp.exists' => 'Enter correct OTP'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status_code' => 422,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
                'first_error' => $validator->errors()->first(),
            ], 422);
        }

        $teacher = TeacherEmailVerification::where('email', $request->email)
            ->where('otp', $request->otp)
            ->first();

        if ($teacher) {
            $teacher->update(['status' => 'verified']);

            return response()->json([
                'success' => true,
                'status_code' => 200,
                'message' => 'Email successfully verified.',
                'email' => $request->email,
            ], 200);
        }

        return response()->json([
            'success' => false,
            'status_code' => 400,
            'message' => 'Incorrect OTP.',
        ], 400);
    }

    public function teacherFeedback()
    {
        $feedbacks = TeacherFeedback::where('status', 'published')
            ->with(['teacher:id,first_name,last_name,photograph'])
            ->latest()
            ->get()
            ->map(function ($fb) {

                $name = trim(($fb->teacher->first_name ?? '') . ' ' . ($fb->teacher->last_name ?? ''));

                return [
                    'id' => $fb->id,
                    'teacher_name' => $name ?: 'N/A',
                    'teacher_image' => isset($fb->teacher->photograph)
                        ? url('public/storage/' . $fb->teacher->photograph)
                        : url('admin/images/avatar.png'),
                    'rating' => $fb->rating,
                    'feedback' => $fb->feedback,
                    'date' => $fb->created_at->format('d-m-Y'),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Teacher feedback fetched successfully',
            'data' => $feedbacks
        ]);
    }


    public function search(Request $request)
    {
        $keyword = trim($request->get('query'));

        if (!$keyword || strlen($keyword) < 2) {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }

        // BLOGS
        $blogs = Blog::where('status', 'active')
            ->where('title', 'like', "%{$keyword}%")
            ->select(
                'id',
                'title',
                'slug',
                DB::raw("'blog' as type")
            )
            ->limit(10)
            ->get();

        // CURRENT AFFAIRS
        $currentAffairs = CurrentAffair::where('status', 'active')
            ->where('title', 'like', "%{$keyword}%")
            ->select(
                'id',
                'title',
                'slug',
                DB::raw("'current_affair' as type")
            )
            ->limit(10)
            ->get();

        // UPCOMING EXAMS
        $exams = UpcomingExam::where('status', 'active')
            ->where('name', 'like', "%{$keyword}%")
            ->select(
                'id',
                'name',
                DB::raw("null as slug"),
                DB::raw("'upcoming_exam' as type")
            )
            ->limit(10)
            ->get();

        // NEWS
        $news = News::where('status', 'active')
            ->where('title', 'like', "%{$keyword}%")
            ->select(
                'id',
                'title',
                'slug',
                DB::raw("'news' as type")
            )
            ->limit(10)
            ->get();

        // âœ… COMPETITIVE COMMISSION (NEW)
        $commissions = CompetitiveCommission::where('status', 'active')
            ->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('title', 'like', "%{$keyword}%");
            })
            ->select(
                'id',
                'title',
                'slug',
                DB::raw("'competitive_commission' as type")
            )
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => collect()
                ->merge($blogs)
                ->merge($currentAffairs)
                ->merge($exams)
                ->merge($news)
                ->merge($commissions)
                ->values()
        ]);
    }


}