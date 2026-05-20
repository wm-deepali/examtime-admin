<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\HomePageBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\CompetitiveCommission; 
use App\PromotionalBanner; 
use App\LandingPageWidget; 
class ManageWidgetController extends Controller 
{
    public function index()
    {
       
        $widgets = LandingPageWidget::all();
        return view('admin.homepage.manage-landing-page-widget')->with([
            'widgets' => $widgets,
        ]); 
    }
    public function getbanneropage()
    {
       
        $banner = HomePageBanner::first();
        return view('admin.homepage.manage-homepage-banner')->with([
            'banner' => $banner,
        ]); 
    }
    public function storebannerpage(Request $request){
        // $request->validate([
        //     'title' => 'required',
        //     'video_code' => 'nullable',
        //     'content' => 'required',
        //     'image' => ['nullable','image','mimes:jpg,png,jpeg','max:300','dimensions:max_width=800,max_height=600'],
        // ]);
        try {
            $data =$request->all();
             $introduction = HomePageBanner::first();
            if($request->hasFile('image')) {
                $stored_image = $request->image->store('banner');
                    $data['image'] = $stored_image;
                if(isset($introduction)) {
                    if(isset($introduction->image) && Storage::Exists($introduction->image)) {
                        Storage::delete($introduction->image);
                    }
                }
            }else{
                 $data['image'] = $introduction->image;
            }
            HomePageBanner::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.homepage.manage-banner-page'))->with('success','Successfull');
        } catch(\Exception $ex) {
            dd($ex->getMessage());
            return redirect(route('admin.homepage.manage-banner-page'))->with('error',$ex->getMessage());
        }
    }

    public function create()
    {
        try{
             $competitive_commissions = CompetitiveCommission::all();
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.add-demo-class',compact('competitive_commissions'))->render(),
            ]);
        }catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function store(Request $request)
    {
        // $validator = Validator::make($request->all(), [
        //     'title' => 'required',
        //     'video' => 'required',
        //     'competitive_comission' => 'required',
        //     'exam_category' => 'required',
        //     'image' => ['nullable','image','mimes:jpg,png,jpeg,gif'],
        //     'duration' => 'required',
        // ]);
        // if($validator->fails()){
        //     return response()->json([
        //         'success'=>false,
        //         'code' => 422,
        //         'errors'=>$validator->errors(),
        //     ]);
        // }
        try {
            
LandingPageWidget::whereNotIn('id', $request->id)->delete();
foreach ($request->heading as $key => $widget) {
    $data = [
        'id' => $request->id[$key],
        'heading' => $request->heading[$key],
        'content' => $request->content[$key],
    ];
    $existingWidget = LandingPageWidget::where('id', $request->id[$key])->first();
    
    if ($existingWidget) {
     
        $data['image'] = $existingWidget->image;
    }

   
   if ($request->hasFile('image')) {
         $files = $request->file('image');
         if (isset($files[$key]) && $files[$key]->isValid()) {
              $file = $request->file('image')[$key]; 
    $path = $file->store('widget'); 
    $data['image'] = $path;
         }
   
}
    LandingPageWidget::updateOrCreate(['id' => $request->id[$key]], $data);
}

            return response()->json([
                    'success' => true,
                    'msgText' => 'Added Successfully',
                ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage()."-".$ex->getLine(),
                ]);
        }
    }

    public function edit($id)
    {
        try{
            $democlass=DemoClass::findOrFail($id);
            $competitive_commissions = CompetitiveCommission::all();
            $exam_categorys = ExamCategory::where('competitive_commission_id',$democlass->competitive_comission_id)->get();
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.edit-demo-class')->with([
                    'democlass' => $democlass,
                    'competitive_commissions' => $competitive_commissions,
                    'exam_categorys' => $exam_categorys,
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'video' => 'required',
            'competitive_comission' => 'required',
            'exam_category' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif'],
            'duration' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $democlass = DemoClass::findOrFail($id);
            $data=array(
                'title' => $request->title,
                'youtube_url' => $request->video,
                'duration' => $request->duration,
                'exam_category_id' => $request->exam_category,
                'competitive_comission_id' => $request->competitive_comission,
            );
            if($request->hasFile('image')){
                $data['image']=$request->image->store('democlass');
                if(isset($democlass->image) && Storage::Exists($democlass->image)) {
                    Storage::delete($democlass->image);
                }
            }
            
            $democlass->update($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Demo Class Updated',
                ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }

    public function destroy($id)
    {
        try {
            $democlass = DemoClass::findOrFail($id);
            if(isset($democlass->image) && Storage::Exists($democlass->image)) {
                Storage::delete($democlass->image);
            }
            $democlass->delete();
            return redirect(route('admin.homepage.manage-demo-class.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-demo-class.index'))->with('error',$ex->getMessage());
        }
    }
    
    public function getpromotionalbannero()
    {
       
        $banner = PromotionalBanner::first();
        return view('admin.homepage.manage-promotional-banner')->with([
            'banner' => $banner,
        ]); 
    }
    public function storepromotionalbanner(Request $request){
        try {
            $data =$request->all();
             $introduction = PromotionalBanner::first();
            if($request->hasFile('image')) {
                $stored_image = $request->image->store('banner');
                    $data['image'] = $stored_image;
                if(isset($introduction)) {
                    if(isset($introduction->image) && Storage::Exists($introduction->image)) {
                        Storage::delete($introduction->image);
                    }
                }
            }else{
                 $data['image'] = $introduction->image;
            }
            PromotionalBanner::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.homepage.manage-promotional-banner'))->with('success','Successfull');
        } catch(\Exception $ex) {
            dd($ex->getMessage());
            return redirect(route('admin.homepage.manage-promotional-banner'))->with('error',$ex->getMessage());
        }
    }
}
