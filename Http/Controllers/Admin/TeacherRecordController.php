<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Question;
use App\City;
use App\InterviewScheduleDetailTeacher;
use App\StudentTeacherOnCallLiveStreaming;
use App\LiveClassSchedule;
use App\Country;
use App\Course;
use App\ExamCategory;
use App\State;
use App\StudentTest;
use App\Subject;
use App\Teacher;
use App\TeacherDetail;
use App\TeacherExamTypeDetail;
use App\TeacherLiveCounsellingDetail;
use App\TeacherTestPayment;
use App\University;
use App\TeacherEducation;
use App\TeacherDocument;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\TeacherMobileNumber; 
use App\TeacherInterviewDetail; 
use App\TeacherLiveClassDetail; 
class TeacherRecordController extends Controller
{
    public function index(Request $request)
    {
            // question start
            $question_teachers = Teacher::withCount(['questions as approved_count' => function ($query) {
                    $query->where('is_approved', 'yes');
                }, 'questions as pending_count' => function ($query) {
                    $query->where('is_approved', 'no');
                }])
                ->whereHas('questions', function ($query) {
                    $query->where('marked_for_approval', 'yes');
                })
                 ->withCount('questions as total')
                ->latest()
                ->paginate(10);
            // question end
            //testpaper start
            $testpaper_teachers = Teacher::whereHas('student_tests')
                ->withCount(['student_tests as approved_count' => function ($query) {
                    $query->where('result_status', 'generated');
                }, 'student_tests as pending_count' => function ($query) {
                    $query->where('result_status', 'pending');
                }])
                ->withCount('student_tests as total')
                ->latest()
                ->paginate(10);
           
            
            //testpaper end
            
            //liveclass start
            $liveclass_teachers = Teacher::whereHas('student_teacher_live_class')
                ->withCount(['student_teacher_live_class as approved_count' => function ($query) {
                    $query->where('call_status', 'completed');
                }, 'student_teacher_live_class as pending_count' => function ($query) {
                    $query->where('call_status', '!=','completed');
                }])
                ->withCount('student_teacher_live_class as total')
                ->latest()
                ->paginate(10);
            
            
            //live class end
            
            //teacher oncall start
            $oncall_teachers = Teacher::whereHas('student_teacher_on_call_live_streamings')
                ->withCount(['student_teacher_on_call_live_streamings as approved_count' => function ($query) {
                   $query->where('call_status', 'completed');
                }, 'student_teacher_on_call_live_streamings as pending_count' => function ($query) {
                    $query->where('call_status', '!=','completed');
                }])
                ->withCount('student_teacher_on_call_live_streamings as total')
                ->latest()
                ->paginate(10);
           
            //teacher oncall end
            
            //interview start
            // $interview_teachers = Teacher::whereHas('student_teacher_interview')
            //     ->withCount(['student_teacher_interview as approved_count' => function ($query) {
            //         $query->where('call_status', 'completed');
            //     }, 'student_teacher_interview as pending_count' => function ($query) {
            //       $query->where('call_status', '!=','completed');
            //     }])
            //     ->withCount('student_teacher_interview as total')
            //     ->latest()
            //     ->paginate(10);
                
               $interview_teachers = Teacher::join('interview_schedules_teacher_detail', function ($join) {
                            $join->whereRaw("FIND_IN_SET(teachers.id, interview_schedules_teacher_detail.teacher_id)");
                        })
                ->select('teachers.*')
                ->selectRaw('COUNT(interview_schedules_teacher_detail.id) as total')
                ->selectRaw('SUM(IF(interview_schedules_teacher_detail.call_status = "completed", 1, 0)) as approved_count')
                ->selectRaw('SUM(IF(interview_schedules_teacher_detail.call_status != "completed", 1, 0)) as pending_count')
                ->groupBy('teachers.id')
                ->latest()
                ->paginate(10);

            
            //interview end
            
            return view('admin.teacher.manage-teacher-record')->with([
                'question_teachers' => $question_teachers,
                'testpaper_teachers' => $testpaper_teachers,
                'liveclass_teachers' => $liveclass_teachers,
                'oncall_teachers' => $oncall_teachers,
                'interview_teachers' => $interview_teachers, 
            ]);
    }
    
    public function manageTeacherQuestion(Request $request,$id)
    {
        try {
            if($request->ajax()) {
                $type = $request->type;
                $questions = Question::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->where('marked_for_approval','yes')->when($type, function($query,$type){
                    return $query->where('is_approved',$type == "approved" ? "yes" : "no");
                    })->paginate(10);
                
                return view('admin.teacher.ajax.teacher-record.manage-teacher-question')->with([
                    'questions' => $questions,
                ]);
            } else {
                $questions = Question::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->where('marked_for_approval','yes')->paginate(10);
                return view('admin.teacher.manage-teacher-question')->with([
                    'questions' => $questions,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTeachertestpaper(Request $request,$id)
    {
        try {
            if($request->ajax()) {
                $type = $request->type;
                $datas = StudentTest::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->when($type, function($query,$type){
                    return $query->where('result_status',$type == "approved" ? "generated" : "pending");
                    })->paginate(10);
                
                return view('admin.teacher.ajax.teacher-record.manage-teacher-testpaper')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = StudentTest::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->paginate(10);
                return view('admin.teacher.manage-teacher-testpaper')->with([
                    'datas' => $datas,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTeacherOnCalls(Request $request,$id)
    {
        try {
            if($request->ajax()) {
                $type = $request->type;
                $datas = StudentTeacherOnCallLiveStreaming::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->when($type, function($query,$type){
                    return $query->where('call_status',$type == "completed" ? "completed" : "!=", "completed");
                    })->paginate(10);
                
                return view('admin.teacher.ajax.teacher-record.manage-teacher-oncalls')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = StudentTeacherOnCallLiveStreaming::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->paginate(10);
                return view('admin.teacher.manage-teacher-oncalls')->with([
                    'datas' => $datas,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    
    public function manageTeacherliveclass(Request $request,$id)
    {
        try {
            if($request->ajax()) {
                $type = $request->type;
                $datas = LiveClassSchedule::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->when($type, function($query,$type){
                     return $query->where('call_status',$type == "completed" ? "completed" : "!=", "completed");
                    })->paginate(10);
                
                return view('admin.teacher.ajax.teacher-record.manage-teacher-liveclass')->with([
                    'datas' => $datas,
                ]);
            } else {
                $datas = LiveClassSchedule::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', decrypt($id));
                })->paginate(10);
                return view('admin.teacher.manage-teacher-liveclass')->with([
                    'datas' => $datas,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
    public function manageTeacherinterview(Request $request,$id)
    {
        try {
            $decryptedId = decrypt($id);
            if($request->ajax()) {
                $type = $request->type;
                $datas = InterviewScheduleDetailTeacher::latest()->whereNotNull('teacher_id')->when($id, function ($query, $id) {
                    return $query->where('teacher_id', 'like', '%' . decrypt($id) . '%');
                })->when($type, function($query,$type){
                    return $query->where('call_status',$type == "completed" ? "completed" : "!=", "completed");
                    })->paginate(10);
                
                return view('admin.teacher.ajax.teacher-record.manage-teacher-interview')->with([
                    'datas' => $datas,
                    'teacher_name' => Teacher::where('id',decrypt($id))->first()->full_name,
                ]);
            } else {
                $datas = InterviewScheduleDetailTeacher::latest()->whereNotNull('teacher_id')->when($id, function ($query) use ($id) { 
                    return $query->where('teacher_id', 'like', '%' . decrypt($id) . '%');
                })->paginate(10);
                
                return view('admin.teacher.manage-teacher-interview')->with([
                    'datas' => $datas,
                    'teacher_name' => Teacher::where('id',decrypt($id))->first()->full_name,
                ]);
            }
        } catch (\Exception $ex) {

        }
    }
}
