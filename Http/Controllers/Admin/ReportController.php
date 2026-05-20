<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\StudentOrder;
use Illuminate\Support\Facades\DB;
use App\StudentTest;

class ReportController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function salesReport()
    {
        $reports = StudentOrder::latest()->get();
        return view('admin.reports.sales-report', compact('reports'));
       
    }

    public function salesReportShow($id)
    {
        $report = StudentOrder::findOrFail($id);
        return view('admin.reports.sales-report-show', compact('report'));
    }

    public function testReport()
    {
       
        $reports = DB::table('student_tests')
                ->join('tests', 'tests.id', '=', 'student_tests.test_id')
                ->selectRaw("DATE(student_tests.created_at) as date,
                            SUM(CASE WHEN tests.paper_type = 'previous_year' THEN 1 ELSE 0 END) as previous_year,
                            SUM(CASE WHEN tests.test_type = 'topic_wise' THEN 1 ELSE 0 END) as topic_wise,
                            SUM(CASE WHEN tests.test_type = 'subject_wise' THEN 1 ELSE 0 END) as subject_wise,
                            SUM(CASE WHEN tests.test_type = 'chapter_wise' THEN 1 ELSE 0 END) as chapter_wise,
                            SUM(CASE WHEN tests.test_type = 'full_test' THEN 1 ELSE 0 END) as full_test
                ")->groupBy(DB::raw('DATE(student_tests.created_at)'))->get();
    
        return view('admin.reports.test-report', compact('reports'));
    }


    public function testReporthistory($date)
    {
        $reports = StudentTest::with('exam_category', 'competitive_commission')->whereDate('created_at', $date)->latest()->get();
        return view('admin.reports.test-report-history', compact('reports'));
    }

    public function testReportShow($id)
    {
        $report = StudentTest::findOrFail($id);
        return view('admin.reports.test-report-show', compact('report'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('teacher.report.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
