<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            if($request->is('admin/*')) {
                return route('login');
            } else if($request->is('teacher/*')) {
                return route('teacher.login');
            } else if($request->is('support-manager/*')) {
                return route('support-manager.login');
            } else if($request->is('support-executive/*')) {
                return route('support-executive.login');
            } else {
                return route('/');
            }
        }
    }
}