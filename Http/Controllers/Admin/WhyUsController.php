<?php

namespace App\Http\Controllers\Admin;

use App\WhyUs;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WhyUsController extends Controller
{
    public function index()
    {
        $data=WhyUs::first();
        return view('admin.why-us.manage-why-us')->with([
            'data' => $data ? $data->data : null
        ]);
    }

    public function store(Request $request)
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
           $whyUs = WhyUs::first();
        // Prepare the data array
        $data = $request->only([
            'title',
            'sub_title',
            'heading',
            'detail_content',
            'section2_heading',
            'section2_detail_content',
        ]);

        // Handle image uploads
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('images', 'public');
        }else{
            $data['image'] = $whyUs->data['image'];
        }

        if ($request->hasFile('section2_image')) {
            $data['section2_image'] = $request->file('section2_image')->store('images', 'public');
        }else{
            $data['section2_image'] = $whyUs->data['section2_image'];
        }

        // Handle features
        $features = [];
        if ($request->has('features')) {
            foreach ($request->input('features') as $featureIndex => $feature) {
                $featureData = [
                    'feature_title' => $feature['feature_title'],
                ];
                $featureData['feature_short_description'] = $request->input("features.$featureIndex.feature_short_description");
                if ($request->hasFile("features.$featureIndex.feature_icon")) {
                    $featureData['feature_icon'] = $request->file("features.$featureIndex.feature_icon")->store('icons', 'public');
                } elseif (isset($whyUs->data['features'][$featureIndex]['feature_icon']) && is_string($whyUs->data['features'][$featureIndex]['feature_icon'])) {
                    // If the feature icon is already stored
                    $featureData['feature_icon'] = $whyUs->data['features'][$featureIndex]['feature_icon'];
                }

                $features[] = $featureData;
            }
        }

        $data['features'] = $features;

        // Save the data
         WhyUs::updateOrCreate(['id'=>1],['data'=>$data]);
        
            return redirect(route('admin.manage-why-us.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-why-us.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
