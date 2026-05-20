<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\InterviewPackage;
use App\University;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\InterviewReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Storage;
class InterviewPackageController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $packages = InterviewPackage::with('exam_category')->latest()->paginate(10);
      
        if($request->ajax()) {
            return view('admin.interview.ajax.manage-interview-packages')->with([
                'packages' => $packages,
            ]);
        } else {
            return view('admin.interview.manage-interview-packages')->with([
                'packages' => $packages,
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
        $universities = University::all();
        $exam_categories = ExamCategory::whereNull('parent_id')->get();
        $competitive_commissions = CompetitiveCommission::where('interview','yes')->get();
        $boards = Board::all();
        return view('admin.interview.create-interview-package')->with([
            'universities' => $universities,
            'exam_categories' => $exam_categories,
            'boards' => $boards,
            'competitive_commissions' => $competitive_commissions,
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
            'language' => 'required',
            'exam_type' => 'required',
            'competitive_commission' => 'nullable|required_if:exam_type,category_wise',
            // 'exam_category' => 'required_if:exam_type,category_wise',
            // 'competitive_topic' => 'nullable|required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            // 'duration' => 'required|gt:0',
            'cost' => 'required|gt:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gt:0',
            'no_of_interview' => 'required|gt:0',
            // 'gst_enabled' => 'required',
            // 'total_hour' => 'required|gt:0',
            // 'include_option' => 'required',
            'description' => 'required',
            'image' => ['required','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'status' => 'required',
            'what_you_will_learn' => 'nullable',
            'inclusions' => 'nullable',
'highlights' => 'nullable',
'feature_title' => 'nullable|array',
'feature_icon.*' => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:128',
'display_student_count' => 'nullable|integer|min:0',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                while(true) {
                    $package_code='PCK-'.random_int(1000000, 9999999);
                    if (!InterviewPackage::where('package_code',$package_code)->exists()) {
                        break;
                    }
                }
                $image = "";
                if($request->hasFile('image')) {
                    $image = $request->image->store('package');
                }
                $features = [];

if($request->has('feature_title')){
    foreach($request->feature_title as $key => $title){

        $iconPath = null;

        if($request->hasFile('feature_icon') && isset($request->file('feature_icon')[$key])){
            $icon = $request->file('feature_icon')[$key];
            $iconPath = $icon->store('features', 'public');
        }

        $features[] = [
            'title' => $title,
            'icon' => $iconPath
        ];
    }
}
                $data=array(
                    'package_code' => $package_code,
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'competitive_commission_id' => $request->competitive_commission,
                    // 'exam_category_id' => $request->exam_category,
                    // 'competitive_topic_ids' => $request->competitive_topic,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    // 'duration' => $request->duration,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'gst_enabled' => $request->gst_enabled,
                    // 'total_hour' => $request->total_hour,
                    'no_of_interview' => $request->no_of_interview,
                    'description' => $request->description,
                    'image' => $image,
                    
                    'status' => $request->status,
                    'what_you_will_learn' => $request->what_you_will_learn ?? '',
                    'inclusions' => $request->inclusions,
'highlights' => $request->highlights,
'features' => !empty($features) ? $features : null,
'display_student_count' => $request->display_student_count,
                );
                InterviewPackage::create($data);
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
            $package = InterviewPackage::findOrFail($id);
            $universities = University::all();
            
            $boards = Board::all();
            $board_grades = Board::find($package->board_id);
            $courses = Course::where('university_id',$package->university_id)->get();
            $course_semesters = Course::find($package->course_id);
            $competitive_commissions = CompetitiveCommission::all();
            $competitive_topics = CompetitiveTopic::where('exam_category_id',$package->exam_category_id)->get();
            $exam_categories = ExamCategory::where('competitive_commission_id',$package->competitive_commission_id)->get();
            return view('admin.interview.edit-interview-package')->with([
                'universities' => $universities,
                'exam_categories' => $exam_categories,
                'boards' => $boards,
                'board_grades' => $board_grades,
                'courses' => $courses,
                'course_semesters' => $course_semesters,
                'package' => $package,
                'competitive_commissions' => $competitive_commissions,
                'competitive_topics' => $competitive_topics,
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
        // dd($requestData);
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'language' => 'required',
            'exam_type' => 'required',
            'competitive_commission' => 'nullable|required_if:exam_type,category_wise',
            // 'exam_category' => 'required_if:exam_type,category_wise',
            // 'competitive_topic' => 'nullable|required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            // 'duration' => 'required|gt:0',
            'cost' => 'required|gt:0',
            // 'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gt:0',
            // 'gst_enabled' => 'required',
            // 'total_hour' => 'required|gt:0',
            'no_of_interview' => 'required|gt:0',
            // 'include_option' => 'required',
            'description' => 'required',
            'status' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=600,max_height=600'],
            'what_you_will_learn' => 'nullable',
            'inclusions' => 'nullable',
'highlights' => 'nullable',
'feature_title' => 'nullable|array',
'feature_icon.*' => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:128',
'display_student_count' => 'nullable|integer|min:0',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $package = InterviewPackage::findOrFail($id);
                $image = "";
                if($request->hasFile('image')) {
                    $image = $request->image->store('package');
                }else{
                    $image = $package->image;
                }

$features = [];

$titles = $request->feature_title ?? [];
$icons = $request->file('feature_icon', []);
$oldIcons = $request->feature_old_icon ?? [];

foreach ($titles as $key => $title) {

    if (empty($title)) continue;

    // ✅ if new file uploaded
    if (isset($icons[$key]) && $icons[$key]) {

        // 🔥 delete old image if exists
        if (!empty($oldIcons[$key])) {
            Storage::disk('public')->delete($oldIcons[$key]);
        }

        $iconPath = $icons[$key]->store('features', 'public');
    } 
    // keep old
    else {
        $iconPath = $oldIcons[$key] ?? null;
    }

    $features[] = [
        'title' => $title,
        'icon' => $iconPath
    ];
}
                $data=array(
                    'language' => $request->language,
                    'exam_type' => $request->exam_type,
                    'competitive_commission_id' => $request->competitive_commission,
                    // 'exam_category_id' => $request->exam_category,
                    // 'competitive_topic_ids' => $request->competitive_topic,
                    'board_id' => $request->board,
                    'grade_id' => $request->grade,
                    'university_id' => $request->university,
                    'course_id' => $request->course,
                    'semester_id' => $request->semester,
                    'name' => $request->name,
                    // 'duration' => $request->duration,
                    'cost' => $request->cost,
                    'discount' => $request->discount,
                    'cost_after_discount' => $request->cost_after_discount,
                    'no_of_interview' => $request->no_of_interview,
                    // 'gst_enabled' => $request->gst_enabled,
                    // 'total_hour' => $request->total_hour,
                    
                    'description' => $request->description,
                    
                    'status' => $request->status,
                    'image' => $image,
                    'what_you_will_learn' => $request->what_you_will_learn ?? '',
                    'inclusions' => $request->inclusions,
'highlights' => $request->highlights,
'features' => !empty($features) ? $features : $package->features,
'display_student_count' => $request->display_student_count,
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
        $package = InterviewPackage::findOrFail($id);
        if (isset($package->image) && Storage::exists($package->image)) {
        Storage::delete($package->image);
    }
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->name
            ]);
    }
    
      public function interviewReviews(Request $request)
    {
        $interview_reviews = InterviewReview::with([
    'student',
    'teacher',
    'interview'
])
->latest()
->paginate(10);

        if($request->ajax()) {
            return view('admin.interview.ajax.interview-reviews')->with([
                'interview_reviews' => $interview_reviews,
            ]);
        } else {
            return view('admin.interview.interview-reviews')->with([
                'interview_reviews' => $interview_reviews,
            ]);
        }
    }
    
    public function approveReview($id)
{
    $review = InterviewReview::findOrFail($id);

    $review->update([
        'is_approved' => 'yes'
    ]);

    return response()->json([
        'success' => true
    ]);
}
}
