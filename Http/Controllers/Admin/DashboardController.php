<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Student;
use App\Studentpackage;
use App\StudentTest;
use App\PermissionSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try{
            $total_order = Studentpackage::latest()->get();
            $total_student = Student::latest()->get();
            $total_test_given = StudentTest::latest()->get();
            $recent_orders = Studentpackage::latest()->whereDate('created_at',now())->get();
            $recent_students = Student::latest()->whereDate('created_at',now())->get();
            $recent_tests = StudentTest::latest()->where('exam_type','board_wise')->limit(15)->get();
            return view('admin.dashboard.manage-dashboard')->with([
                'total_order' => $total_order,
                'total_student' => $total_student,
                'total_test_given' => $total_test_given,
                'recent_orders' => $recent_orders,
                'recent_students' => $recent_students,
                'recent_tests' => $recent_tests,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }        
    }

    public function fetchDashboardRecentOrder($day)
    {
        try{
            $date = Carbon::now()->subDays($day);
            $recent_orders = Studentpackage::latest()->where('created_at','>=',$date)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.dashboard.ajax.recent-orders')->with([
                    'recent_orders' => $recent_orders,
                ])->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchDashboardRecentRegistration($day)
    {
        try {
            $date = Carbon::now()->subDays($day);
            $recent_students = Student::latest()->whereDate('created_at','>=',$date)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.dashboard.ajax.recent-registrations')->with([
                    'recent_students' => $recent_students,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function fetchDashboardRecentTest($type)
    {
        try {
            $recent_tests = StudentTest::latest()->where('exam_type',$type)->limit(15)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.dashboard.ajax.recent-tests')->with([
                    'recent_tests' => $recent_tests,
                ])->render(),
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function permissionsetting()
    {
        try{
            
            $datas = PermissionSetting::all();
            return view('admin.manage-permission-setting')->with([
                'datas' => $datas,
            ]);
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }        
    }
    
    public function updatepermissionsetting (Request $request){
        $data = $request->all();
        for ($i = 0; $i < count($request->id); $i++) {
              $agora = isset($request->input('agora')[$request->id[$i]]) && $request->input('agora')[$request->id[$i]] ? "yes" : "no";
              $zoom = isset($request->input('zoom')[$request->id[$i]]) && $request->input('zoom')[$request->id[$i]] ? "yes" : "no";
            
                PermissionSetting::find($request->id[$i])->update([
                    'agora' => $agora,
                    'zoom' => $zoom,
                ]);
            }

            return response()->json([
                    'success' => true,
                    'msgText' => 'Updated',
                ]);
    }
    
    public function zoom()
    {
        try{
            return view('admin.dashboard.zoom');
        } catch (\Exception $ex) {
            dd($ex->getMessage());
        }        
    }
}
