<?php

namespace App\Http\Controllers\Admin;

use App\AboutUs;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AboutUsController extends Controller
{
    public function index()
    {
        $aboutus=AboutUs::first();
        return view('admin.about-us.manage-about-us')->with([
            'aboutus' => $aboutus
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'heading'=>'required|max:255',
            'short_description'=>'required',
            'detail_content'=>'required',
            // 'content_2'=>'required',
            // 'heading_3'=>'required|max:255',
            // 'content_3'=>'required',
            // 'image_1' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=700,max_height=900'],
            // 'image_2' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=700,max_height=900'],
            // 'image_3' => ['nullable','image','mimes:jpg,png,jpeg','max:128','dimensions:max_width=700,max_height=900'],
        ]);
        try{
            $aboutus=AboutUs::first();
            $data= $request->all();
            if ($request->hasFile('image')) {
                $data['image']=$request->image->store('about-us');
                if(isset($aboutus->image)){
                    Storage::delete($aboutus->image);
                }
            }
           
            AboutUs::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-about-us.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-about-us.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
