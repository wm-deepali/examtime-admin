<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\InstituteFeature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InstituteFeatureController extends Controller
{
    public function index()
    {
        $feature = InstituteFeature::first();
        return view('admin.homepage.manage-institute-feature')->with([
            'feature' => $feature
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'heading'=>'required',
            'content'=>'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:256','dimensions:max_width=550,max_height=350'],
        ]);
        try {
            $feature = InstituteFeature::first();
            $data = array(
                'heading'=>$request->heading,
                'content'=>$request->content,
            );
            if($request->hasFile('image')){
                $data['image']=$request->image->store('institute-feature');
                if(isset($feature->image) && Storage::Exists($feature->image)) {
                    Storage::delete($feature->image);
                }
            }
            $feature = InstituteFeature::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.homepage.manage-institute-feature.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-institute-feature.index'))->with('error',$ex->getMessage());
        }
    }
}
