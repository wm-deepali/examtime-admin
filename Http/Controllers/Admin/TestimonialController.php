<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class TestimonialController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $testimonials = Testimonial::latest()->get();
        return view('admin.testimonial.manage-testimonial')->with([
            'testimonials' => $testimonials
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.testimonial.add-testimonial');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'=>'required|max:255',
            'image'=>'nullable|image',
            'title'=>'required',
            'status'=>'required',
            'content'=>'required',
        ]);
        try{
            $data=array(
                'name'=>$request->name,
                'content'=>$request->content,
                'title'=>$request->title,
                'status'=>$request->status,
            );
            if($request->hasFile('image')){
                $imagehash=$request->image->hashName();
                $data['image']=$request->image->store('admin/testimonials');
                $path = storage_path('app/public/admin/testimonials/'.$imagehash);
                Image::make($request->image)->resize(1000,1000,function($constraint){
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })->save($path);
            }
            Testimonial::create($data);
            return redirect(route('admin.manage-testimonial.index'))->with('success','Add Successfull');
        }
        catch(\Exception $ex){
            return redirect(route('admin.manage-testimonial.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        try {
            $testimonial = Testimonial::findOrFail($id);
            return view('admin.testimonial.edit-testimonial')->with([
                'testimonial' => $testimonial
            ]);
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-testimonial.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
            'image' => 'nullable|image',
            'title' => 'required',
            'status' => 'required',
            'content' => 'required',
        ]);
        try{
            $testimonial=Testimonial::findOrFail($id);
            $data=array(
                'name'=>$request->name,
                'content'=>$request->content,
                'title'=>$request->title,
                'status'=>$request->status,
            );
            if($request->hasFile('image')){
                $imagehash=$request->image->hashName();
                $data['image']=$request->image->store('admin/testimonials');
                $path = storage_path('app/public/admin/testimonials/'.$imagehash);
                Image::make($request->image)->resize(1000,1000,function($constraint){
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })->save($path);
                if(isset($testimonial->image) && Storage::Exists($testimonial->image)) {
                    Storage::delete($testimonial->image);
                }
            }
            $testimonial->update($data);
            return redirect(route('admin.manage-testimonial.index'))->with('success','Update Successfull');
        }
        catch(\Exception $ex){
            return redirect(route('admin.manage-testimonial.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $testimonial=Testimonial::findOrFail($id);
            if(isset($testimonial->image) && Storage::Exists($testimonial->image)) {
                Storage::delete($testimonial->image);
            }
            $testimonial->delete();
            return redirect(route('admin.manage-testimonial.index'))->with('success','Delete Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-testimonial.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
