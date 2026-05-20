<?php

namespace App\Http\Controllers\Admin;

use App\Admin\BookDemoContent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookDemoContentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $book_demo_content = BookDemoContent::first();
        return view('admin.book-demo-content.manage-book-demo-content')->with([
            'book_demo_content' => $book_demo_content,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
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
            'title' => 'required|max:255',
            'sub_title' => 'required|max:255',
            'feature_title' => 'required|max:255',
            'feature_sub_title' => 'required|max:255',
            'feature_1_title' => 'required',
            'feature_1_content' => 'required',
            'feature_2_title' => 'required',
            'feature_2_content' => 'required',
            'feature_3_title' => 'required',
            'feature_3_content' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg,gif','max:128','dimensions:max_width=750,max_height=600'],
            'heading' => 'required',
            'content' => 'required',
        ]);
        try {
            $book_demo_content = BookDemoContent::first();
            $data = array(
                'title' => $request->title,
                'sub_title' => $request->sub_title,
                'feature_title' => $request->feature_title,
                'feature_sub_title' => $request->feature_sub_title,
                'feature_1_title' => $request->feature_1_title,
                'feature_1_content' => $request->feature_1_content,
                'feature_2_title' => $request->feature_2_title,
                'feature_2_content' => $request->feature_2_content,
                'feature_3_title' => $request->feature_3_title,
                'feature_3_content' => $request->feature_3_content,
                'heading' => $request->heading,
                'content' => $request->content,
            );
            if($request->hasFile('image')) {
                $data['image'] = $request->image->store('book-demo-contents');
                if(isset($book_demo_content) && count($book_demo_content)>0) {
                    if(isset($book_demo_content->image) && Storage::exists($book_demo_content->image)) {
                        Storage::delete($book_demo_content->image);
                    }
                }
            }
            BookDemoContent::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-book-demo-content.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-book-demo-content.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
