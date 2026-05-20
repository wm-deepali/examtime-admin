<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Auth;
class SingleLogin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && Auth::guard('student')->user()->session_identifier !== session('session_identifier')) {
        // Session identifier has changed, log out the user
    //   print_r(Auth::guard('student')->user()->session_identifier); // Auth::guard('student')->logout();
    //   print_r(session('session_identifier')); // Auth::guard('student')->logout();
    //   die();
        Auth::guard('student')->logout();
        return redirect('/')->with('error', 'You have been logged out from another device.');
    }

    return $next($request);
    }
}
