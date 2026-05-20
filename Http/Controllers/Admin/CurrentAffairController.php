<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\CurrentAffair;
use Intervention\Image\Facades\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
class CurrentAffairController extends Controller
{
    public function index()
    {
        $current_affairs = CurrentAffair::all();
        return view('admin.current-affair.manage-current-affair')->with([
            'current_affairs' => $current_affairs,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try{
            return response()->json([
                "success" => true,
                "html" => view('admin.current-affair.ajax.add-current-affair')->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                "success" => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'title'=>'required|max:255',
            'image' => ['required','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'short_description' => 'required',
            'long_description' => 'required',
            'link_url'=>'required',
             'date'=>'required',
            'slug'=>'required|unique:current_affairs',
            'status'=>'required',
            'meta_title'=>'required',
            'meta_keyword'=>'required',
            'meta_description'=>'required',
            'canonical_url'=>'required',
        ]);
        if($validator->fails()) {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try{
            $data = array(
                'title' => $request->title,
                'short_description' => $request->short_description,
                'long_description' => $request->long_description,
                'link_url' => $request->link_url,
                'slug' => $request->slug,
                'status' => $request->status,
                'meta_title' => $request->meta_title?? NULL,
                'meta_keyword' => $request->meta_keyword ?? NULL,
                'meta_description' => $request->meta_description ?? NULL,
                'canonical_url' => $request->canonical_url ?? NULL,
                'date' => $request->date,
            );
            if($request->hasFile('image')){
                $imagehash=$request->image->hashName();
                $data['image']=$request->image->store('current-affair');
                $path = storage_path('app/public/current-affair/'.$imagehash);
                Image::make($request->image)->resize(600,600,function($constraint){
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })->save($path);
            }
            CurrentAffair::create($data);
            // return redirect(route('admin.manage-current-affair.index'))->with('success','Add Successfull');
            return response()->json([
                    'success' => true,
                    'msgText' => 'Created',
                ]);
        }
        catch(\Exception $ex){
            // return redirect(route('admin.manage-current-affair.index'))->with('error','Error Encountered '.$ex->getMessage());
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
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
        try{
            $current_affair = CurrentAffair::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.current-affair.ajax.edit-current-affair')->with([
                    'current_affair'=>$current_affair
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

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $requestData = $request->all();
        $requestData['slug'] = Str::slug($request->slug, '-');
        $request->replace($requestData);
        $validator = Validator::make($requestData, [
            'title'=>'required|max:255',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=600,max_height=600'],
            'short_description' => 'required',
            'long_description' => 'required',
            'link_url'=>'required',
            'date'=>'required',
            'slug'=>['required',Rule::unique('current_affairs','slug')->ignore($id)],
            'status'=>'required',
            'meta_title'=>'required',
            'meta_keyword'=>'required',
            'meta_description'=>'required',
            'canonical_url'=>'required',
        ]);
        if($validator->fails()) {
            return response()->json([
                'success'=>false,
                'code' => 422,
                'errors'=>$validator->errors(),
            ]);
        }
        try {
            $current_affair = CurrentAffair::findOrFail($id);
            $data = array(
                'title'=>$request->title,
                'short_description'=>$request->short_description,
                'long_description'=>$request->long_description,
                'link_url'=>$request->link_url,
                'slug' => $request->slug,
                'status'=>$request->status,
                'date'=>$request->date,
                'meta_title' => $request->meta_title,
                'meta_keyword' => $request->meta_keyword,
                'meta_description' => $request->meta_description,
                'canonical_url' => $request->canonical_url,
            );
            if ($request->hasFile('image')) {
                $imagehash=$request->image->hashName();
                $data['image']=$request->image->store('current-affair');
                $path = storage_path('app/public/current-affair/'.$imagehash);
                Image::make($request->image)->resize(600,600,function($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })->save($path);
                if(isset($current_affair->image) && Storage::exists($current_affair->image)) {
                    Storage::delete($current_affair->image);
                }
            }
            $current_affair->update($data);
            return response()->json([
                    'success' => true,
                    'msgText' => 'Updated',
                ]);
        } catch(\Exception $ex) {
            // return redirect(route('admin.manage-current-affair.index'))->with('error','Error Encountered '.$ex->getMessage());
             return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage(),
                ]);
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
            $current_affair = CurrentAffair::findOrFail($id);
            if(isset($current_affair->image) && Storage::exists($current_affair->image)) {
                Storage::delete($current_affair->image);
            }
            $current_affair->delete();
            return response()->json([
                "success" => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage()
            ]);
        }
    }
}
