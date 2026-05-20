<?php

namespace App\Http\Controllers\Admin;

use App\HelpCentreInformation;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HelpCentreInformationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $help_centre_information = HelpCentreInformation::first();
        return view('admin.help-centre-information.manage-help-centre-information')->with([
            'help_centre_information' => $help_centre_information,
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
            'mobile_number' =>'required|max:255',
            'office_timing' =>'required|max:255',
            'email' =>'required|max:255',
            'location' =>'required|max:255',
            'map' =>'required',
            
        ]);
        try{
            $data = array(
                'mobile_number' => $request->mobile_number,
                'office_timing' => $request->office_timing,
                'email' => $request->email,
                'location' => $request->location,
                'map' => $request->map,
            );
            HelpCentreInformation::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.manage-help-centre-information.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-help-centre-information.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
