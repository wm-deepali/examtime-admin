<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use App\Teacher;
use App\Question;
use App\InterviewScheduleDetailTeacher;
use App\StudentTeacherOnCallLiveStreaming;
use App\LiveClassSchedule;
use App\StudentTest;
use Illuminate\Database\Eloquent\Builder;
class TransactionSummaryController extends Controller
{
    public function index(Request $request)
    {
        if($request->ajax()){
            $month = $request->month;
            $year = $request->year;
            $page = $request->page;
            $type = $request->type;
            $startday = date('01 M', strtotime("1 $month $year"));
            $endday = date('t M', strtotime("1 $month $year"));
            $startdate = date('Y-m-01 00:00', strtotime("1 $month $year"));
            $enddate = date('Y-m-t 23:59:59', strtotime("1 $month $year"));
            
        }else{
            $month = date('F');
            $year = date('Y');
            $startday = date('01 M');
            $endday = date('d M');
            $startdate = date('Y-m-01 00:00');
            $enddate = date('Y-m-d H:i');
        }
        
            // question start
            
            $dateArray = array(
                'startdate'=>$startdate,
                'enddate'=>$enddate,
                );
           $question_teachers = Teacher::whereHas('questions', function (Builder $query) use ($dateArray) {
                $query->where('is_approved', 'yes')
                      ->whereBetween('created_at', [$dateArray['startdate'], $dateArray['enddate']]);
            })
            ->withSum('questions', 'payable_amount')
            ->paginate(10);
            // print_r($question_teachers);
            // die();
            // question end
            //testpaper start
            $testpaper_teachers = Teacher::whereHas('student_tests', function (Builder $query) use ($dateArray) {
                $query->whereBetween('created_at', [$dateArray['startdate'], $dateArray['enddate']]);
            })
            ->withSum('student_tests', 'payable_amount')
            ->paginate(10);
           
            
            //testpaper end
            
            //liveclass start
            $liveclass_teachers = Teacher::whereHas('student_teacher_live_class', function (Builder $query) use ($dateArray) {
                $query->whereBetween('date', [$dateArray['startdate'], $dateArray['enddate']])->where('call_status',"completed");
            })
            ->withSum('student_teacher_live_class as total_remuneration', 'teacher_remuneration_amount_payable')
            ->paginate(10);
            
            
            //live class end
            
            //teacher oncall start
            $oncall_teachers = Teacher::whereHas('student_teacher_on_call_live_streamings', function (Builder $query) use ($dateArray) {
                $query->whereBetween('created_at', [$dateArray['startdate'], $dateArray['enddate']])->where('call_status',"completed");
            })
            ->withSum('student_teacher_on_call_live_streamings as total_remuneration', 'teacher_remuneration_amount_payable')
            ->paginate(10);
           
            //teacher oncall end
            
            //interview start
                
               $interview_teachers = Teacher::join('interview_schedules_teacher_detail', function ($join) {
                            $join->whereRaw("FIND_IN_SET(teachers.id, interview_schedules_teacher_detail.teacher_id)");
                        })
                ->select('teachers.*')
                ->whereBetween('interview_schedules_teacher_detail.date', [$dateArray['startdate'], $dateArray['enddate']])
                ->where('interview_schedules_teacher_detail.call_status',"completed")
                ->selectRaw('SUM(interview_schedules_teacher_detail.teacher_remuneration_amount_payable) as total_remuneration')
                ->groupBy('teachers.id')
                ->latest()
                ->paginate(10);

            
            //interview end
            if($request->ajax()){
                if($type == "question_wise" ){
                     return view('admin.transaction-summary.ajax.question-payment')->with([
                     'question_teachers' => $question_teachers,
                     'startday' => $startday, 
                     'endday' => $endday, 
                     'month' => $month, 
                     'year' => $year, 
                ]);
                }
                 if($type == "testpaper_wise" ){
                     return view('admin.transaction-summary.ajax.testpaper-payment')->with([
                     'testpaper_teachers' => $testpaper_teachers,
                     'startday' => $startday, 
                      'endday' => $endday, 
                      'month' => $month, 
                     'year' => $year, 
                ]);
                }
                 if($type == "oncall_wise" ){
                     return view('admin.transaction-summary.ajax.teacheroncall-payment')->with([
                     'oncall_teachers' => $oncall_teachers,
                     'startday' => $startday, 
                      'endday' => $endday, 
                      'month' => $month, 
                     'year' => $year, 
                ]);
                }
                 if($type == "liveclass_wise" ){
                     return view('admin.transaction-summary.ajax.liveclass-payment')->with([
                     'liveclass_teachers' => $liveclass_teachers,
                     'startday' => $startday, 
                    'endday' => $endday, 
                    'month' => $month, 
                     'year' => $year, 
                ]);
                }
                 if($type == "interview_wise" ){
                     return view('admin.transaction-summary.ajax.interview-payment')->with([
                     'interview_teachers' => $interview_teachers,
                     'startday' => $startday, 
                    'endday' => $endday, 
                    'month' => $month, 
                     'year' => $year, 
                ]);
                }
                
            }else{
                return view('admin.transaction-summary.index')->with([
                'question_teachers' => $question_teachers,
                'testpaper_teachers' => $testpaper_teachers,
                'liveclass_teachers' => $liveclass_teachers,
                'oncall_teachers' => $oncall_teachers,
                'interview_teachers' => $interview_teachers, 
                'startday' => $startday, 
                'endday' => $endday, 
                'month' => $month, 
                'year' => $year, 
            ]);
            }
            
    }
    
    public function manageTrasactionQuestion(Request $request,$id="")
    {
        try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = Question::latest()
                ->where('is_current_version',1)
                ->whereNotNull('teacher_id')
                ->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })
                ->where('marked_for_approval', 'yes')
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('created_at', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('created_at', $year);
                })
                ->where('is_approved', 'yes')
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-question')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = Question::where('is_current_version',1)->latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('created_at', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('marked_for_approval','yes')->where('is_approved',"yes")->paginate(10);
                
                $teachers = Teacher::whereHas('questions')->get();
                return view('admin.transaction-summary.manage-transaction-question')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTrasactiontestpaper(Request $request,$id="")
    {
        try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = StudentTest::latest()
                ->whereNotNull('teacher_id')
                ->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('created_at', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('created_at', $year);
                })
                 ->where('result_status',"generated")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-testpaper')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = StudentTest::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('created_at', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('result_status',"generated")->paginate(10);
                
                $teachers = Teacher::whereHas('student_tests')->get();
                return view('admin.transaction-summary.manage-transaction-testpaper')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTrasactionOnCalls(Request $request,$id="")
    {
        try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = StudentTeacherOnCallLiveStreaming::latest()
                ->whereNotNull('teacher_id')
                ->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('created_at', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('created_at', $year);
                })
                 ->where('call_status',"completed")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-oncalls')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = StudentTeacherOnCallLiveStreaming::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('created_at', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('call_status',"completed")->paginate(10);
                
                $teachers = Teacher::whereHas('student_teacher_on_call_live_streamings')->get();
                return view('admin.transaction-summary.manage-transaction-oncalls')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTrasactionliveclass(Request $request,$id="")
    {
         try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = LiveClassSchedule::latest()
                ->whereNotNull('teacher_id')
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', $teacher);
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('date', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('date', $year);
                })
                 ->where('call_status',"completed")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-liveclass')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = LiveClassSchedule::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id', decrypt($id)["id"]) ->whereBetween('date', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('call_status',"completed")->paginate(10);
                
                $teachers = Teacher::whereHas('student_teacher_live_class')->get();
                return view('admin.transaction-summary.manage-transaction-liveclass')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    public function manageTrasactioninterview(Request $request,$id="")
    {
         try {
           
            if($request->ajax()) {
                $teacher = $request->teacher;
                $month = $request->month;
                $year = $request->year;
                $datas = InterviewScheduleDetailTeacher::latest()
                ->whereNotNull('teacher_id')
                ->when($teacher, function ($query, $teacher) {
                    return $query->where('teacher_id', 'like' ,'%'.$teacher.'%');
                })
                ->when($month, function ($query, $month) {
                    $monthNumber = date('m', strtotime($month)); // Convert month name to month number
                    return $query->whereMonth('date', $monthNumber);
                })
                ->when($year, function ($query, $year) {
                    return $query->whereYear('date', $year);
                })
                 ->where('call_status',"completed")
                ->paginate(10);
                
                return view('admin.transaction-summary.ajax.manage-transaction-interview')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = InterviewScheduleDetailTeacher::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    $data = decrypt($id);
                    $month = $data['m'];
                    $year = $data['y'];
                    return $query->where('teacher_id','like' ,'%'.decrypt($id)["id"].'%')->whereBetween('date', [date('Y-m-01 00:00', strtotime("1 $month $year")),date('Y-m-t 23:59:59', strtotime("1 $month $year")) ]);
                })->where('call_status',"completed")->paginate(10);
                
                $teachers = Teacher::all();
                return view('admin.transaction-summary.manage-transaction-interview')->with([
                    'datas' => $datas,
                    'teachers' => $teachers,
                    'data' => $id ? decrypt($id) : ['id'=>'','m'=>'','y'=>''],
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
}
