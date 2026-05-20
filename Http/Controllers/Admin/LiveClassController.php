<?php

namespace App\Http\Controllers\Admin;

use DateTime;
use App\Board;
use App\Course;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\LiveClass;
use App\University;
use App\TeacherExamTypeDetail;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\LiveClassPackage;
use App\LiveClassReview;
use App\Teacher;
use App\TeacherLiveClassPayment;
use App\LiveClassSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;
class LiveClassController extends Controller
{ 
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $schedules = LiveClass::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.live-class.ajax.manage-live-class')->with([
                'schedules' => $schedules,
            ]);
        } else {
            return view('admin.live-class.manage-live-class')->with([
                'schedules' => $schedules,
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $packages = LiveClassPackage::all();
        return view('admin.live-class.create-live-class')->with([
            'packages' => $packages,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    
    public function store(Request $request)
    {
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'package' => 'required',
            'teacher' => 'required',
            'date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
            'description' => 'required',
            'image' => ['required','image','mimes:jpg,png,jpeg,png,webp','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                
                $image = "";
                if($request->hasFile('image')) {
                    $image = $request->image->store('liveschedule');
                }
                $starttime = DateTime::createFromFormat('g:ia', $request->start_time);
                if(date('Y-m-d') == $request->date && strtotime($request->start_time) < strtotime(now())){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["start_time"=>['Start time must be graeter then or equal to now']],
            ]); 
                }
                if((strtotime($request->end_time) < strtotime($request->start_time))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["end_time"=>['End time Must be graeter then start time']],
            ]);  
                }
                $endtime = DateTime::createFromFormat('g:ia', $request->end_time);
                $teacher = LiveClass::where('teacher_id',$request->teacher)->where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->first();
                if($teacher){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
               
                $package = LiveClassPackage::findOrFail($request->package);
                $data=array(
                    'title' => $request->title,
                    'package_id' => $request->package,
                    'teacher_id' => $request->teacher,
                    'start_time' => $starttime,
                    'end_time' => $endtime,
                    'date' => $request->date,
                    'description' => $request->description,
                    'exam_type' => $package->exam_type,
                    'image' => $image,
                    'status' => $request->status,
                );
                LiveClass::create($data);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Created',
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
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
        try {
            $schedule = LiveClass::findOrFail($id);
            $packages = LiveClassPackage::all();
            $teachers = TeacherExamTypeDetail::where('exam_category_id',$schedule->package->exam_category_id)->with('teacher')->get();
            return view('admin.live-class.edit-live-class')->with([
                'packages' => $packages,
                'schedule' => $schedule,
                'teachers' => $teachers,
            ]);
        } catch (\Exception $ex) {

        }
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
        $requestData = $request->all();
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'title' => 'required',
            'package' => 'required',
            'teacher' => 'required',
            'date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
            'description' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,png,webp','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $starttime = DateTime::createFromFormat('g:ia', $request->start_time);
                if((date('Y-m-d') == $request->date) && (strtotime($request->start_time) < strtotime(date('H:i:s')))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["start_time"=>['Start time must be graeter then or equal to now']],
            ]); 
                }
                if((strtotime($request->end_time) < strtotime($request->start_time))){
                   return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["end_time"=>['End time Must be graeter then start time']],
            ]);  
                }
                $endtime = DateTime::createFromFormat('g:ia', $request->end_time);
                $teacher = LiveClass::where('teacher_id',$request->teacher)->where('id','!=',$id)->where('date',$request->date)->where('start_time', '<', $endtime)->where('end_time', '>', $starttime)->first();
                if($teacher){
                    return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>["teacher"=>['Teacher is already assigned in this time and date']],
            ]);
                }
                $package = LiveClass::findOrFail($id);
                $image = "";
                if($request->hasFile('image')) {
                    $image = $request->image->store('liveschedule');
                }else{
                    $image = $package->image;
                }
                $package1 = LiveClassPackage::findOrFail($request->package);
                $data=array(
                    'title' => $request->title,
                    'package_id' => $request->package,
                    'teacher_id' => $request->teacher,
                    'start_time' => DateTime::createFromFormat('g:ia', $request->start_time),
                    'end_time' => DateTime::createFromFormat('g:ia', $request->end_time),
                    'date' => $request->date,
                    'description' => $request->description,
                    'image' => $image,
                    'status' => $request->status,
                    'exam_type' => $package->exam_type,
                );
                $package->update($data);
                DB::commit();
                return response()->json([
                    'success' => true,
                    'msgText' => 'Updated',
                ]);
            } catch(\Exception $ex) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
            }
        } else {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $package = LiveClass::findOrFail($id);
        if (isset($package->image) && Storage::exists($package->image)) {
        Storage::delete($package->image);
    }
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->name
            ]);
    }
    public function fetchteacherbypackage($id)
    {
        try{
            $package = LiveClassPackage::findOrFail($id);
            $teachers = TeacherExamTypeDetail::where('exam_category_id',$package->exam_category_id)->with('teacher')->get();
            return response()->json([
                "success" => true,
                "html" =>view('admin.live-class.ajax.teacher-list')->with('teachers',$teachers)->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
     public function liveClassReviews(Request $request)
    {
        $live_class_reviews = LiveClassReview::with([
    'student',
    'teacher',
    'liveClass'
])
->latest()
->paginate(10);

        if($request->ajax()) {
            return view('admin.live-class.ajax.live-class-reviews')->with([
                'live_class_reviews' => $live_class_reviews,
            ]);
        } else {
            return view('admin.live-class.live-class-reviews')->with([
                'live_class_reviews' => $live_class_reviews,
            ]);
        }
    }
    
    public function approveReview($id)
{
    $review = LiveClassReview::findOrFail($id);

    $review->update([
        'is_approved' => 'yes'
    ]);

    return response()->json([
        'success' => true
    ]);
}

public function manageTeacherLiveClassPayment(Request $request)
{
    try {
        $now = Carbon::now();

        // ⚠️ FIX (avoid mutation)
        $weekStartDate = Carbon::now()->startOfWeek()->format('Y-m-d H:i');
        $weekEndDate   = Carbon::now()->endOfWeek()->format('Y-m-d H:i');

        $currentWeek = [
            'weekStartDate' => $weekStartDate,
            'weekEndDate'   => $weekEndDate
        ];

        // =========================
        // 🟢 ONGOING (THIS WEEK)
        // =========================
        $ongoing_teachers = Teacher::whereHas('student_teacher_live_class', function (Builder $query) use ($currentWeek) {
            $query->where('teacher_payment_status','pending')
                  ->whereBetween('date', [$currentWeek['weekStartDate'], $currentWeek['weekEndDate']])
                  ->where('call_status', 'completed');
        })->get();

        foreach ($ongoing_teachers as $ongoing_teacher) {

            $live_classes = LiveClassSchedule::latest()
                ->where('teacher_id', $ongoing_teacher->id)
                ->where('teacher_payment_status','pending')
                ->whereBetween('date', [$currentWeek['weekStartDate'], $currentWeek['weekEndDate']])
                ->where('call_status', 'completed')
                ->get();

            $ongoing_teacher->total_live_classes = $live_classes->count();

            $ongoing_teacher->payable_amount = $live_classes->sum('teacher_remuneration_amount_payable');

            $ongoing_teacher->weekStart = Carbon::now()->startOfWeek()->format('d M');
            $ongoing_teacher->weekEnd   = Carbon::now()->endOfWeek()->format('d M');

            $ongoing_teacher->latest_date = $live_classes->first()->date ?? '-';
        }

        // =========================
        // 🟡 PENDING (OLD)
        // =========================
        $pending_teachers = Teacher::whereHas('student_teacher_live_class', function (Builder $query) use ($weekStartDate) {
            $query->where('teacher_payment_status','pending')
                  ->where('date','<',$weekStartDate)
                  ->where('call_status','completed');
        })->get();

        foreach ($pending_teachers as $pending_teacher) {

            $live_classes = LiveClassSchedule::latest()
                ->where('teacher_id', $pending_teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('date','<',$weekStartDate)
                ->where('call_status','completed')
                ->get();

            $pending_teacher->total_live_classes = $live_classes->count();

            $pending_teacher->payable_amount = $live_classes->sum('teacher_remuneration_amount_payable');

            $pending_teacher->latest_date = $live_classes->first()->date ?? '-';

            $pending_teacher->payOut_from = isset($live_classes->last()->date)
                ? Carbon::parse($live_classes->last()->date)->format('d M Y')
                : '-';

            $pending_teacher->payOut_to = isset($live_classes->first()->date)
                ? Carbon::parse($live_classes->first()->date)->format('d M Y')
                : '-';
        }

        // =========================
        // 🔵 RELEASED
        // =========================
        $released_payments = TeacherLiveClassPayment::latest()->get();

        return view('admin.live-class.manage-teacher-liveclass-payment')->with([
            'ongoing_teachers' => $ongoing_teachers,
            'pending_teachers' => $pending_teachers,
            'released_payments' => $released_payments
        ]);

    } catch (\Exception $ex) {
        dd($ex->getMessage());
    }
}

public function fetchLiveClassPaymentList($teacher_id, $payment_type)
{
    try {
        $teacher = Teacher::findOrFail($teacher_id);

        $weekStartDate = Carbon::now()->startOfWeek()->format('Y-m-d H:i');
        $weekEndDate   = Carbon::now()->endOfWeek()->format('Y-m-d H:i');

        if($payment_type == 'ongoing') {

            $live_classes = LiveClassSchedule::latest()
                ->where('teacher_id', $teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->whereBetween('date', [$weekStartDate, $weekEndDate])
                ->get();

        } elseif($payment_type == 'pending') {

            $live_classes = LiveClassSchedule::latest()
                ->where('teacher_id', $teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->where('date','<',$weekStartDate)
                ->get();

        } else {

            $live_classes = LiveClassSchedule::latest()
                ->where('teacher_id', $teacher->id)
                ->where('teacher_payment_status','released')
                ->get();
        }

        return response()->json([
            "success" => true,
            "html" => view('admin.live-class.ajax.teacher-liveclass-list')->with([
                'teacher' => $teacher,
                'live_classes' => $live_classes,
            ])->render(),
        ]);

    } catch(\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' =>$ex->getMessage(),
        ]);
    }
}

public function fetchReleasedLiveClassPaymentList($id)
{
    try {
        $payment = TeacherLiveClassPayment::findOrFail($id);

        // ✅ CSV → array
        $ids = explode(',', $payment->live_class_ids);

        // ✅ Fetch live classes
        $live_classes = LiveClassSchedule::whereIn('id', $ids)->get();

        return response()->json([
            "success" => true,
            "html" => view('admin.live-class.ajax.teacher-liveclass-list')->with([
                'live_classes' => $live_classes,
                'teacher' => $payment->teacher
            ])->render(),
        ]);

    } catch(\Exception $ex) {
        return response()->json([
            "success" => false,
            'msgText' => $ex->getMessage(),
        ]);
    }
}

public function fetchReleasePaymentLiveClass($teacher_id, $payment_type)
{
    try {
        $teacher = Teacher::findOrFail($teacher_id);

        $weekStartDate = Carbon::now()->startOfWeek()->format('Y-m-d H:i');
        $weekEndDate   = Carbon::now()->endOfWeek()->format('Y-m-d H:i');

        if($payment_type == 'ongoing') {

            $live_classes = LiveClassSchedule::latest()
                ->where('teacher_id', $teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->whereBetween('date', [$weekStartDate,$weekEndDate])
                ->get();

        } elseif($payment_type == 'pending') {

            $live_classes = LiveClassSchedule::latest()
                ->where('teacher_id', $teacher->id)
                ->where('teacher_payment_status','pending')
                ->where('call_status','completed')
                ->where('date','<',$weekStartDate)
                ->get();
        }
      

        return response()->json([
            "success" => true,
            "html" => view('admin.live-class.ajax.release-payment')->with([
                'teacher' => $teacher,
                'payment_type' => $payment_type,
                'live_classes' => $live_classes,
                'live_class_ids' => implode(',', $live_classes->pluck('id')->toArray())
            ])->render(),
        ]);

    } catch(\Exception $ex){
        return response()->json([
            "success" => false,
            'msgText' =>$ex->getMessage(),
        ]);
    }
}

public function submitReleasePaymentLiveClass(Request $request, $teacher_id, $payment_type)
{
    $validator = Validator::make($request->all(), [
        'payment_mode' => 'required',
    ]);

    if ($validator->passes()) {

        DB::beginTransaction();

        try {

            $teacher = Teacher::findOrFail($teacher_id);

            $weekStartDate = Carbon::now()->startOfWeek()->format('Y-m-d H:i');
            $weekEndDate   = Carbon::now()->endOfWeek()->format('Y-m-d H:i');

            $live_class_ids = $request->live_class_ids;

            // 🔥 generate unique txn
            do {
                $transaction_number = 'TRN-'.random_int(100000, 999999);
            } while (TeacherLiveClassPayment::where('transaction_number',$transaction_number)->exists());

            if($payment_type == 'ongoing') {

                $live_classes = LiveClassSchedule::whereIn('id', explode(',', $live_class_ids))
                    ->where('teacher_id',$teacher->id)
                    ->where('teacher_payment_status','pending')
                    ->whereBetween('date', [$weekStartDate,$weekEndDate])
                    ->get();

                $payment_for_week_start = optional($live_classes->last())->date 
                    ? Carbon::parse($live_classes->last()->date)->format('d M Y') : '-';

                $payment_for_week_end = optional($live_classes->first())->date 
                    ? Carbon::parse($live_classes->first()->date)->format('d M Y') : '-';

                // ✅ update status
                LiveClassSchedule::whereIn('id', explode(',', $live_class_ids))
                    ->update([
                        'teacher_payment_status' => 'released',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);

            } else {

                $live_classes = LiveClassSchedule::whereIn('id', explode(',', $live_class_ids))
                    ->where('teacher_id',$teacher->id)
                    ->where('teacher_payment_status','pending')
                    ->where('date','<',$weekStartDate)
                    ->get();

                $payment_for_week_start = optional($live_classes->last())->date 
                    ? Carbon::parse($live_classes->last()->date)->format('d M Y') : '-';

                $payment_for_week_end = optional($live_classes->first())->date 
                    ? Carbon::parse($live_classes->first()->date)->format('d M Y') : '-';

                LiveClassSchedule::whereIn('id', explode(',', $live_class_ids))
                    ->update([
                        'teacher_payment_status' => 'released',
                        'payment_mode' => $request->payment_mode,
                        'payment_release_date' => now()
                    ]);
            }

            // ✅ create payment record
            TeacherLiveClassPayment::create([
                'teacher_id' => $teacher->id,
                'total_billed_live_classes' => $live_classes->count(),
                'total_billed_amount' => $live_classes->sum('teacher_remuneration_amount_payable'),
                'live_class_ids' => $live_class_ids,
                'payment_mode' => $request->payment_mode,
                'transaction_number' => $transaction_number,
                'payment_release_date' => now(),
                'payment_for_week_start' => $payment_for_week_start,
                'payment_for_week_end' => $payment_for_week_end,
                'teacher_payment_status' => 'released',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
            ]);

        } catch(\Exception $ex) {

            DB::rollback();

            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }

    } else {

        return response()->json([
            'success'=>false,
            'code' => 422,
            'errors'=>$validator->errors(),
        ]);
    }
}

}
