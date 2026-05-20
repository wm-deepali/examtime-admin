<?php

namespace App\Http\Controllers\Admin;

use App\Cutoff;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CutOffController extends Controller
{
    public function index()
    {
        $datas = Cutoff::orderBy('created_at',"DESC")->get();
        return view('admin.cutoff.manage-cutoff')->with([
            'datas' => $datas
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
            'competitive_commission_id' => 'required',
            'cast_category_id' => 'required',
            'year' => 'required',
            'mark' => 'required',
            'out_of' => 'required',
        ]);
        try{
            $data = $request->all();
            Cutoff::create($data);
            return redirect(route('admin.manage-cutoff.index'))->with('success','Add Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-cutoff.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            // 'faq_for' => 'required',
            // 'faq_categories' => 'required',
            // 'question' => 'required|max:255',
            // 'answer' => 'required',
            // 'status' => 'required',
        ]);
        try{
            $faq = Cutoff::findOrFail($id);
            $data = $request->all();
            $faq->update($data);
            return redirect(route('admin.manage-cutoff.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-cutoff.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            $data = Cutoff::findOrFail($id);
            $data->delete();
            return redirect(route('admin.manage-cutoff.index'))->with('success','Delete Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-cutoff.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
