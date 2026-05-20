<?php

namespace App\Http\Controllers\Admin;

use App\GstSetting;
use App\SiteGstSetting;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\State;
use App\City;
use App\Country;
use Validator;
class GstSettingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $gst_setting = GstSetting::first();
        return view('admin.gst-setting.add-gst-setting')->with([
            'gst_setting' => $gst_setting,
        ]);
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
            'cgst' => 'required|gt:0',
            'sgst' => 'required|gt:0',
            'igst' => 'required|gt:0',
            'admin_charges' => 'required|gt:0',
            'other_charges' => 'required|gt:0',
            'tds_with_pan' => 'required|gt:0',
            'tds_without_pan' => 'required|gt:0',
        ]);
        try {
            GstSetting::updateOrCreate(['id'=>1],[
                'cgst' => $request->cgst,
                'sgst' => $request->sgst,
                'igst' => $request->igst,
                'admin_charges' => $request->admin_charges,
                'other_charges' => $request->other_charges,
                'tds_with_pan' => $request->tds_with_pan,
                'tds_without_pan' => $request->tds_without_pan,
                'is_gst_apply' => $request->is_gst_apply == "yes" ? "yes" : "no",
            ]);
            return redirect(route('admin.manage-gst-setting.create'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-gst-setting.create'))->with('error',$ex->getMessage());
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
    public function invoiceSetting()
    {
        $settinggst = SiteGstSetting::first();
        $gstsetting = GstSetting::first();
         $states = State::where('country_id',$settinggst->country_id)->get(['id','name']);
        $cities = City::where('state_id',$settinggst->state_id ?? Null)->get(['id','name']);
        $countrys = Country::get(['id','name']);
        return view('admin.gst-setting.invoice-setting')->with([
            'settinggst' => $settinggst,
            'states' => $states,
            'cities' => $cities,
            'countrys' => $countrys,
            'gstsetting' => $gstsetting,
        ]);
    }
     public function saveGSTDetails(Request $request) {
        $validator = Validator::make($request->all(), [          
            'company_name' => 'required|min:3|max:55|regex:/^[\pL\s\-]+$/u',
            'invoice_address' => 'required|min:3|max:55|regex:/^[0-9A-Za-z.\s,-]*$/',
            'invoice_prefix' => 'required|min:3|max:55|regex:/^[\pL\s\-]+$/u',
             'pan_number' => 'required|regex:/^[[A-Z]{5}[0-9]{4}[A-Z]{1}]*$/',
            'state' => 'required',           
            'invoice_term' => 'required',           
            'invoice_term_heading' => 'required',           
            // 'city' => 'required',
             'gst_number' => 'required|regex:/^[[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}]*$/',
            'pin_code' => 'required|digits_between:5,6',
            'country' => 'required',
            'cgst_percent' => 'required_if:status,==,enabled|numeric|max:99.99',
            'sgst_percent' => 'required_if:status,==,enabled|numeric|max:99.99',           
            'igst_percent' => 'required_if:status,==,enabled|numeric|max:99.99',
            'vat' => 'required_if:status,==,other|numeric|max:99.99',
            'invoice_number' => 'required|digits_between:4,20',    
            // 'financial_year_status' => 'required',
        ]);
        
        if ($validator->fails()) {
             
              return response()->json([
                'success' => false,
                'code' => 422,
                'errors' => $validator->errors(),
            ]);
             
         }
        try {
            if($request->status=="enabled"){
                $gststatus="yes";
                $vatstatus="no";
            }else{
                $gststatus="no";
                $vatstatus="yes";
            }
            
            $data = array(
                'company_name' => $request->company_name,
                'pan_number' => $request->pan_number,
                'state_id' => $request->state,
                'city_id' => $request->city,
                'country_id' => $request->country,
                'invoice_term' => $request->invoice_term,
                'invoice_term_heading' => $request->invoice_term_heading,
                'pin_code' => $request->pin_code,
                'gst_number' => $request->gst_number,
                'invoice_prefix' => $request->invoice_prefix,
                'invoice_number' => $request->invoice_number,
                'invoice_address' => $request->invoice_address,
                'cgst_percent' => $request->cgst_percent,
                'sgst_percent' => $request->sgst_percent,
                'igst_percent' => $request->igst_percent,
                'cgst_percent_services' => $request->cgst_percent_services,
                'sgst_percent_services' => $request->sgst_percent_services,
                'igst_percent_services' => $request->igst_percent_services,
                'vat' => $request->vat,
                'vat_services' => $request->vat_services,
                'invoice_status' => $request->invoice_status,
                'invoice_number' => $request->invoice_number,
                'financial_year_status' => $request->financial_year_status,              
                'financial_serial_number' => $request->financial_serial_number,
                'gst_status' => $gststatus,
                'vat_status' => $vatstatus,
            );
            GstSetting::updateOrCreate(['id'=>1],[
                'cgst' => $request->cgst_percent,
                'sgst' => $request->sgst_percent,
                'igst' => $request->igst_percent,
                'is_gst_apply' => $request->is_gst_apply == "yes" ? "yes" : "no",
                // 'admin_charges' => $request->admin_charges,
                // 'other_charges' => $request->other_charges,
                // 'tds_with_pan' => $request->tds_with_pan,
                // 'tds_without_pan' => $request->tds_without_pan,
            ]);
            SiteGstSetting::updateOrCreate(['id' => 1],$data);
             return response()->json([
                    'success' => true,
                    'msgText' => 'Updated',
                ]);
        } catch (\Exception $ex) {
            return response()->json([
                    'success' => false,
                    'code' => 400,
                    'msgText' => $ex->getMessage() .'-'.$ex->getLine(),
                ]);
        }
    }
}
