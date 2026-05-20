<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Http\Controllers\Api\V1\AuthController;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register() 
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // 🔥 FORCE IPv4 (Fix Brevo SSL CN mismatch on Webmingo)
    stream_context_set_default([
        'socket' => [
            'bindto' => '0.0.0.0:0',
        ],
    ]);
        $auth = new AuthController();
        $auth->updateorderstudent();
        // $auth->resultstatus();
         $testtypes = [
           'full_test'=>'Full Test',
            'subject_wise'=>'Subject Wise',
            'chapter_wise'=>'Chapter Wise',
            'topic_wise'=>'Topic Wise',
            'current_affairs'=>'Current Affairs',
        ];

        // Share the array with all views
        View::share('testtypes', $testtypes);
        Schema::defaultStringLength(250);
        Paginator::useBootstrap();
    }
}
