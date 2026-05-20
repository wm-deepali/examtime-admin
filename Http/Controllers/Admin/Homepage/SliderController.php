<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\Slider;
use Intervention\Image\Facades\Image;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
class SliderController extends Controller
{
    public function index()
    {
        $sliders = Slider::all();
        return view('admin.homepage.manage-slider')->with([
            'sliders' => $sliders
        ]);
    }

    public function create()
    {
        try{
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.add-slider')->render(),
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
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'content' => 'required',
            'banner' => ['required','image','mimes:jpg,png,jpeg,gif,webp'],
            'image' => ['required','image','mimes:jpg,png,jpeg,gif,webp'],
            'status' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $data=array(
                'title' => $request->title,
                'content' => $request->content,
                'status' => $request->status,
            );
            if($request->hasFile('banner')){
                $data['banner']=$this->convertToWebp($request->banner);//$request->banner->store('sliders');
            }
            if($request->hasFile('image')){
                $data['image']=$this->convertToWebp($request->image);//$request->image->store('sliders');
            }
            Slider::create($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Slider Created',
                ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
        }
    }

    public function edit($id)
    {
        try{
            $slider=Slider::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.homepage.ajax.edit-slider')->with([
                    'slider' => $slider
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
            'content' => 'required',
            'banner' => ['nullable','image','mimes:jpg,png,jpeg,gif,webp'],
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif,webp'],
            'status' => 'required',
        ]);
        if($validator->fails()){
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $slider = Slider::findOrFail($id);
            $data=array(
                'title' => $request->title,
                'content' => $request->content,
                'status' => $request->status,
            );
            if($request->hasFile('image')){
                //$data['image']=$request->image->store('sliders');
                $data['image']=$this->convertToWebp($request->image);
                if(isset($slider->image) && Storage::Exists($slider->image)) {
                    Storage::delete($slider->image);
                }
            }
            if($request->hasFile('banner')){
                //$data['banner']=$request->banner->store('sliders');
                $data['banner']=$this->convertToWebp($request->banner);
                if(isset($slider->banner) && Storage::Exists($slider->banner)) {
                    Storage::delete($slider->banner);
                }
            }
            $slider->update($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Slider Updated',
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
            $slider = Slider::findOrFail($id);
            if(isset($slider->image) && Storage::Exists($slider->image)) {
                Storage::delete($slider->image);
            }
            if(isset($slider->banner) && Storage::Exists($slider->banner)) {
                Storage::delete($slider->banner);
            }
            $slider->delete();
            return redirect(route('admin.homepage.manage-slider.index'))->with('success','Success');
        } catch (\Exception $ex) {
            return redirect(route('admin.homepage.manage-slider.index'))->with('error',$ex->getMessage());
        }
    }
    
    
    public function convertToWebp($file)
    {
        $directory = 'sliders';
        $quality = 70;
        // Create filename
        $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '.webp';

        // Convert & compress
        $webpImage = Image::make($file)->encode('webp', $quality);

        // Save the file
        Storage::disk('public')->put("$directory/$filename", $webpImage);

        // Return the stored path
        return "$directory/$filename";
    }
}
