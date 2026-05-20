<?php

namespace App\Http\Controllers\Admin;

use App\OtherContent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OtherContentController extends Controller
{
    public function index()
    {
        $data=OtherContent::all();
        return view('admin.other-content.manage-other-content')->with([
            'datas' => $data
        ]);
    }

    public function update(Request $request,$id)
    {
        $request->validate([
            // 'title' => 'required|string|max:255',
            // 'sub_title' => 'nullable|string|max:255',
            // 'image' => 'nullable|image',
            // 'heading' => 'nullable|string|max:255',
            // 'detail_content' => 'nullable|string',
            // 'section2_heading' => 'nullable|string|max:255',
            // 'section2_detail_content' => 'nullable|string',
            // 'section2_image' => 'nullable|image',
            // 'features.*.feature_title' => 'nullable|string|max:255',
            // 'features.*.icon' => 'nullable|image',
        ]);

        try{
           $othercontent = OtherContent::find($id);
        // Prepare the data array
        if($id != 3 && $id != 7 && $id != 8){
            $data = $request->only([
            'heading',
            'detail_content',
        ]);
        }else if($id == 7 || $id == 8){
            $data = $request->only([
            'heading',
            'detail_content',
            'button_name',
            'button_type',
            'button_link',
        ]);
        
            }else{
            $data = $request->only([
            'main_heading',
            'subtitle',
            'student_short_description',
            'teacher_short_description',
        ]);
        }

        // Handle image uploads
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('images', 'public');
        }else if(isset($othercontent->data['image'])){
            $data['image'] = $othercontent->data['image'];
        }
        if($id == 7 || $id == 8){
        if($request->hasFile('button_pdf')){
            $data['button_pdf'] = $request->file('button_pdf')->store('button_pdf', 'public');
            }else if(isset($othercontent->data['button_pdf'])){
            $data['button_pdf'] = $othercontent->data['button_pdf'];
        }
            
        }
        
        
        

        

        // Handle features
        

        // Save the data
         OtherContent::updateOrCreate(['id'=>$id],['data'=>$data]);
        
            return redirect(route('admin.manage-other-content.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-other-content.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
