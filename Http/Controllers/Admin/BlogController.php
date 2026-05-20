<?php

namespace App\Http\Controllers\Admin;

use App\Blog;
use App\BlogComment;
use App\User;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Intervention\Image\Facades\Image;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index()
    {
        $blogs = Blog::latest()->get();
        return view('admin.blog.manage-blog')->with([
            'blogs' => $blogs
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
                'success' => true,
                "html" => view('admin.blog.ajax.add-blog')->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'success' => false,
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
        $request->validate([
            'title'=>'required|max:255',
            'short_description'=>'required',
            'long_description'=>'required',
            'slug'=>'required|unique:blogs',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif,webp'],
            'status'=>'required',
        ]);
        try{
            $data=$request->all();
            if ($request->hasFile('image')) {
                $data['image']=$this->convertToWebp($request->image);//$request->image->store('blogs');
            }
            $user=User::findOrFail(Auth::user()->id);
            if($user->isAdmin == "yes")
            {
                $data['posted_by']= 'Admin';
            }
            else
            {
                $data['posted_by'] = $user->name;
            }
            Blog::create($data);
            return redirect(route('admin.manage-blog.index'))->with('success','Add Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-blog.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        try{
            $blog = Blog::findOrFail($id);
            return response()->json([
                'success' => true,
                "html" => view('admin.blog.ajax.view-blog')->with([
                    'blog' => $blog
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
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
            $blog = Blog::findOrFail($id);
            return response()->json([
                'success' => true,
                "html" => view('admin.blog.ajax.edit-blog')->with([
                    'blog' => $blog
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'success' => false,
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
        $request->validate([
            'title'=>'required|max:255',
            'short_description'=>'required',
            'long_description'=>'required',
            'slug'=>['required',Rule::unique('blogs','slug')->ignore($id)],
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif,webp'],
            'status'=>'required',
        ]);
        try{
            $blog = Blog::findOrFail($id);
            $data=$request->all();
            if ($request->hasFile('image')) {
                $data['image']=$this->convertToWebp($request->image);//$request->image->store('blogs');
                if(isset($blog->image) && Storage::exists($blog->image)) {
                    Storage::delete($blog->image);
                }
            }
            $user=User::findOrFail(Auth::user()->id);
            if($user->isAdmin == "yes")
            {
                $data['posted_by']= 'Admin';
            }
            else
            {
                $data['posted_by'] = $user->name;
            }
            $blog->update($data);
            return redirect(route('admin.manage-blog.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-blog.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            $blog=Blog::findOrFail($id);
            if(isset($blog->image) && Storage::exists($blog->image)) {
                Storage::delete($blog->image);
            }
            BlogComment::where('blog_id', $id)->delete();
            $blog->delete();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    
    public function convertToWebp($file)
    {
        $directory = 'blogs';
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
    
    
    public function blogComment($id)
    {
        $blogs = BlogComment::where('blog_id', $id)->latest()->get();
        return view('admin.blog.manage-blog-comments')->with([
            'blogs' => $blogs
        ]);
    }
    public function deleteBlogComment($id)
    {
        try {
            $blog=BlogComment::findOrFail($id);
            
            $blog->delete();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
    public function viewBlogComment($id)
    {
        try{
            $blog = BlogComment::findOrFail($id);
            return response()->json([
                'success' => true,
                "html" => view('admin.blog.ajax.view-blog-comment')->with([
                    'comment' => $blog->comment ?? ""
                ])->render(),
            ]);
        }
        catch(\Exception $ex){
            return response()->json([
                'success' => false,
                'msgText' =>$ex->getMessage(),
            ]);
        }
    }
    
    public function changeCommentStatus($id)
    {
        try {
            $blog = BlogComment::findOrFail($id);
            $status = 'active';
            if($blog->status == 'active') {
                $status = 'block';
            }
            $blog->update([
                'status' => $status
            ]);
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }
}
