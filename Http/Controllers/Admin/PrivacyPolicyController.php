<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\PrivacyPolicy;
use Illuminate\Http\Request;

class PrivacyPolicyController extends Controller
{
    public function index()
    {
        $privacypolicy = PrivacyPolicy::first();
        return view('admin.privacy-policy.manage-privacy-policy')->with([
            'privacypolicy' => $privacypolicy
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'content'=>'required',
        ]);
        try{
            $data = array('content'=>$request->content);
            PrivacyPolicy::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-privacy-policy.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-privacy-policy.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
