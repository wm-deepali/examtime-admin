<?php

namespace App\Http\Controllers\Admin;
use App\CareerEnquiry;
use App\Http\Controllers\Controller; 
use Illuminate\Http\Request;

class CareerEnquiryController extends Controller
{
    public function index()
    {
        $enquiries = CareerEnquiry::latest()->get();
        return view('admin.career_enquiries.index', compact('enquiries'));
    }

    public function show($id)
    {
        $enquiry = CareerEnquiry::findOrFail($id);
        return view('admin.career_enquiries.show', compact('enquiry'));
    }

    public function destroy($id)
    {
        $enquiry = CareerEnquiry::findOrFail($id);
        $enquiry->delete();
        return redirect()->route('admin.career-enquiries.index')->with('success', 'Enquiry deleted successfully.');
    }

    public function download($id)
    {
        $enquiry = CareerEnquiry::findOrFail($id);
        $pathToFile = public_path('storage/' . $enquiry->cv_file);
        return response()->download($pathToFile);
    }
     public function review($id)
    {
        $enquiry = CareerEnquiry::findOrFail($id);
        $status = $enquiry->status == "Reviewed" ? "Pending" : "Reviewed";
       
        $enquiry->update(['status' => $status]);

        return redirect()->route('admin.career-enquiries.index')->with('success', 'Enquiry Reviewed successfully.');
    }

}
