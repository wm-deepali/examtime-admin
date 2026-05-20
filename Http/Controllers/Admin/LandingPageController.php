<?php

namespace App\Http\Controllers\Admin;

use App\LandingPage;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LandingPageController extends Controller
{
    public function index()
    {
        $data=LandingPage::all();
        return view('admin.landing-page.manage-landing-page')->with([
            'datas' => $data
        ]);
    }
    public function show($id){
         return redirect(route('admin.manage-landing-page.index'));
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
           $othercontent = LandingPage::find($id);
        // Prepare the data array
        
        
        $data = $request->only([
            'banner_heading',
            'banner_short_description',
            'button_name',
            'button_link',
        ]);
        
        
        if ($request->hasFile('banner_image')) {
            $data['banner_image'] = $request->file('banner_image')->store('images', 'public');
        }else{
            $data['banner_image'] = $othercontent->data['banner_image'];
        }
        $features = [];
        if ($request->has('features')) {
            $i = 0;
            foreach ($request->input('features') as $featureIndex => $feature) {
                $featureData = [
                    'detail_content' => $feature['detail_content'],
                ];
                if ($request->hasFile("features.$featureIndex.image")) {
                    $featureData['image'] = $request->file("features.$featureIndex.image")->store('icons', 'public');
                } elseif (isset($othercontent->data['details'][$i]['image']) && is_string($othercontent->data['details'][$i]['image'])) {
                    // If the feature icon is already stored
                    $featureData['image'] = $othercontent->data['details'][$i]['image'];
                }else{
                    $featureData['image'] = "";
                }

                $features[] = $featureData;
                $i++;
            }
        }

        $data['details'] = $features;

        // Handle features
        

        // Save the data
         LandingPage::updateOrCreate(['id'=>$id],['data'=>$data]);
        
            return redirect(route('admin.manage-landing-page.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-landing-page.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
