<?php

namespace App\Http\Controllers\Admin;

use App\ContactUs;
use App\ContactUsAddress;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ContactUsController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $contact_us = ContactUs::first();
        return view('admin.contact-us.manage-contact-us')->with([
            'contact_us' => $contact_us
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
            'page_title' => 'required',
            'company_name' => 'required',
            'email' => 'required',
            'address_heading' => 'required',
            'address' => 'required',
            'map' => 'required',
            'contact_number' => 'required',
            'whatsapp_number' => 'required',
        ]);
        try{
            $contact_us = ContactUs::updateOrCreate(['id'=>1],[
                'page_title' => $request->page_title,
                'company_name' => $request->company_name,
            ]);
            $emails = $request->email;
            $contact_numbers = $request->contact_number;
            $whatsapp_numbers = $request->whatsapp_number;
            $address_headings = $request->address_heading;
            $addresses = $request->address;
            $maps = $request->map;
            ContactUsAddress::where('contact_us_id',$contact_us->id)->delete();
            for($i=0; $i<count($address_headings); $i++) {
                ContactUsAddress::create([
                    'contact_us_id' => $contact_us->id,
                    'email' => $emails[$i] ?? Null,
                    'contact_number' => $contact_numbers[$i] ?? Null,
                    'whatsapp_number' => $whatsapp_numbers[$i] ?? Null,
                    'address_heading' => $address_headings[$i] ?? Null,
                    'address' => $addresses[$i] ?? Null,
                    'map' => $maps[$i] ?? Null,
                ]);
            }
            return redirect(route('admin.manage-contact-us.index'))->with('success','Add Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-contact-us.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        $request->validate([
            'name' => 'required',
            'email' => 'required|email',
            'contact' => 'required|',
            'subject' => 'required',
            'message' => 'required'
        ]);
        try{
            $contact_us = ContactUs::findOrFail($id);
            $contact_us->update([
                'name' => $request->name,
                'email' => $request->email,
                'contact' => $request->contact,
                'subject' => $request->subject,
                'message' => $request->message,
            ]);
            return redirect(route('admin.manage-contact-us.index'))->with('success','Update Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-contact-us.index'))->with('error','Error Encountered '.$ex->getMessage());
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
        try{
            $contact_us = ContactUs::findOrFail($id);
            $contact_us->delete();
            return redirect(route('admin.manage-contact-us.index'))->with('success','Delete Successfull');
        } catch (\Exception $ex) {
            return redirect(route('admin.manage-contact-us.index'))->with('error','Error Encountered '.$ex->getMessage());
        }
    }
}
