<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\News;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NewsController extends Controller
{
    public function index()
    {
        $news = News::latest()->get();
        return view('admin.news.manage-news')->with([
            'news' => $news,
        ]);
    }

    public function create()
    {
        return response()->json([
            "success" => true,
            "html" => view('admin.news.ajax.add-news')->render(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'     => 'required|max:255',
            'news_type' => 'required|in:detail,link,pdf',
            'status'    => 'required',

            // condition rules
            'slug'      => 'required_if:news_type,detail|nullable|unique:news,slug',
            'image'     => 'required_if:news_type,detail|nullable|image|mimes:jpg,png,jpeg,gif',
            'long_description'  => 'required_if:news_type,detail',
            'short_description' => 'nullable',

            'link_url'  => 'required_if:news_type,link|nullable|url',
            'pdf_file'  => 'required_if:news_type,pdf|nullable|mimes:pdf'
        ]);

        $slug = $request->news_type === 'detail'
            ? Str::slug($request->title)
            : null;

        try {
            $data = [
                'title' => $request->title,
                'news_type' => $request->news_type,
                'short_description' => $request->short_description,
                'long_description' => $request->long_description,
                'link_url' => $request->link_url,
                'slug' => $slug,
                'status' => $request->status,
            ];

            if ($request->hasFile('image')) {
                $data['image'] = $request->image->store('news');
            }

            if ($request->hasFile('pdf_file')) {
                $data['pdf_file'] = $request->pdf_file->store('news/pdf');
            }

            News::create($data);

            return redirect()->route('admin.manage-news.index')
                ->with('success', 'News Added Successfully');
        }
        catch(\Exception $ex) {
            return redirect()->route('admin.manage-news.index')
                ->with('error', $ex->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $news = News::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.news.ajax.edit-news', compact('news'))->render(),
            ]);
        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
    }

    public function update(Request $request, $id)
    {
        $news = News::findOrFail($id);

        $request->validate([
            'title'     => 'required|max:255',
            'news_type' => 'required|in:detail,link,pdf',
            'status'    => 'required',

            'slug'      => [
                Rule::requiredIf($request->news_type === 'detail'),
                Rule::unique('news','slug')->ignore($id),
                'nullable'
            ],

            'image'     => 'nullable|image|mimes:jpg,png,jpeg,gif',
            'short_description'=>'nullable',
            'long_description'=>'required_if:news_type,detail|nullable',
            'link_url'  => 'required_if:news_type,link|nullable|url',
            'pdf_file'  => 'required_if:news_type,pdf|nullable|mimes:pdf'
        ]);

        $slug = $request->news_type === 'detail'
            ? Str::slug($request->title)
            : null;

        try {
            $data = [
                'title'=>$request->title,
                'news_type'=>$request->news_type,
                'short_description'=>$request->short_description,
                'long_description'=>$request->long_description,
                'link_url'=>$request->link_url,
                'slug'=>$slug,
                'status'=>$request->status,
            ];

            if($request->hasFile('image')) {
                if($news->image && Storage::exists($news->image)) {
                    Storage::delete($news->image);
                }
                $data['image'] = $request->image->store('news');
            }

            if($request->hasFile('pdf_file')) {
                if($news->pdf_file && Storage::exists($news->pdf_file)) {
                    Storage::delete($news->pdf_file);
                }
                $data['pdf_file'] = $request->pdf_file->store('news/pdf');
            }

            $news->update($data);

            return redirect()->route('admin.manage-news.index')
                ->with('success','News Updated Successfully');
        }
        catch(\Exception $ex){
            return redirect()->route('admin.manage-news.index')
                ->with('error',$ex->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $news = News::findOrFail($id);

            if($news->image && Storage::exists($news->image)){
                Storage::delete($news->image);
            }
            if($news->pdf_file && Storage::exists($news->pdf_file)){
                Storage::delete($news->pdf_file);
            }

            $news->delete();

            return response()->json(["success" => true]);

        } catch (\Exception $ex) {
            return response()->json([
                "success" => false,
                'msgText' => $ex->getMessage()
            ]);
        }
    }
}
