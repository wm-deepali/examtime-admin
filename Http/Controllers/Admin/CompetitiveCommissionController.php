<?php

namespace App\Http\Controllers\Admin;

use App\CompetitiveCommission;
use App\CompetitiveTopic;
use App\ExamCategory;
use App\Http\Controllers\Controller;
use App\PreviousYearTestSeries;
use App\Question;
use App\Test;
use App\TestDetail;
use App\TestInstruction;
use App\TestLevel;
use App\TestPackageDetail;
use App\TestSeries;
use App\TestSeriesCategory;
use App\CompetitiveCommissionTab;
use App\TestSeriesDetail;
use App\TrainingResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompetitiveCommissionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
       $competitive_commissions = CompetitiveCommission::orderBy('order', 'asc')
           ->orderBy('id', 'desc')
            ->paginate(10);
        if($request->ajax()) {
            return view('admin.competitive-commission.ajax.manage-competitive-commissions')->with([
                'competitive_commissions' => $competitive_commissions,
            ]);
        } else {
            return view('admin.competitive-commission.manage-competitive-commissions')->with([
                'competitive_commissions' => $competitive_commissions,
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
        try{
          return  view('admin.competitive-commission.ajax.add-competitive-commission');
            // return response()->json([
            //     "success" => true,
            //     "html" => view('admin.competitive-commission.ajax.add-competitive-commission')->render(),
            // ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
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
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);;
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'slug' => 'required|max:255|unique:competitive_commissions',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'short_description' => 'required',
            'meta_title' => 'required|max:255',
            'meta_keyword' => 'required|max:255',
            'meta_description' => 'required|max:255',
            'status' => 'required',
            'order' => 'nullable|integer|min:0',
            //  'min_students' => 'nullable|integer|min:0',
            'interview_max_marks' => 'required_if:interview,yes|nullable|numeric|min:0',
           'interview_min_marks' => 'required_if:interview,yes|nullable|numeric|min:0|lte:interview_max_marks',
        ]);
        if($validator->passes()) {
            DB::beginTransaction();
            try {
                $data = $request->all();
                $button_pdf = "";
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('images/competitive-commissions');
                    
                }
                if($request->hasFile('features3_image')) {
                    $data['features3_image'] = $request->features3_image->store('images/competitive-commissions');
                    
                }
                if($request->hasFile('button_pdf')){
                    $data['button_pdf']=$request->button_pdf->store('competitive-commissions');
                    
                }
                if($request->hasFile('features1_button_pdf')){
                    $data['features1_button_pdf']=$request->features1_button_pdf->store('competitive-commissions');
                    
                }
                if($request->hasFile('features3_button_pdf')){
                    $data['features3_button_pdf']=$request->features3_button_pdf->store('competitive-commissions');
                    
                }
                $data['show_as_premium']=isset($request->show_as_premium) ? $request->show_as_premium : "no";
                $data['order'] = $request->order ?? 0;
                $data['interview'] = $request->interview == 'yes' ? 'yes' : 'no';

$data['interview_max_marks'] = $request->interview == 'yes'
    ? $request->interview_max_marks
    : null;

$data['interview_min_marks'] = $request->interview == 'yes'
    ? $request->interview_min_marks
    : null;
    
               $com =  CompetitiveCommission::create($data);
                // foreach($request->tab_name as $key=>$tab){
                //   $doc = [
                //         'competitive_comission_id' => $com->id,
                //         'tab_name' => $request->tab_name[$key],
                //         'content' => $request->tab_content[$key],
                //     ];
                   
                //     CompetitiveCommissionTab::create($doc);
                // }
                DB::commit();
                return response()->json([
                    'success' => true,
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
            $competitive_commission = CompetitiveCommission::findOrFail($id);
          return  view('admin.competitive-commission.ajax.edit-competitive-commission')->with([
                    'competitive_commission' => $competitive_commission,
                ]);
            // return response()->json([
            //     "success" => true,
            //     "html" => view('admin.competitive-commission.ajax.edit-competitive-commission')->with([
            //         'competitive_commission' => $competitive_commission,
            //     ])->render(),
            // ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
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
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'name' => 'required|max:255',
            'slug'=>['required',Rule::unique('competitive_commissions')->ignore($id),'max:255'],
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'short_description' => 'required',
            'meta_title' => 'required|max:255',
            'meta_keyword' => 'required|max:255',
            'meta_description' => 'required|max:255',
            'status' => 'required',
            'order' => 'nullable|integer|min:0',
            // 'min_students' => 'nullable|integer|min:0',
            'interview_max_marks' => 'required_if:interview,yes|nullable|numeric|min:0',
            'interview_min_marks' => 'required_if:interview,yes|nullable|numeric|min:0|lte:interview_max_marks',
        ]);
        if($validator->passes()) {
            try {
                $competitive_commission = CompetitiveCommission::findOrFail($id);
                // $data = array(
                //     'name' => $request->name,
                //     'title' => $request->title,
                //     'slug' => $request->slug,
                //     'short_description' => $request->short_description,
                //     'meta_title' => $request->meta_title,
                //     'meta_keyword' => $request->meta_keyword,
                //     'meta_description' => $request->meta_description,
                //     'status' => $request->status,
                //     'interview' => $request->interview,
                //     'overview' => $request->overview,
                //     'detail' => $request->detail,
                //     'eligibility' => $request->eligibility,
                //     'button_txt' => $request->button_txt,
                //     'features_title1' => $request->features_title1,
                //     'features_title2' => $request->features_title2,
                //     // 'button_pdf' => $button_pdf,
                // );
                $data = $request->all();
                if($request->hasFile('image')) {
                    $data['image'] = $request->image->store('images/competitive-commissions');
                    if(isset($competitive_commission->image) && Storage::exists($competitive_commission->image)) {
                        Storage::delete($competitive_commission->image);
                    }
                }
                if($request->hasFile('features3_image')) {
                    $data['features3_image'] = $request->features3_image->store('images/competitive-commissions');
                    if(isset($competitive_commission->features3_image) && Storage::exists($competitive_commission->features3_image)) {
                        Storage::delete($competitive_commission->features3_image);
                    }
                }
                if($request->hasFile('button_pdf')){
                    $data['button_pdf']=$request->button_pdf->store('competitive-commissions');
                    if (isset($competitive_commission->button_pdf) && Storage::Exists($competitive_commission->button_pdf)) {
                        Storage::delete($competitive_commission->button_pdf);
                    }
                }
                if($request->hasFile('features1_button_pdf')){
                    $data['features1_button_pdf']=$request->features1_button_pdf->store('competitive-commissions');
                    if (isset($competitive_commission->features1_button_pdf) && Storage::Exists($competitive_commission->features1_button_pdf)) {
                        Storage::delete($competitive_commission->features1_button_pdf);
                    }
                }
                if($request->hasFile('features3_button_pdf')){
                    $data['features3_button_pdf']=$request->features3_button_pdf->store('competitive-commissions');
                    if (isset($competitive_commission->features3_button_pdf) && Storage::Exists($competitive_commission->features3_button_pdf)) {
                        Storage::delete($competitive_commission->features3_button_pdf);
                    }
                }
                $data['interview'] = $request->interview == 'yes' ? 'yes' : 'no';

$data['interview_max_marks'] = $request->interview == 'yes'
    ? $request->interview_max_marks
    : null;

$data['interview_min_marks'] = $request->interview == 'yes'
    ? $request->interview_min_marks
    : null;
                $data['show_as_premium']=isset($request->show_as_premium) ? $request->show_as_premium : "no";
                $data['order'] = $request->order ?? 0;
                $competitive_commission->update($data);
                // CompetitiveCommissionTab::where('competitive_comission_id',$competitive_commission->id)->whereNotIn('id',$request->tab_id)->delete();
                // foreach($request->tab_name as $key=>$tab){
                //   $doc = [
                //         'competitive_comission_id' => $competitive_commission->id,
                //         'tab_name' => $request->tab_name[$key],
                //         'content' => $request->tab_content[$key],
                //     ];
                   
                //     CompetitiveCommissionTab::updateOrCreate(['id'=>$request->tab_id[$key]],$doc);
                // }
                return response()->json([
                    'success' => true,
                ]);
            } catch(\Exception $ex) {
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
        DB::beginTransaction();
        try {
            $competitive_commission = CompetitiveCommission::findOrFail($id);
            ExamCategory::where('competitive_commission_id',$competitive_commission->id)->delete();
            CompetitiveTopic::where('competitive_commission_id',$competitive_commission->id)->delete();
            TestSeriesCategory::where('competitive_commission_id',$competitive_commission->id)->delete();
            Question::where('competitive_commission_id',$competitive_commission->id)->delete();
            TestInstruction::where('competitive_commission_id',$competitive_commission->id)->delete();
            Test::where('competitive_commission_id',$competitive_commission->id)->delete();
            TestSeries::where('competitive_commission_id',$competitive_commission->id)->delete();
            PreviousYearTestSeries::where('competitive_commission_id',$competitive_commission->id)->delete();
            // TrainingResource::where('competitive_commission_id',$competitive_commission->id)->delete();
            // ExamCategory::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            // CompetitiveTopic::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            // TestSeriesCategory::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            
            // Question::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            // TestInstruction::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            // Test::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            // TestSeries::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            // PreviousYearTestSeries::where('competitive_commission_id',$competitive_commission->id)->update([
            //     'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            // TrainingResource::where('competitive_commission_id',$competitive_commission->id)->update([
            //     // 'competitive_commission_id' => Null,
            //     'disabled' => 'yes',
            //     'status' => 'block',
            // ]);
            if(isset($competitive_commission->image) && Storage::exists($competitive_commission->image)) {
                Storage::delete($competitive_commission->image);
            }
            $competitive_commission->delete();
            DB::commit();
            return response()->json([
                'success' => true,
                'name' => $competitive_commission->name,
            ]);
        } catch(\Exception $ex) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}