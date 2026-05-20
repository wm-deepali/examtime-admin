<?php

namespace App\Http\Controllers\Admin;
use App\ReportAbuse;
use App\Http\Controllers\Controller; 
use Illuminate\Http\Request;

class ReportAbuseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
   public function index()
{
    $reports = ReportAbuse::all();
    return view('admin.report_abuse.index', compact('reports'));
}

public function show($id)
{
    $report = ReportAbuse::findOrFail($id);
    return view('admin.report_abuse.show', compact('report'));
}

public function destroy($id)
{
    $report = ReportAbuse::findOrFail($id);
    $report->delete();
    return redirect()->route('admin.manage-report-abuse.index')->with('success', 'Report deleted successfully.');
}

public function review($id)
    {
        $enquiry = ReportAbuse::findOrFail($id);
        $status = $enquiry->status == "Resolved" ? "Pending" : "Resolved";
       
        $enquiry->update(['status' => $status]);

        return redirect()->route('admin.manage-report-abuse.index')->with('success', 'Enquiry Reviewed successfully.');
    }
}
