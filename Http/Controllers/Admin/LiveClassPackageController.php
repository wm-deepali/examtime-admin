<?php

namespace App\Http\Controllers\Admin;

use App\Board;
use App\Course;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use Intervention\Image\Facades\Image;
use App\LiveClassPackage;
use App\University;
use App\CompetitiveCommission;
use App\CompetitiveTopic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Storage;
class LiveClassPackageController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $packages = LiveClassPackage::latest()->paginate(10);
        if($request->ajax()) {
            return view('admin.live-class.ajax.manage-live-class-packages')->with([
                'packages' => $packages,
            ]);
        } else {
            return view('admin.live-class.manage-live-class-packages')->with([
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
        $competitive_commissions = CompetitiveCommission::all();
        $boards = Board::all();
        return view('admin.live-class.create-live-class-package')->with([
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
            // 'exam_subcategory' => 'required_if:exam_type,category_wise',
            // 'competitive_topic' => 'nullable|required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            'duration' => 'required|gt:0',
            'cost' => 'required|gt:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gt:0',
            'no_of_classes' => 'required|gt:0',
            // 'gst_enabled' => 'required',
          //  'total_hour' => 'required|gt:0',
            // 'include_option' => 'required',
            'description' => 'required',
            'image' => ['required','image','mimes:jpg,png,jpeg,png,webp'],
            'status' => 'required',
            'what_you_will_learn' => 'nullable',
            'demo_class_limit' => 'nullable|integer|min:0',
            'display_student_count' => 'nullable|integer|min:0',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                while(true) {
                    $package_code='PCK-'.random_int(1000000, 9999999);
                    if (!LiveClassPackage::where('package_code',$package_code)->exists()) {
                        break;
                    }
                }
                $image = "";
                if($request->hasFile('image')) {
                    $image = $this->convertToWebp($request->image); // $request->image->store('livepackage');
                }
                $data = $request->all();
                $data['short_term'] = $request->short_term == "yes" ? "yes" : "no";
                $data['show_on_home_page'] = $request->show_on_home_page == "yes" ? "yes" : "no";
                $data['package_code'] = $package_code;
                $data['image'] = $image;
                $data['competitive_commission_id'] = $request->competitive_commission;
                $data['gst_enabled'] = 'yes';
                $data['exam_category_id'] = $request->exam_category;
                $data['exam_subcategory_id'] = $request->exam_subcategory;
                $data['demo_class_limit'] = $request->demo_class_limit ?? 0;
                $data['display_student_count'] = $request->display_student_count ?? 0;
                $classtype="";
                if($request->subject){
                    $classtype="subjectwise";
                }else if($request->exam_subcategory){
                     $classtype="subcategorywise";
                }else if($request->exam_category){
                     $classtype="categorywise";
                }else if($request->competitive_commission){
                     $classtype="comissionwise";
                }
                $data['class_type'] = $classtype;
                $features = [];
                foreach($request->subject_name as $key=>$subjectname){
                   $features[] = [
                        'number_of_lectures' => $request->number_of_lectures[$key] ?? "",
                        'subject_name' => $subjectname,
                    ];
                    
                    
                }
                $data['subject_details'] = $features;
                // $data=array(
                //     'package_code' => $package_code,
                //     'language' => $request->language,
                //     'exam_type' => $request->exam_type,
                //     'competitive_commission_id' => $request->competitive_commission,
                //     'exam_category_id' => $request->exam_category,
                //     'exam_subcategory_id' => $request->exam_subcategory,
                //     // 'competitive_topic_ids' => $request->competitive_topic,
                //     'board_id' => $request->board,
                //     'grade_id' => $request->grade,
                //     'university_id' => $request->university,
                //     'course_id' => $request->course,
                //     'semester_id' => $request->semester,
                //     'name' => $request->name,
                //     'duration' => $request->duration,
                //     'cost' => $request->cost,
                //     'discount' => $request->discount,
                //     'cost_after_discount' => $request->cost_after_discount,
                //     'gst_enabled' => $request->gst_enabled,
                //     'total_hour' => $request->total_hour,
                //     'no_of_classes' => $request->no_of_classes,
                //     'description' => $request->description,
                //     'image' => $image,
                    
                //     'status' => $request->status,
                // );
                LiveClassPackage::create($data);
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
            $package = LiveClassPackage::findOrFail($id);
            $universities = University::all();
            
            $boards = Board::all();
            $board_grades = Board::find($package->board_id);
            $courses = Course::where('university_id',$package->university_id)->get();
            $course_semesters = Course::find($package->course_id);
            $competitive_commissions = CompetitiveCommission::all();
            $competitive_topics = CompetitiveTopic::where('exam_category_id',$package->exam_category_id)->get();
            $exam_categories = ExamCategory::where('competitive_commission_id',$package->competitive_commission_id)->whereNull('parent_id')->get();
            $exam_subcategories = ExamCategory::where('parent_id',$package->exam_category_id)->get();
            $subjects = CompetitiveTopic::where('exam_category_id',$package->exam_subcategory_id)->whereNull('parent_id')->where('status','active')->where('disabled','no')->get();
            return view('admin.live-class.edit-live-class-package')->with([
                'universities' => $universities,
                'exam_categories' => $exam_categories,
                'boards' => $boards,
                'board_grades' => $board_grades,
                'courses' => $courses,
                'course_semesters' => $course_semesters,
                'package' => $package,
                'competitive_commissions' => $competitive_commissions,
                'competitive_topics' => $competitive_topics,
                'exam_subcategories' => $exam_subcategories,
                'subjects' => $subjects,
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
            'language' => 'required',
            'exam_type' => 'required',
            'competitive_commission' => 'nullable|required_if:exam_type,category_wise',
            // 'exam_category' => 'required_if:exam_type,category_wise',
            //  'exam_subcategory' => 'required_if:exam_type,category_wise',
            // // 'competitive_topic' => 'nullable|required_if:exam_type,category_wise',
            'board' => 'required_if:exam_type,board_wise',
            'grade' => 'required_if:exam_type,board_wise',
            'university' => 'required_if:exam_type,course_wise',
            'course' => 'required_if:exam_type,course_wise',
            'semester' => 'required_if:exam_type,course_wise',
            'name' => 'required|max:255',
            'duration' => 'required|gt:0',
            'cost' => 'required|gt:0',
            'discount' => 'required|gte:0',
            'cost_after_discount' => 'required|gt:0',
            // 'gst_enabled' => 'required',
          //  'total_hour' => 'required|gt:0',
            'no_of_classes' => 'required|gt:0',
            // 'include_option' => 'required',
            'description' => 'required',
            'status' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,png,webp'],
            'what_you_will_learn' => 'nullable',
            'demo_class_limit' => 'nullable|integer|min:0',
            'display_student_count' => 'nullable|integer|min:0', 
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $package = LiveClassPackage::findOrFail($id);
                $image = "";
                if($request->hasFile('image')) {
                    $image = $this->convertToWebp($request->image); //$request->image->store('livepackage');
                }else{
                    $image = $package->image;
                }
                
                $data = $request->all();
                $data['image'] = $image;
                $data['competitive_commission_id'] = $request->competitive_commission;
                $data['short_term'] = $request->short_term == "yes" ? "yes" : "no";
                $data['show_on_home_page'] = $request->show_on_home_page == "yes" ? "yes" : "no";
                $data['gst_enabled'] = 'yes';
                $data['exam_category_id'] = $request->exam_category;
                $data['exam_subcategory_id'] = $request->exam_subcategory;
                $data['demo_class_limit'] = $request->demo_class_limit ?? 0;
                $data['display_student_count'] = $request->display_student_count ?? 0;
                $classtype="";
                if($request->subject){
                    $classtype="subjectwise";
                }else if($request->exam_subcategory){
                     $classtype="subcategorywise";
                }else if($request->exam_category){
                     $classtype="categorywise";
                }else if($request->competitive_commission){
                     $classtype="comissionwise";
                }
                $data['class_type'] = $classtype;
                $features = [];
                foreach($request->subject_name as $key=>$subjectname){
                   $features[] = [
                        'number_of_lectures' => $request->number_of_lectures[$key] ?? "",
                        'subject_name' => $subjectname,
                    ];
                    
                    
                }
                $data['subject_details'] = $features;
                // $data=array(
                //     'language' => $request->language,
                //     'exam_type' => $request->exam_type,
                //     'competitive_commission_id' => $request->competitive_commission,
                //     'exam_category_id' => $request->exam_category,
                //     'exam_subcategory_id' => $request->exam_subcategory,
                //     // 'competitive_topic_ids' => $request->competitive_topic,
                //     'board_id' => $request->board,
                //     'grade_id' => $request->grade,
                //     'university_id' => $request->university,
                //     'course_id' => $request->course,
                //     'semester_id' => $request->semester,
                //     'name' => $request->name,
                //     'duration' => $request->duration,
                //     'cost' => $request->cost,
                //     'discount' => $request->discount,
                //     'cost_after_discount' => $request->cost_after_discount,
                //     'no_of_classes' => $request->no_of_classes,
                //     // 'gst_enabled' => $request->gst_enabled,
                //     'total_hour' => $request->total_hour,
                    
                //     'description' => $request->description,
                    
                //     'status' => $request->status,
                //     'image' => $image,
                // );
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
        $package = LiveClassPackage::findOrFail($id);
        if (isset($package->image) && Storage::exists($package->image)) {
        Storage::delete($package->image);
    }
        $package->delete();
        return response()->json([
                'success' => true,
                'name' => $package->name
            ]);
    }
    
    
    public function convertToWebp($file)
    {
        $directory = 'livepackage';
        $quality = 70;
        // Create filename
        $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '.webp';

        // Convert & compress
        $webpImage = Image::make($file)->encode('webp', $quality);

        // Save the file
        Storage::disk('public')->put("$directory/$filename", $webpImage);

        // Return the stored path
        return "$directory/$filename";
    }
}
