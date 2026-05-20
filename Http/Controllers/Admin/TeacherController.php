<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Board;
use App\City;
use App\Country;
use App\Course;
use App\ExamCategory;
use App\State;
use App\StudentTest;
use App\Subject;
use App\Teacher;
use App\TeacherDetail;
use App\TeacherExamTypeDetail;
use App\TeacherLiveCounsellingDetail;
use App\TeacherTestPayment;
use App\University;
use App\TeacherEducation;
use App\TeacherDocument;
use App\TeacherActivityLog;
use App\User;
use App\TeacherType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\TeacherMobileNumber; 
use App\TeacherInterviewDetail; 
use App\TeacherLiveClassDetail; 
use Illuminate\Support\Facades\Mail;
use App\Mail\TeacherAgreementNotify;
use App\Mail\TeacherAgreementApproveNotify;
use App\Mail\TeacherWelcomeMail;
class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $teachers = Teacher::whereNotIn('status', ['pending', 'rejected'])
            ->latest()
            ->paginate(10);

        if($request->ajax()) {
            return view('admin.teacher.ajax.manage-teachers')->with([
                'teachers' => $teachers,
            ]);
        } else {
            return view('admin.teacher.manage-teacher')->with([
                'teachers' => $teachers,
            ]);
        }
    }


    public function create()
    {
        $countries = Country::all();
        $boards = Board::all();
        $universities = University::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $teacherTypes = TeacherType::all();
        return view('admin.teacher.add-teacher')->with([
            'countries' => $countries,
            'boards' => $boards,
            'universities' => $universities,
            'exam_categories' => $exam_categories,
             'teacherTypes'=> $teacherTypes,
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
            if($teacher && $teacher->status == "verified"){
                return response()->json([
                'success'=>false,
                'code' => 402,
                'message'=>'Mobile is Already Verified',
            ]);
            }
        TeacherMobileNumber::updateOrInsert(['mobile_number'=>$mobile_number],['mobile_number'=>$mobile_number,'otp'=>$otp]);
        // $message="Congratulations! you have received a business inquiry Name: $name Email Id: $otp Mobile: $mobile_number Service: Hello Regards Web Mingo";
        $message="$otp is the One Time Password(OTP) to verify your MOB number at Web Mingo, This OTP is Usable only once and is valid for 10 min,PLS DO NOT SHARE THE OTP WITH ANYONE";
                $dlt_id = '1307161465983326774';
                $request_parameter = array(
                    'authkey'   => '133780AZGqc6gKWfh63da1812P1',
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
       public function calculateExperience($experience_in_year, $experience_in_month) {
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
    public function store(Request $request)
    {
        $rules = [
            'teacher_type' => 'required',
            'exam_type' => 'required',
            'modules' => 'required',
          //  'remuneration_type_for_question' => 'required',
          //  'remuneration_amount_for_question' => 'required',
            'first_name'=>'required',
            'last_name'=>'required',
            'mobile_number'=>'required|digits:10|unique:teachers',
            'email'=>'required|email|unique:teachers',
            // 'phone_number'=>'required|digits:10|unique:teachers',
            'password'=>'required|min:6|confirmed',
            'password_confirmation'=>'required',
            'website'=>'required',
            'experience_in_month'=>'required',
            'experience_in_year'=>'required',
            'address'=>'required',
            'country'=>'required',
            'state'=>'required',
            'city'=>'required',
            'language' => 'required',
            'gender' => 'required',
            'dob' => 'required',
            'pincode'=>'required',
            'live_counselling' => 'required',
            'qualification.*'=>'required',
            'passing_year.*'=>'required',
            'college_name.*'=>'required',
            'education_document.*'=>'required',
            // 'experience'=>'required',
            'pancard_number'=>'required',
            'pancard_document'=>'required',
            'aadhaar_number'=>'required',
            'aadhaar_document_front'=>'required',
            'aadhaar_document_back'=>'required',
            'cancelled_cheque_document'=>'required',
            'photograph' => ['required','image','mimes:jpg,png,jpeg'],
            // 'photograph' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'document_name.*'=>'required',
            'document.*'=>'required',
            'account_type'=>'required',
            'account_name'=>'required',
            'account_number'=>'required',
            'ifsc_code'=>'required',
            'bank_name'=>'required',
            'bank_branch'=>'required',
        ];
        $customAttributes=[
            'document_name.*' => 'document name',
            'document.*' => 'document',
            'qualification.*' => 'qualification',
            'passing_year.*' => 'passing year',
            'college_name.*' => 'college name',
            'education_document.*' => 'education document', 
            ];
        $validator = Validator::make($request->all(), $rules,[
            '*.required' => 'The :attribute field is required.',
            ],$customAttributes);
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
                    'remuneration_type_for_question' => $request->remuneration_type_for_question,
                    'remuneration_amount_for_question' => $request->remuneration_amount_for_question,
                    'first_name' => $request->first_name,
                    'last_name' => $request->last_name,
                    'mobile_number' => $request->mobile_number,
                    'gender' => $request->gender,
                    'dob' => $request->dob,
                    'email' => $request->email,
                    'phone_number' => $request->phone_number,
                    'password' => Hash::make($request->password),
                    'website' => $request->website,
                    'address' => $request->address,
                    'country_id' => $request->country,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'pincode' => $request->pincode,
                     'live_counselling' => 'yes',
                    // 'qualification' => $request->qualification,
                    'experience' => $this->calculateExperience($request->experience_in_year,$request->experience_in_month),
                    'experience_in_year' => $request->experience_in_year,
                    'experience_in_month' => $request->experience_in_month,
                    'pancard_number' => $request->pancard_number,
                    'aadhaar_number' => $request->aadhaar_number,
                    'account_type' => $request->account_type,
                    'account_name' => $request->account_name,
                    'account_number' => $request->account_number,
                    'ifsc_code' => $request->ifsc_code,
                    'bank_name' => $request->bank_name,
                    'bank_branch' => $request->bank_branch,
                    'teacher_bio' => $request->teacher_bio ?? null,
                    'is_premium' => $request->is_premium ?? "no",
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
                // if($request->hasFile('education_document')){
                //     $teacherData['education_document']=$request->education_document->store('teachers/'.$code.'/business');
                // }
                if($request->hasFile('cancelled_cheque_document')){
                    $teacherData['cancelled_cheque_document']=$request->cancelled_cheque_document->store('teachers/'.$code.'/cheque');
                }
                if($request->hasFile('photograph')){
                    $teacherData['photograph']=$request->photograph->store('teachers/'.$code.'/photograph');
                }
               
                foreach($request->document_name as $key=>$documentname){
                   $doc = [
                        'teacher_id' => $teacher->id,
                        'document_name' => $documentname,
                    ];
                    if ($request->hasFile('document') && isset($request->document[$key]) && $request->file('document')[$key]->isValid()) {
                            $doc['document'] = $request->file('document')[$key]->store('teachers/'.$code.'/other');
                        }
                    TeacherDocument::create($doc);
                }
                
                foreach($request->qualification as $key=>$qualification){
                   $doc1 = [
                        'teacher_id' => $teacher->id,
                        'qualification' => $qualification,
                        'passing_year' => $request->passing_year[$key],
                        'college_name' => $request->college_name[$key],
                    ];
                    if ($request->hasFile('education_document') && isset($request->education_document[$key]) && $request->file('education_document')[$key]->isValid()) {
                            $doc1['education_document'] = $request->file('education_document')[$key]->store('teachers/'.$code.'/education');
                        }
                    TeacherEducation::create($doc1);
                }
                
                $teacher->update($teacherData);
                Mail::to($teacher->email)->send(new TeacherAgreementNotify($teacher));
                DB::commit();
                return response()->json([
                    'success' => true,
                    'teacher_id' => $teacher->id,
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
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

    public function show($id)
    {
        try {
            $teacher = Teacher::findOrFail($id);
            return view('admin.teacher.view-teacher')->with([
                'teacher' => $teacher
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function edit($id)
    {
        try {
            $teacher = Teacher::findorFail($id);
            $countries = Country::all();
            $states = State::where('country_id',$teacher->country_id)->get();
            $cities = City::where('state_id',$teacher->state_id)->get();
            $boards = Board::all();
            $universities = University::all();
            $exam_categories = ExamCategory::whereNull('parent_id')->get();

            $exam_type_board_details = json_decode($teacher->board_details_exam_type,true);
            $exam_type_university_details = json_decode($teacher->university_details_exam_type,true);
            $exam_type_exam_category_details = json_decode($teacher->exam_category_details_exam_type,true);

            $on_call_board_details = json_decode($teacher->board_details_teacher_on_call,true);
            $on_call_university_details = json_decode($teacher->university_details_teacher_on_call,true);
            $on_call_exam_category_details = json_decode($teacher->exam_category_details_teacher_on_call,true);
            
            $live_class_board_details = json_decode($teacher->board_details_teacher_live_class,true);
            $live_class_university_details = json_decode($teacher->university_details_teacher_live_class,true);
            $live_class_exam_category_details = json_decode($teacher->exam_category_details_teacher_live_class,true);
            
            $interview_board_details = json_decode($teacher->board_details_teacher_interview,true);
            $interview_university_details = json_decode($teacher->university_details_teacher_interview,true);
            $interview_exam_category_details = json_decode($teacher->exam_category_details_teacher_interview,true);
            $teacherTypes = TeacherType::all();

            return view('admin.teacher.edit-teacher')->with([
                'teacher' => $teacher,
                'countries' => $countries,
                'states' => $states,
                'cities' => $cities,
                'boards' => $boards,
                'universities' => $universities,
                'exam_categories' => $exam_categories,
                'exam_type_board_details' => $exam_type_board_details,
                'exam_type_university_details' => $exam_type_university_details,
                'exam_type_exam_category_details' => $exam_type_exam_category_details,
                'on_call_board_details' => $on_call_board_details,
                'on_call_university_details' => $on_call_university_details,
                'on_call_exam_category_details' => $on_call_exam_category_details,
                'live_class_board_details' => $live_class_board_details,
                'live_class_university_details' => $live_class_university_details,
                'live_class_exam_category_details' => $live_class_exam_category_details,
                'interview_board_details' => $interview_board_details,
                'interview_university_details' => $interview_university_details,
                'interview_exam_category_details' => $interview_exam_category_details,
                'teacherTypes'=> $teacherTypes,
                
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function update(Request $request, $id)
    {
        
        $validator = Validator::make($request->all(), [
            'teacher_type' => 'required',
            'exam_type' => 'required',
            'modules' => 'required',
            'language' => 'required',
            // 'remuneration_type_for_question' => 'required',
            // 'remuneration_amount_for_question' => 'required',
            'first_name'=>'required',
            'last_name'=>'required',
            "mobile_number"=>["required","digits:10",Rule::unique('teachers')->ignore($id)],
            "email"=>["required","email",Rule::unique('teachers')->ignore($id)],
            // "phone_number"=>["required","digits:10",Rule::unique('teachers')->ignore($id)],
            'password'=>'nullable|min:6',
            'website'=>'nullable',
            'address'=>'required',
            'gender'=>'required',
            'dob'=>'required',
            'country'=>'required',
            'state'=>'required',
            'city'=>'required',
            'pincode'=>'required',
            'live_counselling' => 'required',
            'qualification.*'=>'required',
            'passing_year.*'=>'required',
            'college_name.*'=>'required',
            'education_document.*'=>'nullable',
            'experience_in_year'=>'required',
            'experience_in_month'=>'required',
            'pancard_number'=>'nullable',
            'pancard_document'=>'nullable',
            'aadhaar_number'=>'nullable',
            'aadhaar_document_front'=>'nullable',
            'aadhaar_document_back'=>'nullable',
            'cancelled_cheque_document'=>'nullable',
            'photograph' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            // 'other_document'=>'nullable',
            'document_name.*'=>'nullable',
            'document.*'=>'nullable',
            'account_type'=>'nullable',
            'account_name'=>'nullable',
            'account_number'=>'nullable',
            'ifsc_code'=>'nullable',
            'bank_name'=>'nullable',
            'bank_branch'=>'nullable',
        ]);
        
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $teacher = Teacher::findOrFail($id);
                $wasPending = $teacher->status == 'pending';
                $data = array(
                    'teacher_type' => $request->teacher_type,
                    'exam_type' => $request->exam_type,
                    'modules'  => $request->modules,
                    'remuneration_type_for_question' => $request->remuneration_type_for_question,
                    'remuneration_amount_for_question' => $request->remuneration_amount_for_question,
                    'first_name' => $request->first_name,
                    'last_name' => $request->last_name,
                    'mobile_number' => $request->mobile_number,
                    'email' => $request->email,
                    'language' => $request->language,
                    'phone_number' => $request->phone_number,
                    'website' => $request->website,
                    'address' => $request->address,
                    'country_id' => $request->country,
                    'gender' => $request->gender,
                    'dob' => $request->dob,
                    'state_id' => $request->state,
                    'city_id' => $request->city,
                    'pincode' => $request->pincode,
                    'live_counselling' => 'yes',
                    // 'qualification' => $request->qualification,
                    'experience' => $this->calculateExperience($request->experience_in_year,$request->experience_in_month),
                     'experience_in_year' => $request->experience_in_year,
                    'experience_in_month' => $request->experience_in_month,
                    'pancard_number' => $request->pancard_number,
                    'aadhaar_number' => $request->aadhaar_number,
                    'account_type' => $request->account_type,
                    'account_name' => $request->account_name,
                    'account_number' => $request->account_number,
                    'ifsc_code' => $request->ifsc_code,
                    'bank_name' => $request->bank_name,
                    'bank_branch' => $request->bank_branch,
                    'teacher_bio' => $request->teacher_bio ?? $teacher->teacher_bio,
                    'agrement_status' => $request->agrement_status,
                    'is_premium' => $request->is_premium ?? $teacher->is_premium,
                );

                if($request->filled('password')) {
                    $data['password'] = Hash::make($request->password);
                }

                if($request->hasFile('pancard_document')) {
                    $data['pancard_document'] = $request->pancard_document->store('teachers/'.$teacher->code.'/pancard');
                }

                if($request->hasFile('aadhaar_document_front')) {
                    $data['aadhaar_document_front'] = $request->aadhaar_document_front->store('teachers/'.$teacher->code.'/aadhaar');
                }

                if($request->hasFile('aadhaar_document_back')) {
                    $data['aadhaar_document_back'] = $request->aadhaar_document_back->store('teachers/'.$teacher->code.'/aadhaar');
                }

                // if($request->hasFile('education_document')) {
                //     $data['education_document'] = $request->education_document->store('teachers/'.$teacher->code.'/business');
                // }

                if($request->hasFile('cancelled_cheque_document')) {
                    $data['cancelled_cheque_document'] = $request->cancelled_cheque_document->store('teachers/'.$teacher->code.'/cheque');
                }

                if($request->hasFile('photograph')) {
                    $data['photograph'] = $request->photograph->store('teachers/'.$teacher->code.'/photograph');
                }

                // if($request->hasFile('other_document')) {
                //     $data['other_document'] = $request->other_document->store('teachers/'.$teacher->code.'/other');
                // }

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
                TeacherDocument::where('teacher_id',$teacher->id)->whereNotIn('id',$request->document_id)->delete();
                foreach($request->document_name as $key=>$documentname){
                   $doc = [
                        'teacher_id' => $teacher->id,
                        'document_name' => $documentname,
                    ];
                    if ($request->hasFile('document') && isset($request->document[$key]) && $request->file('document')[$key]->isValid()) {
                            $doc['document'] = $request->file('document')[$key]->store('teachers/'.$teacher->code.'/other');
                        }else{
                            if($request->document_id[$key]){
                              $doc1['education_document'] =  TeacherDocument::where('teacher_id',$teacher->id)->where('id',$request->document_id[$key])->first()->document;
                            }
                        }
                    TeacherDocument::updateOrCreate(['id'=>$request->document_id[$key]],$doc);
                }
                TeacherEducation::where('teacher_id',$teacher->id)->whereNotIn('id',$request->education_id)->delete();
                foreach($request->qualification as $key=>$qualification){
                   $doc1 = [
                        'teacher_id' => $teacher->id,
                        'qualification' => $qualification,
                        'passing_year' => $request->passing_year[$key],
                        'college_name' => $request->college_name[$key],
                    ];
                    
                        if ($request->hasFile('education_document') && isset($request->education_document[$key]) && $request->file('education_document')[$key]->isValid()) {
                            $doc1['education_document'] = $request->file('education_document')[$key]->store('teachers/'.$teacher->code.'/education');
                        }else{
                            if($request->education_id[$key]){
                              $doc1['education_document'] =  TeacherEducation::where('teacher_id',$teacher->id)->where('id',$request->education_id[$key])->first()->education_document;
                            }
                        }
                    
                    
                    TeacherEducation::updateOrCreate(['id'=>$request->education_id[$key]],$doc1);
                }
                
                $teacher->update($data);
                
              if ($wasPending) {
    $teacher->status = 'active';
    $teacher->save();

    // Send Agreement Email
    Mail::to($teacher->email)->send(new TeacherAgreementNotify($teacher));

    // Send Welcome Email
    Mail::to($teacher->email)->send(new TeacherWelcomeMail($teacher));
}


                DB::commit();
                return response()->json([
                    'success'=>true,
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

    public function destroy($id)
    {
        DB::beginTransaction();
        try{
            $teacher = Teacher::findOrFail($id);
            TeacherDetail::where('teacher_id',$teacher->id)->delete();
            $teacher->delete();
            DB::commit();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex){
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function changeStatus(Request $request , $id)
    {
        $teacher = Teacher::findOrFail($id);
        if($teacher->status =='active') {
            $status='block';
        } else {
            $status='active';
        }
        $teacher->update(['status'=>$status]);
        return response()->json([
            'success' => true,
        ]);
    }
    
    public function agreementApproveByAdmin(Request $request , $id)
    {
        $teacher = Teacher::findOrFail($id);
        if($teacher->agreement_pdf !='' && $teacher->agrement_status == 'Submitted for Approval') {
            $status='approved';
            
            Mail::to($teacher->email)->send(new TeacherAgreementApproveNotify($teacher));
            
        } else {
            $status=$teacher->agrement_status;
        }
        $teacher->update(['agrement_status'=>$status]);
        return response()->json([
            'success' => true,
        ]);
    }

    public function fetchTeacherTests($id)
    {
        try{
            $teacher = Teacher::findOrFail($id);
            $academic_results = StudentTest::where('exam_type','board_wise')->where('teacher_id',$teacher->id)->get();
            $university_results = StudentTest::where('exam_type','course_wise')->where('teacher_id',$teacher->id)->get();
            $competitive_results = StudentTest::where('exam_type','category_wise')->where('teacher_id',$teacher->id)->get();
            return response()->json([
                "success" => True,
                "html" => view('admin.teacher.ajax.view-teacher-tests')->with([
                    'teacher' => $teacher,
                    'academic_results' => $academic_results,
                    'university_results' => $university_results,
                    'competitive_results' => $competitive_results,
                ])->render(),
            ]);
        } catch(\Exception $ex){
            return response()->json([
                'msgCode' => '400',
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function allTests($id)
    {
        try {
            $teacher = Teacher::findOrFail($id);
            $total_results = StudentTest::where('teacher_id',$teacher->id)->get();
            $academic_results = StudentTest::where('exam_type','board_wise')->where('teacher_id',$teacher->id)->get();
            $university_results = StudentTest::where('exam_type','course_wise')->where('teacher_id',$teacher->id)->get();
            $competitive_results = StudentTest::where('exam_type','category_wise')->where('teacher_id',$teacher->id)->get();
            return view('admin.teacher.teacher-all-tests')->with([
                'teacher' => $teacher,
                'total_results' => $total_results,
                'academic_results' => $academic_results,
                'university_results' => $university_results,
                'competitive_results' => $competitive_results,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function pendingTests($id)
    {
        try {
            $teacher = Teacher::findOrFail($id);
            $total_results = StudentTest::where('teacher_id',$teacher->id)->get();
            $academic_results = StudentTest::where('exam_type','board_wise')->where('teacher_id',$teacher->id)->where('result_status','pending')->get();
            $university_results = StudentTest::where('exam_type','course_wise')->where('teacher_id',$teacher->id)->where('result_status','pending')->get();
            $competitive_results = StudentTest::where('exam_type','category_wise')->where('teacher_id',$teacher->id)->where('result_status','pending')->get();
            return view('admin.teacher.teacher-pending-tests')->with([
                'teacher' => $teacher,
                'total_results' => $total_results,
                'academic_results' => $academic_results,
                'university_results' => $university_results,
                'competitive_results' => $competitive_results,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function completedTests($id)
    {
        try {
            $teacher = Teacher::findOrFail($id);
            $total_results = StudentTest::where('teacher_id',$teacher->id)->get();
            $academic_results = StudentTest::where('exam_type','board_wise')->where('teacher_id',$teacher->id)->where('result_status','generated')->get();
            $university_results = StudentTest::where('exam_type','course_wise')->where('teacher_id',$teacher->id)->where('result_status','generated')->get();
            $competitive_results = StudentTest::where('exam_type','category_wise')->where('teacher_id',$teacher->id)->where('result_status','generated')->get();
            return view('admin.teacher.teacher-completed-tests')->with([
                'teacher' => $teacher,
                'total_results' => $total_results,
                'academic_results' => $academic_results,
                'university_results' => $university_results,
                'competitive_results' => $competitive_results,
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function fetchTestDetail($id)
    {
        try {
            $test = StudentTest::findOrFail($id);
            return response()->json([
                "success" => True,
                "html" => view('admin.ajax.test-detail')->with([
                    'test' => $test,
                ])->render(),
            ]);
        } catch (\Exception $ex) {

        }
    }

    public function teacherTestSummary()
    {
        $teachers = Teacher::all();
        return view('admin.teacher.teacher-test-summary')->with([
            'teachers' => $teachers,
        ]);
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
            'remuneration_type_for_test' => 'required',
            'remuneration_amount_for_test' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $board_details = json_decode($request->board_details);
                $university_details = json_decode($request->university_details);
                $exam_category_details = json_decode($request->exam_category_details);
                $teacher = Teacher::findOrFail($request->teacher);
                $teacher->update([
                    'remuneration_type_for_test' => $request->remuneration_type_for_test,
                    'remuneration_amount_for_test' => $request->remuneration_amount_for_test,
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
            'remuneration_type_for_counseling' => 'required',
            'remuneration_amount_for_counseling' => 'required',
            'remuneration_amount_for_counseling_student' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $board_details = json_decode($request->board_details);
                $university_details = json_decode($request->university_details);
                $exam_category_details = json_decode($request->exam_category_details);
                $teacher = Teacher::findOrFail($request->teacher);
                $teacher->update([
                    'remuneration_type_for_counseling' => $request->remuneration_type_for_counseling,
                    'remuneration_amount_for_counseling' => $request->remuneration_amount_for_counseling,
                    'remuneration_amount_for_counseling_student' => $request->remuneration_amount_for_counseling_student,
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
            'remuneration_type_for_live_class' => 'required',
            'remuneration_amount_for_live_class' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $board_details = json_decode($request->board_details);
                $university_details = json_decode($request->university_details);
                $exam_category_details = json_decode($request->exam_category_details);
                $teacher = Teacher::findOrFail($request->teacher);
                $teacher->update([
                    'remuneration_type_for_live_class' => $request->remuneration_type_for_live_class,
                    'remuneration_amount_for_live_class' => $request->remuneration_amount_for_live_class,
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

    public function manageTeacherTestPayment()
    {
        try {
            $now = Carbon::now();
            $weekStartDate = $now->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate = $now->endOfWeek()->format('Y-m-d H:i');
            $currentWeek = array(
                'weekStartDate' => $weekStartDate,
                'weekEndDate' => $weekEndDate
            );
            $ongoing_teachers = Teacher::whereHas('student_tests',function(Builder $query) use($currentWeek){
                $query->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']]);
            })->get();
            foreach($ongoing_teachers as $ongoing_teacher) {
                $student_tests = StudentTest::latest()->where('teacher_id',$ongoing_teacher->id)->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
                $ongoing_teacher->total_tests = $student_tests->count();
                $ongoing_teacher->payable_amount = $student_tests->SUM('payable_amount');
                $ongoing_teacher->weekStart = $now->startOfWeek()->format('d M');
                $ongoing_teacher->weekEnd = $now->endOfWeek()->format('d M');
                $ongoing_teacher->latest_date = $student_tests->first()->created_at ?? '-';
            }
            $pending_teachers = Teacher::whereHas('student_tests',function(Builder $query) use($weekStartDate) {
                $query->where('payment_status','pending')->where('created_at','<',$weekStartDate);
            })->get();
            foreach($pending_teachers as $pending_teacher) { 
                $student_tests = StudentTest::latest()->where('teacher_id',$pending_teacher->id)->where('created_at','<',$weekStartDate)->where('payment_status','pending')->get();
                $pending_teacher->total_tests = $student_tests->count();
                $pending_teacher->payable_amount = $student_tests->SUM('payable_amount');
                $pending_teacher->latest_date = $student_tests->first()->created_at ?? '-';
                $pending_teacher->payOut_from = (isset($student_tests->last()->created_at)) ? Carbon::parse($student_tests->last()->created_at)->format('d M Y') : '-';
                $pending_teacher->payOut_to = (isset($student_tests->first()->created_at)) ? Carbon::parse($student_tests->first()->created_at)->format('d M Y') : '-';
            }
            $released_payments = TeacherTestPayment::all();
            return view('admin.teacher.manage-teacher-test-payment')->with([
                'ongoing_teachers' => $ongoing_teachers,
                'pending_teachers' => $pending_teachers,
                'released_payments' => $released_payments
            ]);
        } catch(\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function fetchReleasePaymentTest($teacher_id,$payment_type)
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
                $student_tests = StudentTest::latest()->where('teacher_id',$teacher->id)->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
            } elseif($payment_type == 'pending') {
                $student_tests = StudentTest::latest()->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('payment_status','pending')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('admin.teacher.ajax.release-payment')->with([
                    'teacher' => $teacher,
                    'payment_type' => $payment_type,
                    'student_tests' => $student_tests,
                    'student_test_ids' =>implode(',',$student_tests->pluck('id')->toArray())
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function submitReleasePaymentTest(Request $request,$teacher_id,$payment_type)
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
                $student_test_ids = $request->student_test_ids;
                while(true) {
                    $transaction_number='TRN-'.random_int(100000, 999999);
                    if (!TeacherTestPayment::where('transaction_number',$transaction_number)->exists()) {
                        break;
                    }
                }
                if($payment_type == 'ongoing') {
                    $student_tests = StudentTest::latest()->whereIn('id',explode(',',$student_test_ids))->where('teacher_id',$teacher->id)->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
                    $payment_for_week_start = (isset($student_tests->last()->created_at)) ? Carbon::parse($student_tests->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($student_tests->first()->created_at)) ? Carbon::parse($student_tests->first()->created_at)->format('d M Y') : '-';
                    StudentTest::whereIn('id',explode(',',$student_test_ids))->where('teacher_id',$teacher->id)->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->update([
                        'payment_status' => 'paid',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);
                    TeacherTestPayment::create([
                        'teacher_id' => $teacher->id,
                        'total_billed_tests' => $student_tests->count(),
                        'total_billed_amount' => $student_tests->SUM('payable_amount'),
                        'student_test_ids' => $student_test_ids,
                        'payment_mode' => $request->payment_mode,
                        'transaction_number' => $transaction_number,
                        'payment_release_date' => now(),
                        'payment_for_week_start' => $payment_for_week_start,
                        'payment_for_week_end' => $payment_for_week_end,
                        'teacher_payment_status' => 'released',
                    ]);
                } elseif($payment_type == 'pending') {
                    $student_tests = StudentTest::latest()->whereIn('id',explode(',',$student_test_ids))->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('payment_status','pending')->get();
                    $payment_for_week_start = (isset($student_tests->last()->created_at)) ? Carbon::parse($student_tests->last()->created_at)->format('d M Y') : '-';
                    $payment_for_week_end = (isset($student_tests->first()->created_at)) ? Carbon::parse($student_tests->first()->created_at)->format('d M Y') : '-';
                    StudentTest::whereIn('id',explode(',',$student_test_ids))->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('payment_status','pending')->update([
                        'payment_status' => 'paid',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);
                    TeacherTestPayment::create([
                        'teacher_id' => $teacher->id,
                        'total_billed_tests' => $student_tests->count(),
                        'total_billed_amount' => $student_tests->SUM('payable_amount'),
                        'student_test_ids' => $student_test_ids,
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

    public function testPaymentInvoice($teacher_test_payment_id)
    {
        try {
            $released_payment = TeacherTestPayment::where('id',$teacher_test_payment_id)->firstOrFail();
            $teacher = Teacher::findOrFail($released_payment->teacher_id);
            $admin = User::findOrFail(2);
            return view('admin.teacher.test-payment-invoice')->with([
                'teacher' => $teacher,
                'released_payment' => $released_payment,
                'admin' => $admin,
            ]);
        } catch(\Exception $ex) {
            dd($ex->getMessage());
        }
    }

    public function fetchTestPaymentList($teacher_id,$payment_type)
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
                $student_tests = StudentTest::latest()->where('teacher_id',$teacher->id)->where('payment_status','pending')->whereBetween('created_at',[$currentWeek['weekStartDate'],$currentWeek['weekEndDate']])->get();
            } elseif($payment_type == 'pending') {
                $student_tests = StudentTest::latest()->where('teacher_id',$teacher->id)->where('created_at','<',$weekStartDate)->where('payment_status','pending')->get();
            } else {
                $student_tests = StudentTest::latest()->where('teacher_id',$teacher->id)->where('payment_status','paid')->get();
            }
            return response()->json([
                "success" => true,
                "html" => view('admin.teacher.ajax.teacher-test-list')->with([
                    'teacher' => $teacher,
                    'student_tests' => $student_tests,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchReleasedTestPaymentList($released_payment_id)
    {
        try{
            $released_payment = TeacherTestPayment::where('id',$released_payment_id)->firstOrFail();
            $teacher = Teacher::findOrFail($released_payment->teacher_id);
            $student_tests = StudentTest::latest()->whereIn('id',explode(',',$released_payment->student_test_ids))->where('teacher_id',$teacher->id)->where('payment_status','paid')->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.teacher.ajax.teacher-test-list')->with([
                    'teacher' => $teacher,
                    'student_tests' => $student_tests,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function fetchTeacherAvailability()
    {
       $lastActivities = TeacherActivityLog::join(
        DB::raw('(SELECT teacher_id, MAX(created_at) AS last_activity 
                  FROM teacher_activity_logs 
                  GROUP BY teacher_id) t'),
        function ($join) {
            $join->on('teacher_activity_logs.teacher_id', '=', 't.teacher_id')
                 ->on('teacher_activity_logs.created_at', '=', 't.last_activity');
        }
    )
    ->select('teacher_activity_logs.*')
    ->paginate(10);
            
        return view('admin.teacher.teacher-availabilities')->with([
                'lastActivities' => $lastActivities
            ]);    
        
    }
    
    public function fetchTeacherActivities($id)
    {
        $lastActivities = TeacherActivityLog::where('teacher_id', $id)->latest()->paginate(10);
            
        return view('admin.teacher.teacher-activity-history')->with([
               'lastActivities' => $lastActivities
            ]);    
        
    }
    
public function pending(Request $request)
{
    $status = $request->get('status', 'pending');

    $teachers = Teacher::with('teacher_educations')
        ->when($status == 'pending', function ($q) {
            $q->where('status', 'pending');
        })
        ->when($status == 'rejected', function ($q) {
            $q->where('status', 'rejected');
        })
        ->orderBy('id', 'desc')
        ->paginate(10);

    if ($request->ajax()) {
        return view('admin.teacher.pending', compact('teachers', 'status'))->render();
    }

    return view('admin.teacher.pending', compact('teachers', 'status'));
}

public function rejectTeacher($id)
{
    $teacher = Teacher::find($id);

    if (!$teacher) {
        return response()->json([
            'success' => false,
            'message' => 'Teacher not found.'
        ]);
    }

    // Update status to rejected
    $teacher->status = 'rejected';
    $teacher->save();

    return response()->json([
        'success' => true,
        'message' => 'Teacher has been rejected successfully.'
    ]);
}


}
