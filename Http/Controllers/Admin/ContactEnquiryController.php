<?php

namespace App\Http\Controllers\Admin;

use App\ContactEnquiry;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ContactEnquiryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $enquiries = ContactEnquiry::latest()->get();
        return view('admin.contact-enquiry.manage-contact-enquiries')->with([
            'enquiries' => $enquiries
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
        //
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
        try {
            $contact_enquiry = ContactEnquiry::findOrFail($id);
            $contact_enquiry->delete();
            return redirect(route('admin.manage-contact-enquiry.index'))->with('success','Deleted');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-contact-enquiry.index'))->with('errorr',$ex->getMessage());
        }
    }
}
