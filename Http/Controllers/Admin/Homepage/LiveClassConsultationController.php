<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\LiveClassConsultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LiveClassConsultationController extends Controller
{
    public function index()
    {
        $live_class = LiveClassConsultation::first();
        return view('admin.homepage.manage-live-class-consultation')->with([
            'live_class' => $live_class,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'heading' => 'required',
            'sub_heading' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:256','dimensions:max_width=1200,max_height=800'],
            'content' => 'required',
            'video' => 'required',
        ]);
        try {
            $live_class_consultation = LiveClassConsultation::first();
            $data = array(
                'heading' => $request->heading,
                'sub_heading' => $request->sub_heading,
                'content' => $request->content,
                'video' => $request->video,
            );
            if ($request->hasFile('image')) {
                $data['image']=$request->image->store('live-class-consultation');
                if(isset($live_class_consultation->image)){
                    Storage::delete($live_class_consultation->image);
                }
            }
            LiveClassConsultation::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.homepage.manage-live-class-consultation.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-live-class-consultation.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
