<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\CookiePolicy;
use Illuminate\Http\Request;

class CookiePolicyController extends Controller
{
    public function index()
    {
        $privacypolicy = CookiePolicy::first();
        return view('admin.privacy-policy.manage-cookie-policy')->with([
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
            CookiePolicy::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-cookie-policy.index'))->with('success','Update Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.manage-cookie-policy.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
