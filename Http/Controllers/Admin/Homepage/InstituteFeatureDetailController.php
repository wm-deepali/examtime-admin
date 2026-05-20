<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\InstituteFeatureDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InstituteFeatureDetailController extends Controller
{
    public function index()
    {
        $feature_details = InstituteFeatureDetail::all();
        return view('admin.homepage.manage-institute-feature-detail')->with([
            'feature_details' => $feature_details,
        ]);
    }

    public function create()
    {
        try{
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.add-institute-feature-detail')->render(),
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
        $request->validate([
            'title' => 'required',
            'url' => 'nullable|url',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=50,max_height=50'],
            'status' => 'required',
        ]);
        try {
            $data=array(
                'title' => $request->title,
                'content' => $request->content,
                'status' => $request->status,
                'url' => $request->url,
            );
            if($request->hasFile('image')){
                $data['image']=$request->image->store('institute-feature-detail');
            }
            InstituteFeatureDetail::create($data);
            return redirect(route('admin.homepage.manage-institute-feature-detail.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-institute-feature-detail.index'))->with('error',$ex->getMessage());
        }
    }

    public function edit($id)
    {
        try{
            $feature_detail = InstituteFeatureDetail::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.edit-institute-feature-detail')->with([
                    'feature_detail' => $feature_detail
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
        $request->validate([
            'title' => 'required',
            'url' => 'nullable|url',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=50,max_height=50'],
            'status' => 'required',
        ]);
        try {
            $feature_detail = InstituteFeatureDetail::findOrFail($id);
            $data=array(
                'title' => $request->title,
                'content' => $request->content,
                'status' => $request->status,
                'url' => $request->url,
            );
            if($request->hasFile('image')){
                $data['image']=$request->image->store('institute-feature-detail');
                if(isset($feature_detail->image) && Storage::Exists($feature_detail->image)) {
                    Storage::delete($feature_detail->image);
                }
            }
            $feature_detail->update($data);
            return redirect(route('admin.homepage.manage-institute-feature-detail.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-institute-feature-detail.index'))->with('error',$ex->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $feature_detail = InstituteFeatureDetail::findOrFail($id);
            if(isset($feature_detail->image) && Storage::Exists($feature_detail->image)) {
                Storage::delete($feature_detail->image);
            }
            $feature_detail->delete();
            return redirect(route('admin.homepage.manage-institute-feature-detail.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-institute-feature-detail.index'))->with('error',$ex->getMessage());
        }
    }
}
