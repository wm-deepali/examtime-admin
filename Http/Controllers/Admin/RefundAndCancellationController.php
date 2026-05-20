<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\RefundAndCancellation;
use Illuminate\Http\Request;

class RefundAndCancellationController extends Controller
{
    public function index()
    {
        $refundandcancellation=RefundAndCancellation::first();
        return view('admin.refund-and-cancellation.manage-refund-and-cancellation')->with([
            'refundandcancellation' => $refundandcancellation
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'content'=>'required',
        ]);
        try{
            $data=array('content'=>$request->content);
            RefundAndCancellation::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-refund-and-cancellation.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-refund-and-cancellation.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
