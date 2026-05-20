<?php

namespace App\Http\Controllers\Admin;

use App\Faq;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class FaqController extends Controller
{

public function index(Request $request)
{
    $query = Faq::query();

    if ($request->q) {
        $search = $request->q;
        $query->where(function($q) use ($search){
            $q->where('question', 'LIKE', "%{$search}%")
              ->orWhere('answer', 'LIKE', "%{$search}%")
              ->orWhere('faq_categories', 'LIKE', "%{$search}%")
              ->orWhere('faq_for', 'LIKE', "%{$search}%");
        });
    }

    $faqs = $query->latest()->paginate(10)->appends($request->all());

    return view('admin.faq.manage-faq', compact('faqs'));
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
            'faq_for' => 'required',
            'faq_categories' => 'required',
            'question' => 'required|max:255',
            'answer' => 'required',
            'status' => 'required',
        ]);
        try{
            Faq::create([
                'faq_for'=>$request->faq_for,
                'faq_categories'=>$request->faq_categories,
                'question'=>$request->question,
                'answer'=>$request->answer,
                'status'=>$request->status,
                'faq_comissions'=>$request->faq_comissions,
            ]);
            return redirect(route('admin.manage-faq.index'))->with('success','Add Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-faq.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        $request->validate([
            'faq_for' => 'required',
            'faq_categories' => 'required',
            'question' => 'required|max:255',
            'answer' => 'required',
            'status' => 'required',
        ]);
        try{
            $faq = Faq::findOrFail($id);
            $faq->update([
                'faq_for'=>$request->faq_for,
                'faq_categories'=>$request->faq_categories,
                'question'=>$request->question,
                'answer'=>$request->answer,
                'status'=>$request->status,
                'faq_comissions'=>$request->faq_comissions,
            ]);
            return redirect(route('admin.manage-faq.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-faq.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            $faq = Faq::findOrFail($id);
            $faq->delete();
            return redirect(route('admin.manage-faq.index'))->with('success','Delete Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-faq.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
