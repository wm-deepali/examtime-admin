<?php

namespace App\Http\Controllers\Api\V1;

use App\Aboutus;
use App\Appdownloadrequest;
use App\Blog;
use App\City;
use App\Contactus;
use App\Course;
use App\Disclaimer;
use App\Faq;
use App\Generalsetting;
use App\Privacypolicy;
use App\Http\Controllers\Controller;
use App\Http\Resources\AboutusResource;
use App\Http\Resources\BlogResource;
use App\Http\Resources\CityResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\DisclaimerResource;
use App\Http\Resources\FaqResource;
use App\Http\Resources\GeneralsettingResource;
use App\Http\Resources\NoticeboardResource;
use App\Http\Resources\PrivacypolicyResource;
use App\Http\Resources\QuestionResource;
use App\Http\Resources\RefundandcancellationResource;
use App\Http\Resources\StateResource;
use App\Http\Resources\StudentResource;
use App\Http\Resources\TermsandconditionResource;
use App\Http\Resources\TestimonialResource;
use App\Http\Resources\TestpackageResource;
use App\Http\Resources\TestResource;
use App\Newsletter;
use App\Noticeboard;
use App\Question;
use App\Refundandcancellation;
use App\State;
use App\Student;
use App\Termsandcondition;
use App\Test;
use App\Testdetail;
use App\Testimonial;
use App\Testpackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Image;

class FrontController extends Controller
{
    public $loginAfterSignUp = false;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'courses' => CourseResource::collection(Course::where('status', 'enabled')->get()),
                    'testpackages' => TestpackageResource::collection(Testpackage::where('status', 'enabled')->with('course')->get()),
                    'testimonials' => TestimonialResource::collection(Testimonial::where('status', 'enabled')->get()),
                    'noticeboards' => NoticeboardResource::collection(Noticeboard::where('status', 'enabled')->get()),
                    'states' => StateResource::collection(State::where('country_id', '101')->get()),
                ],
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function fetchcitybystate($id)
    {
        try {
            State::findOrFail($id);
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'cities' => CityResource::collection(City::where('state_id', $id)->get()),
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => 'No Data Found For Id ' . $id
            ], 400);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function forgotpassword(Request $request)
    {
        if (is_numeric($request->input)) {
            $validator = Validator::make($request->all(), [
                'input' => 'required|digits:10',
                'password' => 'required'
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'input' => 'required|email',
                'password' => 'required'
            ]);
        }
        if ($validator->passes()) {
            try {
                $student = Student::where('email', $request->input)->orWhere('contact', $request->input)->firstOrFail();
                $otp = random_int(100000, 999999);
                Student::where('id', $student->id)->update([
                    'otp' => $otp,
                ]);
                return response()->json([
                    'success' => true,
                    'code' => 0,
                    'locale' => 'en',
                    'message' => "ok",
                ], 200);
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => 'No User Found ' . $request->input
                ], 400);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => $ex->getMessage()
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:students',
            'contact' => 'required|digits:10|unique:students',
            'password' => 'required|min:8|max:20',
            'course' => 'required|integer',
            'state' => 'required|integer',
            'city' => 'required|integer',
        ]);
        if ($validator->passes()) {
            $student = new Student();
            $student->name = $request->name;
            $student->email = $request->email;
            $student->contact = $request->contact;
            $student->password = Hash::make($request->password);
            $student->course_id = $request->course;
            $student->state_id = $request->state;
            $student->city_id = $request->city;
            $student->save();
            if ($this->loginAfterSignUp) {
                return $this->login($request);
            }
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
            ], 200);
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function login(Request $request)
    {
        if (is_numeric($request->input)) {
            $validator = Validator::make($request->all(), [
                'input' => 'required|digits:10',
                'password' => 'required'
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'input' => 'required|email',
                'password' => 'required'
            ]);
        }
        if ($validator->passes()) {
            try {
                if (is_numeric($request->input)) {
                    $student = Student::where('contact', $request->input)->first();
                    if (!$student || !Hash::check($request->password, $student->password)) {
                        return response()->json([
                            'success' => false,
                            'code' => 1,
                            'locale' => 'en',
                            'message' => "Enter correct credentials",
                        ], 401);
                    }
                } else {
                    $student = Student::where('email', $request->input)->first();
                    if (!$student || !Hash::check($request->password, $student->password)) {
                        return response()->json([
                            'success' => false,
                            'code' => 1,
                            'locale' => 'en',
                            'message' => "Enter correct credentials",
                        ], 401);
                    }
                }
                $token = $student->createToken('sanctum')->plainTextToken;
                return response()->json([
                    'success' => true,
                    'code' => 0,
                    'locale' => 'en',
                    'message' => "ok",
                    'token' => $token
                ], 200);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => $ex->getMessage()
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function logout(Request $request)
    {

    }

    public function state()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'states' => StateResource::collection(State::where('country_id', '101')->get()),
            ]
        ], 200);
    }

    public function course()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'courses' => CourseResource::collection(Course::where('status', 'enabled')->get()),
            ]
        ], 200);
    }

    public function coursedetail($id)
    {
        try {
            $course = Course::where('id', $id)->where('status', 'enabled')->firstOrFail();
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'courses' => new CourseResource($course),
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => 'No Data Found For Id ' . $id
            ], 400);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function package()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'testpackages' => TestpackageResource::collection(Testpackage::where('status', 'enabled')->with('course')->get()),
            ]
        ], 200);
    }

    public function packagedetail($id)
    {
        try {
            $package = Testpackage::where('id', $id)->where('status', 'enabled')->firstOrFail();
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'testpackages' => new TestpackageResource($package),
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => 'No Data Found For Id ' . $id
            ], 400);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function noticeboard()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'noticeboards' => NoticeboardResource::collection(Noticeboard::where('status', 'enabled')->get()),
            ]
        ], 200);
    }

    public function testimonial()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'testimonials' => TestimonialResource::collection(Testimonial::where('status', 'enabled')->get()),
            ]
        ], 200);
    }

    public function blog()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'blogs' => BlogResource::collection(Blog::where('status', 'enabled')->get()),
            ],
        ], 200);
    }

    public function blogdetail($id)
    {
        try {
            $blog = Blog::where('id', $id)->where('status', 'enabled')->firstOrFail();
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'blogs' => new BlogResource($blog),
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => 'No Data Found For Id ' . $id
            ], 400);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function faq()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'faqs' => FaqResource::collection(Faq::where('status', 'enabled')->get()),
            ]
        ], 200);
    }

    public function aboutus()
    {
        try {
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'aboutus' => new AboutusResource(Aboutus::firstOrFail()),
                ]
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function generalsetting()
    {
        try {
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'generalsetting' => new GeneralsettingResource(Generalsetting::firstOrFail()),
                ]
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function termsandcondition()
    {
        try {
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'termsandcondition' => new TermsandconditionResource(Termsandcondition::firstOrFail()),
                ]
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function refundandcancellation()
    {
        try {
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'refundandcancellation' => new RefundandcancellationResource(Refundandcancellation::firstOrFail()),
                ]
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function privacypolicy()
    {
        try {
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'privacypolicy' => new PrivacypolicyResource(Privacypolicy::firstOrFail()),
                ]
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function disclaimer()
    {
        try {
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'disclaimer' => new DisclaimerResource(Disclaimer::firstOrFail()),
                ]
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function test()
    {
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'tests' => TestResource::collection(
                    Test::where('status', 'enabled')
                        ->where('is_current_version', 1)
                        ->get()
                ),
            ]
        ], 200);
    }

    public function testdetail($id)
    {
        try {
            $test = Test::where('id', $id)
                ->where('status', 'enabled')
                ->where('is_current_version', 1)
                ->firstOrFail();
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'test' => new TestResource($test),
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => 'No Data Found For Id ' . $id
            ], 400);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }

    public function newsletter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:newsletters',
        ]);
        if ($validator->passes()) {
            try {
                $newsletter = new Newsletter();
                $newsletter->email = $request->email;
                $newsletter->save();
                return response()->json([
                    'success' => true,
                    'code' => 0,
                    'locale' => 'en',
                    'message' => "ok",
                ], 200);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => $ex->getMessage()
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function applink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact' => 'required|digits:10',
        ]);
        if ($validator->passes()) {
            try {
                $applink = new Appdownloadrequest();
                $applink->contact = $request->contact;
                $applink->save();
                return response()->json([
                    'success' => true,
                    'code' => 0,
                    'locale' => 'en',
                    'message' => "ok",
                ], 200);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => $ex->getMessage()
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function contactus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            'email' => 'required|email',
            'subject' => 'required|max:255',
            'message' => 'required',
        ]);
        if ($validator->passes()) {
            try {
                $contactus = new Contactus();
                $contactus->name = $request->name;
                $contactus->email = $request->email;
                $contactus->subject = $request->subject;
                $contactus->query = $request->message;
                $contactus->save();
                return response()->json([
                    'success' => true,
                    'code' => 0,
                    'locale' => 'en',
                    'message' => "ok",
                ], 200);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => $ex->getMessage()
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function studentdashboard()
    {
        $student = Student::findOrFail(Auth::user()->id);
        return response()->json([
            'success' => true,
            'code' => 0,
            'locale' => 'en',
            'message' => "ok",
            'data' => [
                'student' => new StudentResource($student),
                'states' => StateResource::collection(State::where('country_id', '101')->get()),
                'cities' => CityResource::collection(City::where('state_id', $student->state_id)->get()),
            ]
        ], 200);
    }

    public function updateprofile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            "email" => ["required", Rule::unique('students', 'email')->ignore(Auth::user()->id), "email"],
            "contact" => ["required", Rule::unique('students', 'contact')->ignore(Auth::user()->id), "digits:10"],
            'gender' => 'required',
            'dob' => 'required|date',
            'state' => 'required|integer',
            'city' => 'required|integer',
            'address' => 'required',
            'image' => 'nullable|image',
        ]);
        if ($validator->passes()) {
            try {
                $data = array(
                    'name' => $request->name,
                    'email' => $request->email,
                    'contact' => $request->contact,
                    'gender' => $request->gender,
                    'dob' => $request->dob,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'address' => $request->address,
                );
                if ($request->hasFile('image')) {
                    $profile = $request->image->store('students');
                    $uploadedimagename = $request->image->hashName();
                    if (!Storage::exists('students/thumb')) {
                        Storage::makeDirectory('students/thumb', 0775, true);
                    }
                    $path = storage_path('app/public/');
                    $img = $request->image;
                    $profilethumbnail = "students/thumb/" . $uploadedimagename;
                    Image::make($img)->resize(300, 300)->save($path . $profilethumbnail);
                    $data['image'] = $profile;
                    $data['imagethumbnail'] = $profilethumbnail;
                    Storage::delete(Auth::user()->image);
                    Storage::delete(Auth::user()->imagethumbnail);
                }
                Student::where('id', Auth::user()->id)->update($data);
                return response()->json([
                    'success' => true,
                    'code' => 0,
                    'locale' => 'en',
                    'message' => "ok",
                    'data' => [
                        'student' => new StudentResource(Student::findOrFail(Auth::user()->id)),
                    ]
                ], 200);
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => $ex->getMessage()
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function updatepassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "current_password" => "required",
            "new_password" => "required|same:confirm_password",
            "confirm_password" => "required",
        ]);
        if ($validator->passes()) {
            try {
                $student = Student::findOrFail(Auth::user()->id);
                if (Hash::check($request->current_password, $student->password)) {
                    $data = array(
                        'password' => Hash::make($request->new_password)
                    );
                    Student::where('id', Auth::user()->id)->update($data);
                    return response()->json([
                        'success' => true,
                        'code' => 0,
                        'locale' => 'en',
                        'message' => "ok",
                    ], 200);
                } else {
                    return response()->json([
                        'success' => false,
                        'code' => 1,
                        'locale' => 'en',
                        'message' => "error",
                        'error' => 'Password Didnt Match',
                    ], 400);
                }
            } catch (\Exception $ex) {
                return response()->json([
                    'success' => false,
                    'code' => 1,
                    'locale' => 'en',
                    'message' => "error",
                    'error' => $ex->getMessage()
                ], 400);
            }
        } else {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $validator->errors()->all(),
            ], 400);
        }
    }

    public function starttest($id)
    {
        try {
            Test::where('id', $id)
                ->where('status', 'enabled')
                ->where('is_current_version', 1)
                ->firstOrFail();
            $questionids = Testdetail::where('test_id', $id)->pluck('question_id')->toArray();
            return response()->json([
                'success' => true,
                'code' => 0,
                'locale' => 'en',
                'message' => "ok",
                'data' => [
                    'questions' => QuestionResource::collection(Question::whereIn('id', $questionids)->get()),
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => 'No Data Found For Id ' . $id
            ], 400);
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'code' => 1,
                'locale' => 'en',
                'message' => "error",
                'error' => $ex->getMessage()
            ], 400);
        }
    }
}
