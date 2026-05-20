<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\NoticeBoard;
use Illuminate\Http\Request;

class NoticeBoardController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $notice_boards = NoticeBoard::latest()->get();
        return view('admin.notice-board.manage-notice-boards')->with([
            'notice_boards' => $notice_boards,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.notice-board.add-notice-board');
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
            'heading'=>'required|max:255',
            'status'=>'required',
            'notice'=>'required'
        ]);
        try{
            NoticeBoard::create([
                'heading' => $request->heading,
                'notice' => $request->notice,
                'status' => $request->status,
            ]);
            return redirect(route('admin.manage-notice-board.index'))->with('success','Add Successfull');
        }
        catch(\Exception $ex){
            return redirect(route('admin.manage-notice-board.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            $noticeperiod = NoticeBoard::findOrFail($id);
            return response()->json([
                "success" => true,
                "html" => view('admin.notice-board.ajax.edit')->with([
                    'noticeperiod' => $noticeperiod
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
        $request->validate([
            'heading'=>'required|max:255',
            'status'=>'required',
            'notice'=>'required'
        ]);
        try{
            NoticeBoard::find($id)->update([
                'heading' => $request->heading,
                'notice' => $request->notice,
                'status' => $request->status,
            ]);
            return redirect(route('admin.manage-notice-board.index'))->with('success','Updated Successfull');
        }
        catch(\Exception $ex){
            return redirect(route('admin.manage-notice-board.index'))->with('error','Error Encountered '.$ex->getMessage());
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
            NoticeBoard::findOrFail($id);
            NoticeBoard::where('id',$id)->delete();
            return redirect(route('admin.manage-notice-board.index'))->with('success','Delete Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-notice-board.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
