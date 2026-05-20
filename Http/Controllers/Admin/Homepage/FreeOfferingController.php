<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\FreeOffering;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class FreeOfferingController extends Controller
{
    public function index()
    {
        $offering = FreeOffering::first();
        return view('admin.homepage.manage-free-offering')->with([
            'offering' => $offering
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'content' => 'required',
        ]);
        try {
            $data=array(
                'title' => $request->title,
                'content' => $request->content,
            );
            FreeOffering::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.homepage.manage-free-offering.index'))->with('success','Successfull');
        } catch(\Exception $ex) {
            return redirect(route('admin.homepage.manage-free-offering.index'))->with('error',$ex->getMessage());
        }
    }
}
