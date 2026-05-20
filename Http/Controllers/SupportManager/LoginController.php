<?php

namespace App\Http\Controllers\SupportManager;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Mail; 
use Hash;
use Illuminate\Support\Str;
use DB; 
use Carbon\Carbon; 

class LoginController extends Controller
{
    public function index()
    {
        return view('support-manager.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('support_manager')->attempt($credentials)) {
            $request->session()->regenerate();
            return redirect(route('support-manager.dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }
    
    public function showForgetPasswordForm()
    {
        return view('support-manager.forget-password');
    }
    
    public function submitForgetPasswordForm(Request $request)
    {
          $request->validate([

              'email' => 'required|email|exists:support_managers',

          ]);

          $token = Str::random(64);

          DB::table('manager_password_resets')->insert([

              'email' => $request->email, 

              'token' => $token, 

              'created_at' => Carbon::now()

            ]);

  

          Mail::send('emails.manager-forget-password', ['token' => $token], function($message) use($request){

              $message->to($request->email);

              $message->subject('Reset Password');

          });
          return back()->with('message', 'We have e-mailed your password reset link!');

     }
     
    public function showResetPasswordForm($token) { 
    
     return view('support-manager.forget-password-link', ['token' => $token]);
    
    }
    
    public function submitResetPasswordForm(Request $request)
    {
    
      $request->validate([
    
          'email' => 'required|email|exists:support_managers',
    
          'password' => 'required|string|min:6|confirmed',
    
          'password_confirmation' => 'required'
    
      ]);
    
    
    
      $updatePassword = DB::table('manager_password_resets')
    
                          ->where([
    
                            'email' => $request->email, 
    
                            'token' => $request->token
    
                          ])
    
                          ->first();
    
    
    
      if(!$updatePassword){
    
          return back()->withInput()->with('error', 'Invalid token!');
    
      }
    
    
    
      $user = DB::table('support_managers')->where('email', $request->email)
    
                  ->update(['password' => Hash::make($request->password)]);
    
      DB::table('manager_password_resets')->where(['email'=> $request->email])->delete();
    
      return redirect(route('support-manager.login'))->with('message', 'Your password has been changed!');
    
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect(route('support-manager.login'));
    }
}