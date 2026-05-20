<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\TermsAndCondition;
use Illuminate\Http\Request;

class TermsAndConditionController extends Controller
{
    public function index()
    {
        $termsandcondition=TermsAndCondition::first();
        return view('admin.terms-and-condition.manage-terms-and-condition')->with([
            'termsandcondition' => $termsandcondition
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'content'=>'required',
        ]);
        try {
            $data = array('content'=>$request->content);
            TermsAndCondition::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-terms-and-condition.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-terms-and-condition.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
