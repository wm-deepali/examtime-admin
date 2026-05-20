<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\State;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use App\ContentWriterMobileNumber;
use PDF;
class UserController extends Controller
{
    public function myAccount()
    {
        // $this->authorize('isAdmin');
        $user=User::findOrFail(Auth::user()->id);
        $states = State::where('country_id',101)->get();
        return view('admin.user.my-account')->with([
            'user' => $user,
            'states' => $states,
        ]);
    }

    public function updateMyAccount(Request $request)
    {
        $request->validate([
            'company_name'=>'required|max:255',
            'name'=>'required|max:255',
            "email"=>['required',Rule::unique('users')->ignore(Auth::user()->id),'email'],
            "mobile_number"=>['required',Rule::unique('users')->ignore(Auth::user()->id),'digits:10'],
            'contact_for_alert'=>'required|max:255',
            'email_for_contact_us_form'=>'required|max:255',
            'email_for_newsletter_subscription'=>'required|max:255',
            'email_for_app_download_request'=>'required|max:255',
            'address'=>'required',
            'state' => 'required',
            'show_company_name'=>'required',
            'show_logo'=>'required',
            'image'=>'nullable|image',
            'logo'=>'nullable|image',
        ]);
        try{
            $user=User::findOrFail(Auth::user()->id);
            $data=array(
                'company_name'=>$request->company_name,
                'name'=>$request->name,
                'email'=>$request->email,
                'mobile_number'=>$request->mobile_number,
                'contact_for_alert'=>$request->contact_for_alert,
                'email_for_contact_us_form'=>$request->email_for_contact_us_form,
                'email_for_newsletter_subscription'=>$request->email_for_newsletter_subscription,
                'email_for_app_download_request'=>$request->email_for_app_download_request,
                'address'=>$request->address,
                'state_id' => $request->state,
                'show_company_name'=>$request->show_company_name,
                'show_logo'=>$request->show_logo,
            );
            if($request->hasFile('image')){
                if(isset($user->image) && Storage::exists($user->image)){
                    Storage::delete($user->image);
                }
                $data['image'] = $request->image->store('profile');
            }
            if($request->hasFile('logo')){
                if(isset($user->logo) && Storage::exists($user->logo)){
                    Storage::delete($user->logo);
                }
                $data['logo'] = $request->logo->store('logo');
            }
            $user->update($data);
            return redirect(route('admin.my-account'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.my-account'))->with('error',$ex->getMessage());
        }
    }

    public function security()
    {
        return view('admin.user.login-security');
    }

    public function updatesecurity(Request $request)
    {
        $request->validate([
            "password"=>"required|min:6|same:confirm_password",
            "confirm_password"=>"required",
        ]);
        try{
            $user=User::findOrFail(Auth::user()->id);
            User::where('id',Auth::user()->id)->update([
                'password'=>Hash::make($request->password)
            ]);
            return redirect()->back()->with('success','Password Changed Successfully');
        }
        catch(\Exception $ex){
            return redirect()->back()->with('error',$ex->getMessage());
        }
    }
    public function managedeclarationcontentwriter(){
        $term = \App\ManageTermContent::where('id',2)->first();
        $content = $term->content;
        $user=User::findOrFail(Auth::user()->id);
        $replacements = [
            'CONTENTWRITER_NAME' => $user->name,
            'DATE' => date('dS-M-Y'),
        ];
        foreach ($replacements as $search => $replace) {
            $content = str_replace("{" . $search . "}", $replace, $content);
        }
        return view('admin.content-writer.manage-declaration',compact('user','content'));
    }
    public function sendotopcontentwriteragrm(Request $request){
        $validator = Validator::make($request->all(), [
            'mobile_number'=>'required|digits:10',
            'accepttc'=>'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $mobile_number = $request->mobile_number;
        $otp = rand(100000,999999);
        ContentWriterMobileNumber::updateOrInsert(['mobile_number'=>$mobile_number],['mobile_number'=>$mobile_number,'otp'=>$otp,'status'=>'notverified']);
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
    public function verifyotpcontentwriteragrm(Request $request){
        $validator = Validator::make($request->all(), [
            'mobile_number'=>'required|digits:10',
            'otp'=>'required|exists:contentwriter_mobilenumbers',
        ],[
            'otp.exists'=>'Invalid Otp']);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $teacher = ContentWriterMobileNumber::where('otp',$request->otp)->where('mobile_number',$request->mobile_number)->first();
        if($teacher){
            $teacher->update(['status'=>'verified']);
            $usern =  User::findOrFail(Auth::user()->id);
            $usern->update(['agrement_status'=>'verified']);
            return response()->json([
                    'success' => true,
                    'message' => 'Succesfully Verified Otp',
                ]);
        }else{
             return response()->json([
                    'success' => false,
                    'message' => 'Invalid Otp',
                ]);
        }
        
        
    }
    public function contentwritersendaggrement(Request $request){
        $validator = Validator::make($request->all(), [
            'mobile_number'=>'required|digits:10',
            'otp'=>'required|exists:contentwriter_mobilenumbers',
        ],[
            'otp.exists'=>'Invalid Otp']);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        $user = ContentWriterMobileNumber::where('otp',$request->otp)->where('mobile_number',$request->mobile_number)->where('status','verified')->first();
        if($user){
            $usern =  User::findOrFail(Auth::user()->id);
            $term = \App\ManageTermContent::where('id',2)->first();
            $content = $term->content;
            $replacements = [
                'CONTENTWRITER_NAME' => $usern->name,
                'DATE' => date('dS-M-Y'),
            ];
            foreach ($replacements as $search => $replace) {
                $content = str_replace("{" . $search . "}", $replace, $content);
            }
            $pdf = PDF::loadView('admin.pdf.print-agreement', [
                'user' => $usern,
                'content' => $content,
            ]);
            $date = date("YmdHis");
            Storage::put('invoices/invoices'.$date.'.pdf', $pdf->output());
            $usern->agreement_pdf = '/invoices/invoices'.$date.'.pdf';
             $usern->update(['agrement_status'=>'Submitted for Approval']);
             $usern =  User::findOrFail(Auth::user()->id);
           $usern->pdf_url=url('public/storage').'/invoices/invoices'.$date.'.pdf';
           \Mail::to($usern->email)->send(new \App\Mail\ContentWriterAgreementAcceptMail($usern));
           \Mail::to(env('MAIL_TO'))->send(new \App\Mail\AdminContentWriterAgreementAcceptMail($usern));
            return response()->json([
                    'success' => true,
                    'message' => 'Succesfully Verified',
                ]);
        }else{
             return response()->json([
                    'success' => false,
                    'message' => 'Please Verify Your Mobile Number',
                ]);
        }
        
        
    }
}
