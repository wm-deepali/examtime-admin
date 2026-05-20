<?php

namespace App\Http\Controllers\Admin;

use App\DemoEnquiry;
use App\ContactUsAddress;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DemoEnquiryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    // app/Http/Controllers/DemoEnquiryController.php
public function index()
{
    $demoEnquiries = DemoEnquiry::all();
    return view('admin.demo_enquiries.index', compact('demoEnquiries'));
}

public function show($id)
{
    $demoEnquiry = DemoEnquiry::findOrFail($id);
    return view('admin.demo_enquiries.show', compact('demoEnquiry'));
}

public function destroy($id)
{
    $demoEnquiry = DemoEnquiry::findOrFail($id);
    $demoEnquiry->delete();
    return redirect()->route('admin.manage-demo-enquiries.index')->with('success', 'Demo enquiry deleted successfully.');
}

}
