<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TestReportController extends Controller
{
    public function index()
    {
        return view('admin.test-report.manage-test-report');
    }
}
