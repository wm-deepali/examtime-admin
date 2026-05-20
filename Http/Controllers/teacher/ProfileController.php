<?php

namespace App\Http\Controllers\teacher;

use PDF;
use App\City;
use App\Http\Controllers\Controller;
use App\State;
use App\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\TeacherMobileNumberAgrment;
use Illuminate\Support\Facades\Mail;
use App\Mail\TeacherAgreementAcceptNotify;
use App\TeacherMobileNumber;
use Illuminate\Support\Facades\DB;
use App\TeacherEducation;
use App\TeacherDocument;
use App\TeacherEmailVerification;

class ProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
        $states = State::where('country_id', $teacher->country_id)->get();
        $cities = City::where('state_id', $teacher->state_id)->get();
        return view('teacher.profile.index')->with([
            'teacher' => $teacher,
            'agreementPdf' => $teacher->agreement_pdf
                ? asset('storage/' . $teacher->agreement_pdf)
                : null,
            'states' => $states,
            'cities' => $cities,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $teacher = Teacher::findOrFail(Auth::guard('teacher')->user()->id);

        $validator = Validator::make($request->all(), [

            /* ================= PROFILE ================= */
            'photograph' => ['nullable', 'image', 'mimes:jpg,png,jpeg,gif', 'max:128', 'dimensions:max_width=600,max_height=600'],

            'first_name' => 'required|max:255',
            'last_name' => 'required|max:255',

            'email' => ['required', 'email', Rule::unique('teachers', 'email')->ignore($teacher->id)],
            'mobile_number' => ['required', 'digits:10', Rule::unique('teachers', 'mobile_number')->ignore($teacher->id)],
            'phone_number' => ['nullable', 'digits:10', Rule::unique('teachers', 'phone_number')->ignore($teacher->id)],

            'website' => 'nullable|url',
            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date',

            'experience_in_year' => 'required|integer|min:0',
            'experience_in_month' => 'required|integer|min:0|max:11',

            'address' => 'required',
            'state' => 'required',
            'city' => 'required',
            'pincode' => 'required|digits:6',

            /* ================= KYC ================= */
            'aadhaar_number' => 'nullable|digits:12',
            'pancard_number' => 'nullable|max:20',

            'aadhaar_document_front' => 'nullable|image|mimes:jpg,jpeg,png|max:512',
            'aadhaar_document_back' => 'nullable|image|mimes:jpg,jpeg,png|max:512',
            'pancard_document' => 'nullable|image|mimes:jpg,jpeg,png|max:512',

            /* ================= BANK ================= */
            'account_type' => 'nullable|in:Saving,Current',
            'account_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'ifsc_code' => 'nullable|string|max:20',
            'bank_name' => 'nullable|string|max:255',
            'bank_branch' => 'nullable|string|max:255',
            'cancelled_cheque_document' => 'nullable|image|mimes:jpg,jpeg,png|max:512',

            /* ================= EDUCATION ================= */
            'qualification.*' => 'required',
            'passing_year.*' => 'required',
            'college_name.*' => 'required',
            'education_document.*' => 'nullable|image|mimes:jpg,jpeg,png|max:512',

            /* ================= OTHER DOC ================= */
            'document_name.*' => 'nullable',
            'document.*' => 'nullable|image|mimes:jpg,jpeg,png|max:512',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }

        DB::beginTransaction();

        try {

            /* ================= MAIN DATA ================= */
            $data = [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'mobile_number' => $request->mobile_number,
                'phone_number' => $request->phone_number,

                'website' => $request->website,
                'gender' => $request->gender,
                'dob' => $request->dob,

                'address' => $request->address,
                'state_id' => $request->state,
                'city_id' => $request->city,
                'pincode' => $request->pincode,

                'experience_in_year' => $request->experience_in_year,
                'experience_in_month' => $request->experience_in_month,
                'experience' => $this->calculateExperience(
                    $request->experience_in_year,
                    $request->experience_in_month
                ),

                'teacher_bio' => $request->teacher_bio ?? $teacher->teacher_bio,

                /* KYC */
                'aadhaar_number' => $request->aadhaar_number,
                'pancard_number' => $request->pancard_number,

                /* BANK */
                'account_type' => $request->account_type,
                'account_name' => $request->account_name,
                'account_number' => $request->account_number,
                'ifsc_code' => $request->ifsc_code,
                'bank_name' => $request->bank_name,
                'bank_branch' => $request->bank_branch,
            ];

            /* ================= FILE UPLOADS ================= */

            if ($request->hasFile('photograph')) {
                $data['photograph'] = $request->photograph
                    ->store("teachers/{$teacher->code}/photograph");
            }

            if ($request->hasFile('aadhaar_document_front')) {
                $data['aadhaar_document_front'] = $request->aadhaar_document_front
                    ->store("teachers/{$teacher->code}/aadhaar");
            }

            if ($request->hasFile('aadhaar_document_back')) {
                $data['aadhaar_document_back'] = $request->aadhaar_document_back
                    ->store("teachers/{$teacher->code}/aadhaar");
            }

            if ($request->hasFile('pancard_document')) {
                $data['pancard_document'] = $request->pancard_document
                    ->store("teachers/{$teacher->code}/pancard");
            }

            if ($request->hasFile('cancelled_cheque_document')) {
                $data['cancelled_cheque_document'] = $request->cancelled_cheque_document
                    ->store("teachers/{$teacher->code}/cheque");
            }

            $teacher->update($data);

            /* ================= EDUCATION ================= */
            TeacherEducation::where('teacher_id', $teacher->id)
                ->whereNotIn('id', $request->education_id ?? [])
                ->delete();

            foreach ($request->qualification as $key => $qualification) {

                $edu = [
                    'teacher_id' => $teacher->id,
                    'qualification' => $qualification,
                    'passing_year' => $request->passing_year[$key],
                    'college_name' => $request->college_name[$key],
                ];

                if (!empty($request->education_document[$key])) {
                    $edu['education_document'] =
                        $request->education_document[$key]
                            ->store("teachers/{$teacher->code}/education");
                }

                TeacherEducation::updateOrCreate(
                    ['id' => $request->education_id[$key] ?? 0],
                    $edu
                );
            }

            /* ================= OTHER DOCUMENTS ================= */
            TeacherDocument::where('teacher_id', $teacher->id)
                ->whereNotIn('id', $request->document_id ?? [])
                ->delete();

            foreach ($request->document_name ?? [] as $key => $name) {

                $doc = [
                    'teacher_id' => $teacher->id,
                    'document_name' => $name,
                ];

                if (!empty($request->document[$key])) {
                    $doc['document'] =
                        $request->document[$key]
                            ->store("teachers/{$teacher->code}/other");
                }

                TeacherDocument::updateOrCreate(
                    ['id' => $request->document_id[$key] ?? 0],
                    $doc
                );
            }

            DB::commit();

            return response()->json(['success' => true]);

        } catch (\Exception $ex) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function calculateExperience($experience_in_year, $experience_in_month)
    {
        if ($experience_in_year == 0 && $experience_in_month == 0) {
            return "Fresher";
        } elseif ($experience_in_year > 0 && $experience_in_month > 0) {
            return $experience_in_year . " Year " . $experience_in_month . " Month";
        } elseif ($experience_in_year > 0 && $experience_in_month == 0) {
            return $experience_in_year . " Year";
        } elseif ($experience_in_year == 0 && $experience_in_month > 0) {
            return $experience_in_month . " Month";
        } else {
            return "";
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
        //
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
        //
    }
    public function sendotopteacheragrm(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => 'required|digits:10',
            'accepttc' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        $mobile_number = $request->mobile_number;
        $otp = rand(100000, 999999);
        TeacherMobileNumberAgrment::updateOrInsert(['mobile_number' => $mobile_number], ['mobile_number' => $mobile_number, 'otp' => $otp, 'status' => 'notverified']);
        // $message="Congratulations! you have received a business inquiry Name: $name Email Id: $otp Mobile: $mobile_number Service: Hello Regards Web Mingo";
        $message = "$otp is the One Time Password(OTP) to verify your MOB number at Web Mingo, This OTP is Usable only once and is valid for 10 min,PLS DO NOT SHARE THE OTP WITH ANYONE";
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
        $url = $url . 'DLT_TE_ID=' . $dlt_id;
        $url = rtrim($url, "&");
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
    public function verifyotpteacheragrm(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => 'required|digits:10',
            'otp' => 'required|exists:teacher_mobilenumbers_agrm',
        ], [
            'otp.exists' => 'Invalid Otp'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        $teacher = TeacherMobileNumberAgrment::where('otp', $request->otp)->where('mobile_number', $request->mobile_number)->first();
        if ($teacher) {
            $teacher->update(['status' => 'verified']);
            $teachern = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $teachern->update(['agrement_status' => 'verified']);
            return response()->json([
                'success' => true,
                'message' => 'Succesfully Verified Otp',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Otp',
            ]);
        }


    }
    public function teachersendaggrement(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => 'required|digits:10',
            'otp' => 'required|exists:teacher_mobilenumbers_agrm',
        ], [
            'otp.exists' => 'Invalid Otp'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }
        $teacher = TeacherMobileNumberAgrment::where('otp', $request->otp)->where('mobile_number', $request->mobile_number)->where('status', 'verified')->first();
        if ($teacher) {
            $teachern = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $term = \App\ManageTermContent::where('id', 1)->first();
            $content = $term->content;
            $replacements = [
                'TEACHER_NAME' => $teachern->first_name . " " . $teachern->last_name,
                'TEACHER_ADDRESS' => $teachern->address,
                'DATE' => date('dS'),
                'MONTH' => date('M'),
                'YEAR' => date('Y'),
                'CITY' => $teachern->city ? $teachern->city->name : "NA",
                'STATE' => $teachern->state ? $teachern->state->name : "NA",
                'ZIPCODE' => $teachern->pincode,
            ];
            foreach ($replacements as $search => $replace) {
                $content = str_replace("{" . $search . "}", $replace, $content);
            }
            $pdf = PDF::loadView('teacher.pdf.print-agreement', [
                'teacher' => $teachern,
                'content' => $content,
            ]);

            $date = date("YmdHis");
            Storage::put('invoices/invoices' . $date . '.pdf', $pdf->output());
            $teachern->agreement_pdf = '/invoices/invoices' . $date . '.pdf';
            $teachern->update(['agrement_status' => 'Submitted for Approval']);
            $teachern = Teacher::findOrFail(Auth::guard('teacher')->user()->id);
            $teachern->pdf_url = url('public/storage') . '/invoices/invoices' . $date . '.pdf';

            // \Mail::to($teachern->email)->send(new \App\Mail\TeacherAgreementAcceptMail($teachern));
            // \Mail::to(env('MAIL_TO'))->send(new \App\Mail\AdminTeacherAgreementAcceptMail($teachern));

            Mail::to(env('MAIL_TO'))->send(new TeacherAgreementAcceptNotify($teachern));


            return response()->json([
                'success' => true,
                'message' => 'Succesfully Verified',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Please Verify Your Mobile Number',
            ]);
        }


    }

    /* =====================================================
       SEND MOBILE OTP  (USING YOUR EXISTING SMS LOGIC)
    ===================================================== */
    public function sendMobileOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => 'required|digits:10|unique:teachers,mobile_number,' . Auth::id(),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }

        $mobile_number = $request->mobile_number;
        $otp = rand(100000, 999999);

        $teacher = TeacherMobileNumber::where('mobile_number', $mobile_number)->first();
        // if ($teacher && $teacher->status === 'verified') {
        //     return response()->json([
        //         'success' => false,
        //         'code' => 402,
        //         'message' => 'Mobile is Already Verified',
        //     ]);
        // }

        TeacherMobileNumber::updateOrInsert(
            ['mobile_number' => $mobile_number],
            ['otp' => $otp, 'status' => 'pending']
        );

        // ===== YOUR SMS GATEWAY (UNCHANGED) =====
        $message = "$otp is the One Time Password(OTP) to verify your MOB number at Web Mingo, This OTP is Usable only once and is valid for 10 min,PLS DO NOT SHARE THE OTP WITH ANYONE";

        $dlt_id = '1307161465983326774';
        $request_parameter = [
            'authkey' => '133780AZGqc6gKWfh63da1812P1',
            'mobiles' => $mobile_number,
            'message' => urlencode($message),
            'sender' => 'WMINGO',
            'route' => '4',
            'country' => '91',
            'unicode' => '1',
        ];

        $url = "http://sms.webmingo.in/api/sendhttp.php?";
        foreach ($request_parameter as $key => $val) {
            $url .= $key . '=' . $val . '&';
        }
        $url .= 'DLT_TE_ID=' . $dlt_id;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, rtrim($url, "&"));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);

        return response()->json([
            'success' => true,
            'message' => 'Otp Successfully Send on Your mobile number!',
        ]);
    }

    /* =====================================================
       VERIFY MOBILE OTP
    ===================================================== */
    public function verifyMobileOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => 'required|digits:10',
            'otp' => 'required|exists:teacher_mobilenumbers,otp',
        ], [
            'otp.exists' => 'Enter Correct Otp',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }

        $otpRow = TeacherMobileNumber::where('otp', $request->otp)
            ->where('mobile_number', $request->mobile_number)
            ->first();

        if (!$otpRow) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect Otp',
            ]);
        }

        $otpRow->update(['status' => 'verified']);

        Teacher::where('id', Auth::id())
            ->update(['mobile_number' => $request->mobile_number]);

        return response()->json([
    'success' => true,
    'message' => 'Successfully Verified Mobile Number',
    'mobile'  => $request->mobile_number,
]);
    }

    /* =====================================================
       SEND EMAIL OTP
    ===================================================== */
    public function sendEmailOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:teachers,email,' . Auth::id(),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }

        $otp = rand(100000, 999999);

        TeacherEmailVerification::updateOrCreate(
            ['email' => $request->email],
            [
                'otp' => $otp,
                'status' => 'pending'
            ]
        );

        // SIMPLE MAIL (use your existing mail config)
        Mail::raw("Your OTP to verify email is: $otp", function ($mail) use ($request) {
            $mail->to($request->email)
                ->subject('Email Verification OTP');
        });

        return response()->json([
            'success' => true,
            'message' => 'OTP sent on email successfully',
        ]);
    }

    /* =====================================================
       VERIFY EMAIL OTP
    ===================================================== */
    public function verifyEmailOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required',
        ], [
            'otp.required' => 'OTP is required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
        }

        $record = TeacherEmailVerification::where([
            'email' => $request->email,
            'otp' => $request->otp,
        ])->first();

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid OTP',
            ]);
        }

        // mark verified
        $record->update(['status' => 'verified']);

        // update teacher email
        Teacher::where('id', Auth::id())
            ->update(['email' => $request->email]);

        return response()->json([
    'success' => true,
    'message' => 'Email verified successfully',
    'email'   => $request->email,
]);
    }

}
