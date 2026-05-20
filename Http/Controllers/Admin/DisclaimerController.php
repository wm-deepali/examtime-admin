<?php

namespace App\Http\Controllers\Admin;

use App\Disclaimer;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DisclaimerController extends Controller
{
    public function index()
    {
        $disclaimer=Disclaimer::first();
        return view('admin.disclaimer.manage-disclaimer')->with([
            'disclaimer' => $disclaimer
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'content'=>'required',
        ]);
        try{
            $data=array('content'=>$request->content);
            Disclaimer::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-disclaimer.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-disclaimer.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
