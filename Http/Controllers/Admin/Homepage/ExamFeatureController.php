<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\ExamFeature;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExamFeatureController extends Controller
{
    public function index()
    {
        $feature = ExamFeature::first();
        return view('admin.homepage.manage-exam-feature')->with([
            'feature' => $feature
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'heading' => 'required',
            'content' => 'required',
            'title_1' => 'required',
            'image_1' => 'nullable|image',
            'image_1' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=170,max_height=170'],
            'title_2' => 'required',
            'image_2' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=170,max_height=170'],
            'title_3' => 'required',
            'image_3' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=170,max_height=170'],
            'title_4' => 'required',
            'image_4' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=170,max_height=170'],
        ]);
        try {
            $feature = ExamFeature::first();
            $data=array(
                'heading' => $request->heading,
                'content' => $request->content,
                'title_1' => $request->title_1,
                'title_2' => $request->title_2,
                'title_3' => $request->title_3,
                'title_4' => $request->title_4,
            );
            if($request->hasFile('image_1')) {
                $data['image_1']=$request->image_1->store('exam-feature');
                if(isset($feature)) {
                    if(isset($feature->image_1) && Storage::Exists($feature->image_1)) {
                        Storage::delete($feature->image_1);
                    }
                }
            }
            if($request->hasFile('image_2')) {
                $data['image_2']=$request->image_2->store('exam-feature');
                if(isset($feature)) {
                    if(isset($feature->image_2) && Storage::Exists($feature->image_2)) {
                        Storage::delete($feature->image_2);
                    }
                }
            }
            if($request->hasFile('image_3')) {
                $data['image_3']=$request->image_3->store('exam-feature');
                if(isset($feature)) {
                    if(isset($feature->image_3) && Storage::Exists($feature->image_3)) {
                        Storage::delete($feature->image_3);
                    }
                }
            }
            if($request->hasFile('image_4')) {
                $data['image_4']=$request->image_4->store('exam-feature');
                if(isset($feature)) {
                    if(isset($feature->image_4) && Storage::Exists($feature->image_4)) {
                        Storage::delete($feature->image_4);
                    }
                }
            }
            ExamFeature::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.homepage.manage-exam-feature.index'))->with('success','Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.homepage.manage-exam-feature.index'))->with('error',$ex->getMessage());
        }
    }
}
